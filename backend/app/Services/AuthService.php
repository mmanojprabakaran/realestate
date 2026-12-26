<?php

namespace App\Services;

use App\Enums\OtpPurpose;
use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Exceptions\BusinessException;
use App\Models\LoginLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;

class AuthService
{
    public const CHANNEL_WEB = 'WEB';
    public const CHANNEL_ADMIN_WEB = 'ADMIN_WEB';
    public const CHANNEL_API = 'API';
    public const CHANNEL_MOBILE = 'MOBILE';

    public function __construct(
        private readonly OtpService $otp,
        private readonly AuditLogger $audit,
        private readonly NotificationService $notifications,
    ) {
    }

    public function findByIdentifier(string $identifier): ?User
    {
        $identifier = trim($identifier);

        return filter_var($identifier, FILTER_VALIDATE_EMAIL)
            ? User::where('email', Str::lower($identifier))->first()
            : User::where('mobile', preg_replace('/\D+/', '', $identifier))->first();
    }

    /**
     * Validate credentials with per-account lockout. Generic messages avoid revealing which accounts exist.
     *
     * @param  list<UserType>  $allowedTypes
     */
    public function attempt(string $identifier, string $password, string $channel, array $allowedTypes): User
    {
        $user = $this->findByIdentifier($identifier);
        $invalid = 'Invalid login credentials.';

        if (! $user) {
            $this->logEvent(null, $identifier, 'FAILED', $channel, 'Unknown account');
            throw new BusinessException($invalid, 401);
        }

        if ($user->isLocked()) {
            $this->logEvent($user, $identifier, 'LOCKED', $channel, 'Account temporarily locked');
            $minutes = max(1, (int) ceil(now()->diffInMinutes($user->locked_until)));
            throw new BusinessException("Too many failed attempts. Try again in {$minutes} minute(s).", 423);
        }

        if (! Hash::check($password, $user->password)) {
            $this->registerFailure($user, $identifier, $channel);
            throw new BusinessException($invalid, 401);
        }

        if (! in_array($user->user_type, $allowedTypes, true)) {
            $this->logEvent($user, $identifier, 'FAILED', $channel, 'User type not allowed on this channel');
            throw new BusinessException($invalid, 401);
        }

        if ($user->status !== UserStatus::ACTIVE) {
            $this->logEvent($user, $identifier, 'FAILED', $channel, 'Account status '.$user->status->value);
            $message = $user->status === UserStatus::BLOCKED
                ? 'Your account has been blocked. Please contact support.'
                : 'Your account is not active. Please contact support.';
            throw new BusinessException($message, 403);
        }

        if ($user->isStaff() && ! $user->roles()->where('is_active', true)->where('is_staff', true)->exists()) {
            $this->logEvent($user, $identifier, 'FAILED', $channel, 'No active staff role');
            throw new BusinessException('Your account has no active role assigned. Please contact the administrator.', 403);
        }

        $user->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
            'last_login_ip' => Request::ip(),
        ])->save();

        $this->logEvent($user, $identifier, 'LOGIN', $channel);

        return $user;
    }

    public function logEvent(?User $user, ?string $identifier, string $event, string $channel, ?string $reason = null): void
    {
        LoginLog::create([
            'user_id' => $user?->id,
            'identifier' => $identifier ? mb_substr($identifier, 0, 191) : $user?->email,
            'event' => $event,
            'channel' => $channel,
            'reason' => $reason,
            'ip_address' => Request::ip(),
            'user_agent' => mb_substr((string) Request::userAgent(), 0, 500),
        ]);
    }

    /** @param array<string, mixed> $data Validated registration data. */
    public function registerBuyer(array $data): User
    {
        return $this->register(UserType::BUYER, Role::BUYER, $data, function (User $user) use ($data) {
            $user->buyerProfile()->create([
                'address' => $data['address'] ?? null,
                'city' => $data['city'],
                'state_id' => $data['state_id'] ?? null,
                'pincode' => $data['pincode'] ?? null,
                'terms_accepted_at' => now(),
            ]);
        });
    }

    /** @param array<string, mixed> $data Validated registration data. */
    public function registerSeller(array $data): User
    {
        return $this->register(UserType::SELLER, Role::SELLER, $data, function (User $user) use ($data) {
            $user->sellerProfile()->create([
                'address' => $data['address'] ?? null,
                'city' => $data['city'],
                'state_id' => $data['state_id'] ?? null,
                'pincode' => $data['pincode'],
                'terms_accepted_at' => now(),
            ]);
        });
    }

    /**
     * Staff-created seller (e.g. an owner who brought a property to the office).
     * No password is shared: the seller sets one later via "Forgot password" OTP on their own mobile/email.
     */
    public function createSellerByStaff(array $data, User $staff): User
    {
        $mobile = preg_replace('/\D+/', '', $data['mobile']);
        $email = filled($data['email'] ?? null) ? Str::lower($data['email']) : "seller.{$mobile}@no-email.sanveen.local";

        $user = DB::transaction(function () use ($data, $mobile, $email, $staff) {
            $user = User::create([
                'name' => $data['name'],
                'mobile' => $mobile,
                'email' => $email,
                'password' => Str::password(20),
                'user_type' => UserType::SELLER,
                'status' => UserStatus::ACTIVE,
                'created_by' => $staff->id,
            ]);
            $user->roles()->attach(Role::where('slug', Role::SELLER)->value('id'));
            $user->sellerProfile()->create([
                'address' => $data['address'] ?? null,
                'city' => $data['city'],
                'state_id' => $data['state_id'] ?? null,
                'pincode' => $data['pincode'] ?? '',
                'verification_status' => 'VERIFIED',
                'verified_by' => $staff->id,
                'verified_at' => now(),
            ]);

            return $user;
        });

        $this->audit->log('seller.created_by_staff', $user, "Seller {$user->name} created by {$staff->name}", new: ['email' => $user->email, 'mobile' => $user->mobile]);

        return $user;
    }

    public function resetPassword(string $identifier, string $otpToken, string $password): User
    {
        $user = $this->findByIdentifier($identifier);
        $channel = $this->otp->channelFor($identifier);
        $this->otp->consume($identifier, $channel, OtpPurpose::PASSWORD_RESET, $otpToken);

        if (! $user) {
            throw new BusinessException('Unable to reset password for this account.', 422);
        }

        DB::transaction(function () use ($user) {
            $user->forceFill(['password' => $password, 'failed_login_attempts' => 0, 'locked_until' => null])->save();
            $user->tokens()->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
        });

        $this->audit->log('auth.password_reset', $user, 'Password reset via OTP', userId: $user->id);

        return $user;
    }

    /**
     * Send an OTP for registration or password reset.
     * Password-reset requests for unknown accounts return the same response without sending, to avoid account enumeration.
     *
     * @return array{expires_in: int, channel: string, debug_otp?: string}
     */
    public function requestOtp(string $identifier, OtpPurpose $purpose): array
    {
        if ($purpose === OtpPurpose::REGISTRATION) {
            $channel = $this->otp->registrationChannel();
            $normalised = $this->otp->normalise($identifier, $channel);

            $valid = $channel === OtpService::CHANNEL_EMAIL
                ? filter_var($normalised, FILTER_VALIDATE_EMAIL) !== false
                : preg_match('/^[6-9]\d{9}$/', $normalised) === 1;
            if (! $valid) {
                $field = $channel === OtpService::CHANNEL_EMAIL ? 'email address' : '10-digit mobile number';
                throw new BusinessException("Enter a valid {$field}.", 422, ['identifier' => ["Enter a valid {$field}."]]);
            }

            $column = $channel === OtpService::CHANNEL_EMAIL ? 'email' : 'mobile';
            if (User::withTrashed()->where($column, $normalised)->exists()) {
                throw new BusinessException("This {$column} is already registered. Please log in.", 422, ['identifier' => ["This {$column} is already registered."]]);
            }

            return $this->otp->send($normalised, $channel, $purpose);
        }

        $channel = $this->otp->channelFor($identifier);
        $user = $this->findByIdentifier($identifier);
        if (! $user || $user->status === UserStatus::BLOCKED) {
            return ['expires_in' => config('realestate.otp.expiry_minutes') * 60, 'channel' => $channel];
        }

        return $this->otp->send($identifier, $channel, $purpose);
    }

    /** @param array<string, mixed> $data Validated UpdateProfileRequest data. */
    public function updateProfile(User $user, array $data): User
    {
        DB::transaction(function () use ($user, $data) {
            $user->update(['name' => $data['name'], 'updated_by' => $user->id]);

            $profile = ['address' => $data['address'] ?? null];
            if ($user->isBuyer() || $user->isSeller()) {
                $profile += ['city' => $data['city'], 'state_id' => $data['state_id'], 'pincode' => $data['pincode'] ?? null];
            }

            match (true) {
                $user->isBuyer() => $user->buyerProfile()->updateOrCreate([], $profile),
                $user->isSeller() => $user->sellerProfile()->updateOrCreate([], $profile),
                default => $user->employeeProfile?->update($profile),
            };
        });

        $this->audit->logChanges('auth.profile_updated', $user, 'Profile updated');

        return $user->refresh();
    }

    public function changePassword(User $user, string $current, string $new): void
    {
        if (! Hash::check($current, $user->password)) {
            throw new BusinessException('Current password is incorrect.', 422, ['current_password' => ['Current password is incorrect.']]);
        }

        $user->forceFill(['password' => $new])->save();
        $this->audit->log('auth.password_changed', $user, 'Password changed by user');
    }

    private function register(UserType $type, string $roleSlug, array $data, callable $createProfile): User
    {
        $channel = $this->otp->registrationChannel();
        $otpIdentifier = $channel === OtpService::CHANNEL_EMAIL ? $data['email'] : $data['mobile'];
        $this->otp->consume($otpIdentifier, $channel, OtpPurpose::REGISTRATION, $data['otp_token'] ?? null);

        $user = DB::transaction(function () use ($type, $roleSlug, $data, $channel, $createProfile) {
            $user = User::create([
                'name' => $data['name'],
                'mobile' => preg_replace('/\D+/', '', $data['mobile']),
                'email' => Str::lower($data['email']),
                'password' => $data['password'],
                'user_type' => $type,
                'status' => UserStatus::ACTIVE,
                'mobile_verified_at' => $channel === OtpService::CHANNEL_SMS ? now() : null,
                'email_verified_at' => $channel === OtpService::CHANNEL_EMAIL ? now() : null,
            ]);
            $user->roles()->attach(Role::where('slug', $roleSlug)->value('id'));
            $createProfile($user);

            return $user;
        });

        $this->audit->log('auth.registered', $user, ucfirst(strtolower($type->value)).' registered', new: ['email' => $user->email, 'mobile' => $user->mobile], userId: $user->id);

        $event = $type === UserType::SELLER ? 'admin.new_seller' : 'admin.new_buyer';
        $permission = $type === UserType::SELLER ? 'sellers.view' : 'buyers.view';
        $this->notifications->notifyStaffWithPermission($permission, $event, ['name' => $user->name], strtolower($type->value), $user->id,
            'New '.strtolower($type->value).' registered', "{$user->name} has registered.");
        $this->notifications->notify($user, $type === UserType::SELLER ? 'seller.registered' : 'buyer.registered', ['name' => $user->name],
            fallbackTitle: 'Welcome!', fallbackBody: 'Your account has been created successfully.');

        return $user;
    }

    private function registerFailure(User $user, string $identifier, string $channel): void
    {
        $attempts = $user->failed_login_attempts + 1;
        $lock = $attempts >= config('realestate.login.max_attempts');

        $user->forceFill([
            'failed_login_attempts' => $lock ? 0 : $attempts,
            'locked_until' => $lock ? now()->addMinutes(config('realestate.login.lock_minutes')) : null,
        ])->save();

        $this->logEvent($user, $identifier, $lock ? 'LOCKED' : 'FAILED', $channel, $lock ? 'Locked after repeated failures' : 'Wrong password');
    }
}
