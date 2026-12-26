<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Models\EmployeeProfile;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function buyers(Request $request): View
    {
        $buyers = User::buyers()->with('buyerProfile.state')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($s) => $s->where('name', 'like', '%'.$request->input('q').'%')->orWhere('mobile', 'like', '%'.$request->input('q').'%')->orWhere('email', 'like', '%'.$request->input('q').'%')))
            ->latest('id')->paginate(20)->withQueryString();

        return view('admin.users.buyers', compact('buyers'));
    }

    public function sellers(Request $request): View
    {
        $sellers = User::sellers()->with('sellerProfile.state')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($s) => $s->where('name', 'like', '%'.$request->input('q').'%')->orWhere('mobile', 'like', '%'.$request->input('q').'%')->orWhere('email', 'like', '%'.$request->input('q').'%')))
            ->latest('id')->paginate(20)->withQueryString();

        return view('admin.users.sellers', compact('sellers'));
    }

    public function employees(Request $request): View
    {
        $employees = User::staff()->with(['employeeProfile.manager', 'roles'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->latest('id')->paginate(20)->withQueryString();

        return view('admin.users.employees', [
            'employees' => $employees,
            'roles' => Role::where('is_staff', true)->where('is_active', true)->orderBy('id')->get(),
            'managers' => User::staff()->active()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function storeEmployee(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'mobile' => ['required', 'regex:/^[6-9]\d{9}$/', 'unique:users,mobile'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
            'role_id' => ['required', Rule::exists('roles', 'id')->where('is_staff', true)],
            'designation' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'manager_id' => ['nullable', 'exists:users,id'],
            'joining_date' => ['nullable', 'date'],
        ]);

        $employee = DB::transaction(function () use ($request, $data) {
            $user = User::create([
                'name' => $data['name'],
                'mobile' => $data['mobile'],
                'email' => strtolower($data['email']),
                'password' => $data['password'],
                'user_type' => UserType::STAFF,
                'status' => UserStatus::ACTIVE,
                'email_verified_at' => now(),
                'mobile_verified_at' => now(),
                'created_by' => $request->user()->id,
            ]);
            $user->roles()->attach($data['role_id'], ['assigned_by' => $request->user()->id]);
            EmployeeProfile::create([
                'user_id' => $user->id,
                'employee_code' => config('realestate.codes.employee_prefix', 'EMP-').str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
                'designation' => $data['designation'] ?? null,
                'department' => $data['department'] ?? null,
                'manager_id' => $data['manager_id'] ?? null,
                'joining_date' => $data['joining_date'] ?? now()->toDateString(),
            ]);

            return $user;
        });

        $this->audit->log('employee.created', $employee, "Employee {$employee->name} created");

        return back()->with('success', "Employee {$employee->name} created.");
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        abort_if($user->isSuperAdmin(), 403, 'Super Admin status cannot be changed.');
        $data = $request->validate([
            'status' => ['required', 'in:ACTIVE,INACTIVE,BLOCKED'],
            'blocked_reason' => ['nullable', 'string', 'max:255'],
        ]);
        $user->update(['status' => $data['status'], 'blocked_reason' => $data['blocked_reason'] ?? null, 'updated_by' => $request->user()->id]);
        $this->audit->log('user.status_updated', $user, "User {$user->name} status set to {$data['status']}");

        return back()->with('success', "User status updated to {$data['status']}.");
    }

    public function verifySeller(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['verification_status' => ['required', 'in:VERIFIED,FLAGGED,UNVERIFIED'], 'verification_remarks' => ['nullable', 'string', 'max:1000']]);
        $user->sellerProfile()->update([
            'verification_status' => $data['verification_status'],
            'verification_remarks' => $data['verification_remarks'] ?? null,
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);
        $this->audit->log('seller.verified', $user, "Seller {$user->name} verification: {$data['verification_status']}");

        return back()->with('success', 'Seller verification updated.');
    }
}
