<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class RolePermissionSeeder extends Seeder
{
    /** module => [slug suffix => label] */
    public const PERMISSIONS = [
        'dashboard' => ['view' => 'View dashboard'],
        'properties' => [
            'view' => 'View properties',
            'create' => 'Create properties',
            'edit' => 'Edit properties',
            'approve' => 'Approve / reject / request changes',
            'publish' => 'Publish / schedule / unpublish',
            'suspend' => 'Suspend properties',
            'archive' => 'Archive properties',
            'view_private' => 'View seller contact and documents',
            'verify_documents' => 'Verify property documents',
            'mark_sold' => 'Confirm sold / rented / unavailable',
        ],
        'buyers' => ['view' => 'View buyers', 'manage' => 'Activate / block buyers'],
        'sellers' => ['view' => 'View sellers', 'manage' => 'Activate / block sellers', 'verify' => 'Verify sellers'],
        'enquiries' => [
            'view_all' => 'View all enquiries',
            'view_team' => 'View team enquiries',
            'view_assigned' => 'View assigned enquiries',
            'create' => 'Create enquiries (phone / walk-in)',
            'assign' => 'Assign / reassign enquiries',
            'update_status' => 'Update enquiry status',
            'add_activity' => 'Add CRM activity',
            'close' => 'Mark enquiries won / lost',
            'reopen' => 'Reopen won / lost enquiries',
        ],
        'followups' => ['manage' => 'Create / complete / reschedule follow-ups'],
        'site_visits' => ['manage' => 'Schedule / update site visits'],
        'deals' => ['view' => 'View deals', 'manage' => 'Record deal payments'],
        'employees' => ['view' => 'View employees and performance', 'manage' => 'Create / edit employees'],
        'reports' => ['view' => 'View reports', 'export' => 'Export reports'],
        'contact_messages' => ['view' => 'View contact messages'],
        'masters' => ['manage' => 'Manage master data'],
        'content' => ['manage' => 'Manage website content (pages, FAQ, testimonials)'],
        'settings' => ['manage' => 'Manage system settings'],
        'roles' => ['manage' => 'Manage roles and permissions'],
        'audit_logs' => ['view' => 'View audit and login logs'],
    ];

    public function run(): void
    {
        foreach (self::PERMISSIONS as $module => $actions) {
            foreach ($actions as $action => $label) {
                Permission::updateOrCreate(
                    ['slug' => "{$module}.{$action}"],
                    ['name' => $label, 'module' => $module]
                );
            }
        }

        $all = Permission::pluck('slug')->all();
        $roles = [
            Role::SUPER_ADMIN => ['Super Admin', 'Full system access', true, $all],
            Role::ADMIN => ['Admin', 'Overall management', true, array_values(array_diff($all, ['roles.manage']))],
            Role::PROPERTY_MANAGER => ['Property Manager', 'Property verification and approval', true, [
                'dashboard.view', 'properties.view', 'properties.create', 'properties.edit', 'properties.approve',
                'properties.publish', 'properties.suspend', 'properties.archive', 'properties.view_private',
                'properties.verify_documents', 'properties.mark_sold', 'sellers.view', 'sellers.verify', 'reports.view',
            ]],
            Role::SALES_MANAGER => ['Sales Manager', 'Team and enquiry management', true, [
                'dashboard.view', 'properties.view', 'buyers.view', 'enquiries.view_team', 'enquiries.create',
                'enquiries.assign', 'enquiries.update_status', 'enquiries.add_activity', 'enquiries.close',
                'enquiries.reopen', 'followups.manage', 'site_visits.manage', 'deals.view', 'deals.manage',
                'employees.view', 'reports.view', 'reports.export', 'contact_messages.view',
            ]],
            Role::SALES_EXECUTIVE => ['Sales Executive', 'Assigned enquiries and follow-ups', true, [
                'dashboard.view', 'properties.view', 'enquiries.view_assigned', 'enquiries.create',
                'enquiries.update_status', 'enquiries.add_activity', 'enquiries.close', 'followups.manage',
                'site_visits.manage',
            ]],
            Role::VIEWER => ['Viewer', 'Read-only dashboard and reports', true, [
                'dashboard.view', 'properties.view', 'reports.view',
            ]],
            Role::BUYER => ['Buyer', 'Registered property buyer', false, []],
            Role::SELLER => ['Seller', 'Registered property seller', false, []],
        ];

        foreach ($roles as $slug => [$name, $description, $isStaff, $permissions]) {
            $role = Role::updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'description' => $description,
                'is_system' => true,
                'is_staff' => $isStaff,
                'is_active' => true,
            ]);
            $role->permissions()->sync(Permission::whereIn('slug', $permissions)->pluck('id'));
        }
    }

    public static function label(string $module): string
    {
        return Str::headline($module);
    }
}
