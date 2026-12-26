<?php

namespace App\Services;

use App\Enums\OtpPurpose;
use App\Exceptions\BusinessException;
use App\Models\OtpVerification;
use App\Services\Sms\SmsSender;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;
use Throwable;

class OtpService
{
    public const CHANNEL_SMS = 'SMS';
    public const CHANNEL_EMAIL = 'EMAIL';

    public function __construct(
        private readonly SmsSender $sms,
        private readonly SettingService $settings,
    ) {
    }

    /**
     * Generate and deliver an OTP. Only the hash is stored.
     *
     * @return array{expires_in: int, channel: string, debug_otp?: string}
     */
    public function send(string $identifier, string $channel, OtpPurpose $purpose): array
    {
        $identifier = $this->normalise($identifier, $channel);
        $cooldown = config('realestate.otp.resend_cooldown_seconds');

        $recent = OtpVerification::where('identifier', $identifier)
            ->where('purpose', $purpose->value)
            ->where('created_at', '>', now()->subSeconds($cooldown))
            ->exists();
        if ($recent) {
            throw new BusinessException("Please wait {$cooldown} seconds before requesting another OTP.", 429);
        }

        // Invalidate any earlier unused OTPs for the same purpose.
        OtpVerification::where('identifier', $identifier)
            ->where('purpose', $purpose->value)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $length = config('realestate.otp.length');
        $otp = (string) random_int(10 ** ($length - 1), (10 ** $length) - 1);
        $expiry = config('realestate.otp.expiry_minutes');

        OtpVerification::create([
            'identifier' => $identifier,
            'channel' => $channel,
            'purpose' => $purpose->value,
            'otp_hash' => Hash::make($otp),
            'expires_at' => now()->addMinutes($expiry),
            'ip_address' => Request::ip(),
        ]);

        $this->deliver($identifier, $channel, $otp, $purpose, $expiry);

        $result = ['expires_in' => $expiry * 60, 'channel' => $channel];
        if (app()->environment('local') && config('realestate.sms.driver') === 'log') {
            $result['debug_otp'] = $otp;
        }

        return $result;
    }

    /** Check an OTP and return a single-use verification token for the follow-up action. */
    public function verify(string $identifier, string $channel, OtpPurpose $purpose, string $otp): string
    {
        $identifier = $this->normalise($identifier, $channel);
        $record = OtpVerification::where('identifier', $identifier)
            ->where('purpose', $purpose->value)
            ->whereNull('consumed_at')
            ->whereNull('verified_at')
            ->latest('id')
            ->first();

        if (! $record || $record->expires_at->isPast()) {
            throw new BusinessException('OTP has expired or is invalid. Please request a new OTP.', 422, ['otp' => ['OTP expired or invalid.']]);
        }

        if ($record->attempts >= config('realestate.otp.max_attempts')) {
            $record->update(['consumed_at' => now()]);
            throw new BusinessException('Too many incorrect attempts. Please request a new OTP.', 429, ['otp' => ['Too many attempts.']]);
        }

        if (! Hash::check($otp, $record->otp_hash)) {
            $record->increment('attempts');
            throw new BusinessException('Incorrect OTP.', 422, ['otp' => ['Incorrect OTP.']]);
        }

        $token = Str::random(64);
        $record->update([
            'verified_at' => now(),
            'verification_token' => hash('sha256', $token),
        ]);

        return $token;
    }

    /** Consume a verification token issued by verify(); throws if not valid for this identifier/purpose. */
    public function consume(string $identifier, string $channel, OtpPurpose $purpose, ?string $token): OtpVerification
    {
        $identifier = $this->normalise($identifier, $channel);
        $record = $token ? OtpVerification::where('verification_token', hash('sha256', $token))->first() : null;

        if (! $record
            || $record->identifier !== $identifier
            || $record->purpose !== $purpose->value
            || $record->consumed_at !== null
            || $record->verified_at === null
            || $record->expires_at->copy()->addMinutes(15)->isPast()) {
            throw new BusinessException('OTP verification is missing or expired. Please verify again.', 422, ['otp_token' => ['Please verify the OTP.']]);
        }

        $record->update(['consumed_at' => now()]);

        return $record;
    }

    public function channelFor(string $identifier): string
    {
        return filter_var($identifier, FILTER_VALIDATE_EMAIL) ? self::CHANNEL_EMAIL : self::CHANNEL_SMS;
    }

    public function registrationChannel(): string
    {
        return strtoupper((string) $this->settings->get('registration_otp_channel', self::CHANNEL_SMS)) === self::CHANNEL_EMAIL
            ? self::CHANNEL_EMAIL
            : self::CHANNEL_SMS;
    }

    public function normalise(string $identifier, string $channel): string
    {
        return $channel === self::CHANNEL_EMAIL ? Str::lower(trim($identifier)) : preg_replace('/\D+/', '', $identifier);
    }

    private function deliver(string $identifier, string $channel, string $otp, OtpPurpose $purpose, int $expiry): void
    {
        $site = $this->settings->get('site_name', config('app.name'));
        $action = match ($purpose) {
            OtpPurpose::REGISTRATION => 'registration',
            OtpPurpose::PASSWORD_RESET => 'password reset',
            OtpPurpose::LOGIN => 'login',
        };
        $message = "{$otp} is your {$site} OTP for {$action}. Valid for {$expiry} minutes. Do not share it with anyone.";

        if ($channel === self::CHANNEL_SMS) {
            $this->sms->send($identifier, $message, ['purpose' => $purpose->value]);

            return;
        }

        try {
            Mail::raw($message, fn ($mail) => $mail->to($identifier)->subject("{$site} OTP for {$action}"));
        } catch (Throwable $e) {
            Log::error('OTP email failed: '.$e->getMessage());
            throw new BusinessException('Unable to send OTP email right now. Please try again later.', 503);
        }
    }
}
