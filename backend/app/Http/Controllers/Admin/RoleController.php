<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function index(): View
    {
        return view('admin.roles.index', [
            'roles' => Role::withCount(['users', 'permissions'])->orderByDesc('is_staff')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Role(['is_staff' => true, 'is_active' => true]));
    }

    public function edit(Role $role): View
    {
        return $this->form($role->load('permissions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $role = DB::transaction(function () use ($data) {
            $role = Role::create([
                'name' => $data['name'],
                'slug' => Str::slug($data['name']),
                'description' => $data['description'] ?? null,
                'is_staff' => true,
                'is_active' => $data['is_active'],
            ]);
            $role->permissions()->sync($data['permissions'] ?? []);

            return $role;
        });

        $this->audit->log('role.created', $role, "Role {$role->name} created", new: ['permissions' => $data['permissions'] ?? []]);

        return redirect()->route('admin.roles.index')->with('success', 'Role created.');
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        abort_if($role->slug === Role::SUPER_ADMIN, 403, 'The Super Admin role always has full access.');
        $data = $this->validated($request, $role);
        $before = $role->permissions()->pluck('permissions.id')->all();

        DB::transaction(function () use ($role, $data) {
            $role->update([
                'name' => $role->is_system ? $role->name : $data['name'],
                'description' => $data['description'] ?? null,
                'is_active' => $role->is_system ? true : $data['is_active'],
            ]);
            if ($role->is_staff) {
                $role->permissions()->sync($data['permissions'] ?? []);
            }
        });

        $this->audit->log('role.updated', $role, "Role {$role->name} updated", ['permissions' => $before], ['permissions' => $data['permissions'] ?? []]);

        return redirect()->route('admin.roles.index')->with('success', 'Role updated.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        abort_if($role->is_system, 403, 'System roles cannot be deleted.');
        if ($role->users()->exists()) {
            return back()->with('error', 'This role is assigned to users. Reassign them before deleting.');
        }

        $role->delete();
        $this->audit->log('role.deleted', $role, "Role {$role->name} deleted");

        return redirect()->route('admin.roles.index')->with('success', 'Role deleted.');
    }

    private function form(Role $role): View
    {
        return view('admin.roles.form', [
            'role' => $role,
            'permissions' => Permission::orderBy('module')->orderBy('id')->get()->groupBy('module'),
            'assigned' => $role->exists ? $role->permissions->pluck('id')->all() : [],
        ]);
    }

    private function validated(Request $request, ?Role $role = null): array
    {
        $request->merge(['is_active' => $request->boolean('is_active')]);

        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role?->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
            'permissions' => ['array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);
    }
}
