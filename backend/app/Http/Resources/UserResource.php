<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $profile = match (true) {
            $this->isBuyer() => $this->buyerProfile,
            $this->isSeller() => $this->sellerProfile,
            default => $this->employeeProfile,
        };

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'mobile' => $this->mobile,
            'user_type' => $this->user_type->value,
            'status' => $this->status->value,
            'email_verified' => $this->email_verified_at !== null,
            'mobile_verified' => $this->mobile_verified_at !== null,
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'roles' => $this->roles->map(fn ($r) => ['slug' => $r->slug, 'name' => $r->name])->values(),
            'permissions' => $this->when($this->isStaff(), fn () => $this->isSuperAdmin() ? ['*'] : $this->permissionSlugs()),
            'profile' => $profile ? [
                'address' => $profile->address,
                'city' => $profile->city ?? null,
                'state_id' => $profile->state_id ?? null,
                'state' => $profile->state_id ?? null ? $profile->state?->name : null,
                'pincode' => $profile->pincode ?? null,
                'employee_code' => $profile->employee_code ?? null,
                'designation' => $profile->designation ?? null,
                'department' => $profile->department ?? null,
                'verification_status' => $profile->verification_status ?? null,
            ] : null,
        ];
    }
}
