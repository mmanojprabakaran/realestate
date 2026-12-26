<?php

namespace App\Http\Controllers\Web\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Location;
use App\Services\AuthService;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly OtpService $otp,
    ) {
    }

    public function showBuyer(): View
    {
        return $this->form('buyer');
    }

    public function showSeller(): View
    {
        return $this->form('seller');
    }

    public function registerBuyer(RegisterRequest $request): RedirectResponse
    {
        $user = $this->auth->registerBuyer($request->validated());
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('account.dashboard')->with('success', 'Welcome! Your buyer account is ready.');
    }

    public function registerSeller(RegisterRequest $request): RedirectResponse
    {
        $user = $this->auth->registerSeller($request->validated());
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('account.dashboard')->with('success', 'Welcome! Your seller account is ready. You can now add your properties.');
    }

    private function form(string $type): View
    {
        return view('auth.register', [
            'type' => $type,
            'states' => Location::ofType(Location::STATE)->active()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
            'otpChannel' => $this->otp->registrationChannel(),
        ]);
    }
}
