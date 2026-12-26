<?php

namespace Database\Seeders;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Models\EmployeeProfile;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            LocationSeeder::class,
            MasterDataSeeder::class,
            SettingsAndContentSeeder::class,
            NotificationTemplateSeeder::class,
        ]);

        $this->createSuperAdmin();
    }

    /** Initial super admin from ADMIN_EMAIL / ADMIN_MOBILE / ADMIN_PASSWORD (random password if unset). */
    private function createSuperAdmin(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@example.com');
        if (User::where('email', $email)->exists()) {
            return;
        }

        $password = env('ADMIN_PASSWORD') ?: Str::password(14);
        $admin = User::create([
            'name' => env('ADMIN_NAME', 'Super Admin'),
            'email' => $email,
            'mobile' => env('ADMIN_MOBILE', '9000000000'),
            'password' => $password,
            'user_type' => UserType::STAFF,
            'status' => UserStatus::ACTIVE,
            'email_verified_at' => now(),
            'mobile_verified_at' => now(),
        ]);
        $admin->roles()->attach(Role::where('slug', Role::SUPER_ADMIN)->value('id'));
        EmployeeProfile::create([
            'user_id' => $admin->id,
            'employee_code' => config('realestate.codes.employee_prefix').'0001',
            'designation' => 'Administrator',
            'department' => 'Management',
            'joining_date' => now(),
        ]);

        if (! env('ADMIN_PASSWORD')) {
            $this->command?->warn("Super admin created: {$email} / {$password}  — change this password after first login.");
        }
    }
}
