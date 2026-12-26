<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\EnquiryApiController;
use App\Http\Controllers\Api\V1\FollowupApiController;
use App\Http\Controllers\Api\V1\MasterDataController;
use App\Http\Controllers\Api\V1\NotificationApiController;
use App\Http\Controllers\Api\V1\PropertyApiController;
use App\Http\Controllers\Api\V1\ReportApiController;
use App\Http\Controllers\Api\V1\SiteVisitApiController;
use App\Support\ApiResponse;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->middleware('throttle:api')->group(function () {

    Route::get('/', fn () => ApiResponse::success(['version' => 'v1', 'name' => config('app.name')]))->name('index');

    // Public lookups & published properties
    Route::get('masters', [MasterDataController::class, 'index'])->name('masters');
    Route::get('locations', [MasterDataController::class, 'locations'])->name('locations');
    Route::get('settings/public', [MasterDataController::class, 'publicSettings'])->name('settings.public');
    Route::get('properties', [PropertyApiController::class, 'publicIndex'])->name('properties.index');
    Route::get('properties/{id}', [PropertyApiController::class, 'publicShow'])->whereNumber('id')->name('properties.show');

    // Authentication
    Route::prefix('auth')->name('auth.')->group(function () {
        Route::middleware('throttle:otp')->group(function () {
            Route::post('otp/send', [AuthController::class, 'sendOtp'])->name('otp.send');
            Route::post('otp/verify', [AuthController::class, 'verifyOtp'])->name('otp.verify');
            Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->name('forgot');
        });
        Route::middleware('throttle:login')->group(function () {
            Route::post('register/buyer', [AuthController::class, 'registerBuyer'])->name('register.buyer');
            Route::post('register/seller', [AuthController::class, 'registerSeller'])->name('register.seller');
            Route::post('login', [AuthController::class, 'login'])->name('login');
            Route::post('reset-password', [AuthController::class, 'resetPassword'])->name('reset');
        });

        Route::middleware(['auth:sanctum', 'active'])->group(function () {
            Route::post('logout', [AuthController::class, 'logout'])->name('logout');
            Route::get('me', [AuthController::class, 'me'])->name('me');
            Route::put('profile', [AuthController::class, 'updateProfile'])->name('profile');
            Route::put('change-password', [AuthController::class, 'changePassword'])->name('password');
            Route::get('login-history', [AuthController::class, 'loginHistory'])->name('history');
        });
    });

    // Authenticated shared (notifications & device tokens)
    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('notifications', [NotificationApiController::class, 'index']);
        Route::post('notifications/{notification}/read', [NotificationApiController::class, 'markRead']);
        Route::post('notifications/read-all', [NotificationApiController::class, 'markAllRead']);
        Route::post('device-tokens', [NotificationApiController::class, 'registerDeviceToken']);
        Route::delete('device-tokens', [NotificationApiController::class, 'removeDeviceToken']);

        // Buyer APIs
        Route::prefix('buyer')->middleware('user.type:BUYER')->group(function () {
            Route::get('enquiries', [EnquiryApiController::class, 'buyerIndex']);
            Route::post('enquiries', [EnquiryApiController::class, 'buyerSubmit']);
            Route::get('favorites', [PropertyApiController::class, 'buyerFavorites']);
            Route::post('properties/{property}/favorite', [PropertyApiController::class, 'toggleFavorite']);
        });

        // Seller APIs
        Route::prefix('seller')->middleware('user.type:SELLER')->group(function () {
            Route::get('properties', [PropertyApiController::class, 'sellerIndex']);
            Route::post('properties', [PropertyApiController::class, 'sellerStore']);
            Route::post('properties/{property}/images', [PropertyApiController::class, 'uploadImage']);
            Route::post('properties/{property}/documents', [PropertyApiController::class, 'uploadDocument']);
        });

        // Admin & Staff APIs (used by React Native Admin Mobile App)
        Route::prefix('admin')->middleware('user.type:STAFF')->group(function () {
            Route::get('dashboard', [ReportApiController::class, 'dashboard']);
            Route::get('employees', [ReportApiController::class, 'employees']);
            Route::get('reports/employee-performance', [ReportApiController::class, 'employeePerformance'])->middleware('can:reports.view');

            Route::get('property-form', [PropertyApiController::class, 'adminFormOptions'])->middleware('can:properties.create');
            Route::post('properties', [PropertyApiController::class, 'adminStore'])->middleware('can:properties.create');
            Route::get('properties', [PropertyApiController::class, 'adminIndex'])->middleware('can:properties.view');
            Route::get('properties/{property}', [PropertyApiController::class, 'adminShow'])->middleware('can:properties.view');
            Route::post('properties/{property}/action', [PropertyApiController::class, 'adminAction'])->middleware('can:properties.approve');
            Route::post('properties/{property}/images', [PropertyApiController::class, 'uploadImage'])->middleware('can:properties.edit');
            Route::post('properties/{property}/documents', [PropertyApiController::class, 'uploadDocument'])->middleware('can:properties.edit');

            Route::get('enquiries', [EnquiryApiController::class, 'adminIndex']);
            Route::get('enquiries/{enquiry}', [EnquiryApiController::class, 'adminShow']);
            Route::post('enquiries/{enquiry}/assign', [EnquiryApiController::class, 'assign'])->middleware('can:enquiries.assign');
            Route::post('enquiries/{enquiry}/status', [EnquiryApiController::class, 'updateStatus'])->middleware('can:enquiries.update_status');
            Route::post('enquiries/{enquiry}/activities', [EnquiryApiController::class, 'addActivity'])->middleware('can:enquiries.add_activity');
            Route::get('enquiries/{enquiry}/timeline', [EnquiryApiController::class, 'timeline']);
            Route::post('enquiries/{enquiry}/won', [EnquiryApiController::class, 'markWon'])->middleware('can:enquiries.close');
            Route::post('enquiries/{enquiry}/lost', [EnquiryApiController::class, 'markLost'])->middleware('can:enquiries.close');

            Route::get('followups', [FollowupApiController::class, 'index']);
            Route::post('followups', [FollowupApiController::class, 'store'])->middleware('can:followups.manage');
            Route::post('followups/{followup}/complete', [FollowupApiController::class, 'complete'])->middleware('can:followups.manage');
            Route::post('followups/{followup}/reschedule', [FollowupApiController::class, 'reschedule'])->middleware('can:followups.manage');
            Route::post('followups/{followup}/cancel', [FollowupApiController::class, 'cancel'])->middleware('can:followups.manage');

            Route::get('site-visits', [SiteVisitApiController::class, 'index']);
            Route::post('site-visits', [SiteVisitApiController::class, 'store'])->middleware('can:site_visits.manage');
            Route::post('site-visits/{siteVisit}/complete', [SiteVisitApiController::class, 'complete'])->middleware('can:site_visits.manage');
            Route::post('site-visits/{siteVisit}/cancel', [SiteVisitApiController::class, 'cancel'])->middleware('can:site_visits.manage');
        });
    });
});
