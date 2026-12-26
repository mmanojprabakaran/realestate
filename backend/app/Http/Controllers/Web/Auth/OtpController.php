<?php

namespace App\Http\Controllers\Web\Auth;

use App\Enums\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\SendOtpRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Services\AuthService;
use App\Services\OtpService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** AJAX OTP endpoints used by the web registration and forgot-password forms (CSRF-protected). */
class OtpController extends Controller
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly OtpService $otp,
    ) {
    }

    public function send(SendOtpRequest $request): JsonResponse
    {
        $result = $this->auth->requestOtp($request->input('identifier'), OtpPurpose::from($request->input('purpose')));

        return ApiResponse::success($result, 'OTP sent. Please check your '.($result['channel'] === OtpService::CHANNEL_EMAIL ? 'email' : 'phone').'.');
    }

    public function verify(VerifyOtpRequest $request): JsonResponse
    {
        $purpose = OtpPurpose::from($request->input('purpose'));
        $identifier = $request->input('identifier');
        $channel = $purpose === OtpPurpose::REGISTRATION ? $this->otp->registrationChannel() : $this->otp->channelFor($identifier);

        return ApiResponse::success(['otp_token' => $this->otp->verify($identifier, $channel, $purpose, $request->input('otp'))], 'OTP verified.');
    }

    public function showForgot(): View
    {
        return view('auth.forgot-password', ['admin' => request()->routeIs('admin.*')]);
    }

    public function reset(ResetPasswordRequest $request): RedirectResponse
    {
        $user = $this->auth->resetPassword($request->input('identifier'), $request->input('otp_token'), $request->input('password'));

        return redirect()->route($user->isStaff() ? 'admin.login' : 'login')->with('success', 'Password reset successfully. Please log in with your new password.');
    }
}
