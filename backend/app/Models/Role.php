<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    public const SUPER_ADMIN = 'super-admin';
    public const ADMIN = 'admin';
    public const PROPERTY_MANAGER = 'property-manager';
    public const SALES_MANAGER = 'sales-manager';
    public const SALES_EXECUTIVE = 'sales-executive';
    public const VIEWER = 'viewer';
    public const BUYER = 'buyer';
    public const SELLER = 'seller';

    protected $fillable = ['name', 'slug', 'description', 'is_system', 'is_staff', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'is_staff' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions')->withTimestamps();
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_roles')->withTimestamps();
    }
}
