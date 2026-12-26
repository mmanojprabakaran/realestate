<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OtpPurpose;
use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\SendOtpRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuthService;
use App\Services\OtpService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly OtpService $otp,
    ) {
    }

    public function sendOtp(SendOtpRequest $request): JsonResponse
    {
        $result = $this->auth->requestOtp($request->input('identifier'), OtpPurpose::from($request->input('purpose')));

        return ApiResponse::success($result, 'If the details are valid, an OTP has been sent.');
    }

    public function verifyOtp(VerifyOtpRequest $request): JsonResponse
    {
        $purpose = OtpPurpose::from($request->input('purpose'));
        $identifier = $request->input('identifier');
        $channel = $purpose === OtpPurpose::REGISTRATION ? $this->otp->registrationChannel() : $this->otp->channelFor($identifier);

        $token = $this->otp->verify($identifier, $channel, $purpose, $request->input('otp'));

        return ApiResponse::success(['otp_token' => $token], 'OTP verified.');
    }

    public function registerBuyer(RegisterRequest $request): JsonResponse
    {
        $user = $this->auth->registerBuyer($request->validated());

        return $this->issueToken($user, $request, 'Registration successful.', 201);
    }

    public function registerSeller(RegisterRequest $request): JsonResponse
    {
        $user = $this->auth->registerSeller($request->validated());

        return $this->issueToken($user, $request, 'Registration successful.', 201);
    }

    /**
     * `app=admin` (mobile admin app) accepts staff only; otherwise buyers and sellers.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $isAdminApp = $request->input('app', $request->header('X-App')) === 'admin';
        $user = $this->auth->attempt(
            $request->input('identifier'),
            $request->input('password'),
            $isAdminApp ? AuthService::CHANNEL_MOBILE : AuthService::CHANNEL_API,
            $isAdminApp ? [UserType::STAFF] : [UserType::BUYER, UserType::SELLER],
        );

        return $this->issueToken($user, $request, 'Login successful.');
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($deviceToken = $request->input('device_token')) {
            $user->deviceTokens()->where('token_hash', hash('sha256', $deviceToken))->update(['is_active' => false]);
        }

        $user->currentAccessToken()?->delete();
        $this->auth->logEvent($user, $user->email, 'LOGOUT', AuthService::CHANNEL_API);

        return ApiResponse::success(null, 'Logged out.');
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['identifier' => ['required', 'string', 'max:191']]);
        $result = $this->auth->requestOtp($request->input('identifier'), OtpPurpose::PASSWORD_RESET);

        return ApiResponse::success($result, 'If an account exists, an OTP has been sent.');
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $this->auth->resetPassword($request->input('identifier'), $request->input('otp_token'), $request->input('password'));

        return ApiResponse::success(null, 'Password reset successfully. Please log in.');
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success(new UserResource($this->loadProfile($request->user())));
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $this->auth->updateProfile($request->user(), $request->validated());

        return ApiResponse::success(new UserResource($this->loadProfile($user)), 'Profile updated.');
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        $this->auth->changePassword($user, $request->input('current_password'), $request->input('password'));
        // Sign out every other device after a password change.
        $user->tokens()->where('id', '!=', $user->currentAccessToken()?->id)->delete();

        return ApiResponse::success(null, 'Password changed.');
    }

    public function loginHistory(Request $request): JsonResponse
    {
        $logs = $request->user()->loginLogs()->latest('id')
            ->paginate(ApiResponse::perPage(), ['id', 'event', 'channel', 'ip_address', 'user_agent', 'created_at']);

        return ApiResponse::success($logs);
    }

    private function issueToken(User $user, Request $request, string $message, int $status = 200): JsonResponse
    {
        $token = $user->createToken(mb_substr($request->input('device_name') ?: 'api', 0, 150))->plainTextToken;

        return ApiResponse::success([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($this->loadProfile($user)),
        ], $message, $status);
    }

    private function loadProfile(User $user): User
    {
        return $user->load(['roles', 'buyerProfile.state', 'sellerProfile.state', 'employeeProfile']);
    }
}
