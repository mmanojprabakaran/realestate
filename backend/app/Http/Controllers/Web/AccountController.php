<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Models\Location;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Buyer/seller account area. Dashboards gain property and enquiry statistics in later phases. */
class AccountController extends Controller
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function dashboard(Request $request): View
    {
        return view('account.dashboard', ['user' => $request->user()->load('buyerProfile', 'sellerProfile')]);
    }

    public function profile(Request $request): View
    {
        $user = $request->user();

        return view($user->isStaff() ? 'admin.profile' : 'account.profile', [
            'user' => $user->load('buyerProfile', 'sellerProfile', 'employeeProfile', 'roles'),
            'logins' => $user->loginLogs()->latest('id')->limit(10)->get(),
            'states' => Location::ofType(Location::STATE)->active()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        $this->auth->updateProfile($request->user(), $request->validated());

        return back()->with('success', 'Profile updated.');
    }

    public function changePassword(ChangePasswordRequest $request): RedirectResponse
    {
        $this->auth->changePassword($request->user(), $request->input('current_password'), $request->input('password'));
        $request->session()->regenerate();

        return back()->with('success', 'Password changed.');
    }
}
