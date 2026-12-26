<?php

namespace App\Models;

use App\Enums\UserStatus;
use App\Enums\UserType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    public const SUPER_ADMIN = 'super-admin';

    protected $fillable = [
        'name', 'mobile', 'email', 'password', 'user_type', 'status',
        'email_verified_at', 'mobile_verified_at', 'blocked_reason', 'avatar_path',
        'created_by', 'updated_by',
    ];

    protected $hidden = [
        'password', 'remember_token', 'failed_login_attempts', 'locked_until', 'last_login_ip',
    ];

    /** @var array<string>|null */
    private ?array $permissionCache = null;

    protected function casts(): array
    {
        return [
            'user_type' => UserType::class,
            'status' => UserStatus::class,
            'email_verified_at' => 'datetime',
            'mobile_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'locked_until' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')->withTimestamps();
    }

    public function buyerProfile(): HasOne
    {
        return $this->hasOne(BuyerProfile::class);
    }

    public function sellerProfile(): HasOne
    {
        return $this->hasOne(SellerProfile::class);
    }

    public function employeeProfile(): HasOne
    {
        return $this->hasOne(EmployeeProfile::class);
    }

    public function loginLogs(): HasMany
    {
        return $this->hasMany(LoginLog::class);
    }

    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(AppNotification::class);
    }

    public function scopeStaff(Builder $query): Builder
    {
        return $query->where('user_type', UserType::STAFF->value);
    }

    public function scopeBuyers(Builder $query): Builder
    {
        return $query->where('user_type', UserType::BUYER->value);
    }

    public function scopeSellers(Builder $query): Builder
    {
        return $query->where('user_type', UserType::SELLER->value);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', UserStatus::ACTIVE->value);
    }

    /** Users holding any of the given permission slugs (super admins always included). */
    public function scopeWithPermission(Builder $query, string ...$permissions): Builder
    {
        return $query->whereHas('roles', function (Builder $roles) use ($permissions) {
            $roles->where('is_active', true)->where(function (Builder $q) use ($permissions) {
                $q->where('slug', self::SUPER_ADMIN)
                    ->orWhereHas('permissions', fn (Builder $p) => $p->whereIn('slug', $permissions));
            });
        });
    }

    public function isStaff(): bool
    {
        return $this->user_type === UserType::STAFF;
    }

    public function isBuyer(): bool
    {
        return $this->user_type === UserType::BUYER;
    }

    public function isSeller(): bool
    {
        return $this->user_type === UserType::SELLER;
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::ACTIVE;
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    public function hasRole(string ...$slugs): bool
    {
        return $this->roles->where('is_active', true)->whereIn('slug', $slugs)->isNotEmpty();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(self::SUPER_ADMIN);
    }

    /** @return array<string> */
    public function permissionSlugs(): array
    {
        if ($this->permissionCache === null) {
            $this->loadMissing('roles.permissions');
            $this->permissionCache = $this->roles
                ->where('is_active', true)
                ->flatMap(fn (Role $role) => $role->permissions->pluck('slug'))
                ->unique()
                ->values()
                ->all();
        }

        return $this->permissionCache;
    }

    public function hasPermission(string $permission): bool
    {
        return $this->isSuperAdmin() || in_array($permission, $this->permissionSlugs(), true);
    }

    public function hasAnyPermission(string ...$permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    public function primaryRole(): ?Role
    {
        return $this->roles->sortByDesc('is_staff')->first();
    }

    public function flushPermissionCache(): void
    {
        $this->permissionCache = null;
        $this->unsetRelation('roles');
    }
}
