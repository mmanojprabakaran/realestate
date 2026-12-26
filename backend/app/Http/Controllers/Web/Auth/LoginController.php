<?php

namespace App\Http\Controllers\Web\Auth;

use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Session login for the public portal (buyers/sellers) and the admin web app (staff). */
class LoginController extends Controller
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function showPortal(): View
    {
        return view('auth.login');
    }

    public function showAdmin(): View
    {
        return view('admin.auth.login');
    }

    public function portalLogin(LoginRequest $request): RedirectResponse
    {
        $user = $this->auth->attempt($request->input('identifier'), $request->input('password'), AuthService::CHANNEL_WEB, [UserType::BUYER, UserType::SELLER]);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('account.dashboard'));
    }

    public function adminLogin(LoginRequest $request): RedirectResponse
    {
        $user = $this->auth->attempt($request->input('identifier'), $request->input('password'), AuthService::CHANNEL_ADMIN_WEB, [UserType::STAFF]);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        $isStaff = $user?->isStaff();
        if ($user) {
            $this->auth->logEvent($user, $user->email, 'LOGOUT', $isStaff ? AuthService::CHANNEL_ADMIN_WEB : AuthService::CHANNEL_WEB);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($isStaff ? 'admin.login' : 'login')->with('success', 'You have been logged out.');
    }
}
