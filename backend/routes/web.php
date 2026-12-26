<?php

use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DealController;
use App\Http\Controllers\Admin\EnquiryController;
use App\Http\Controllers\Admin\FollowupController;
use App\Http\Controllers\Admin\LogController;
use App\Http\Controllers\Admin\MasterController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PropertyController as AdminPropertyController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SiteVisitController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Web\AccountController;
use App\Http\Controllers\Web\Auth\LoginController;
use App\Http\Controllers\Web\Auth\OtpController;
use App\Http\Controllers\Web\Auth\RegisterController;
use App\Http\Controllers\Web\BuyerPortalController;
use App\Http\Controllers\Web\PublicController;
use App\Http\Controllers\Web\SellerPropertyController;
use Illuminate\Support\Facades\Route;

/*
| Public website
*/
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('about', [PublicController::class, 'about'])->name('about');
Route::get('properties', [PublicController::class, 'properties'])->name('properties.index');
Route::get('properties/{slug}', [PublicController::class, 'propertyShow'])->name('properties.show');
Route::get('contact', [PublicController::class, 'contactShow'])->name('contact.show');
Route::post('contact', [PublicController::class, 'contactSubmit'])->middleware('throttle:public-forms')->name('contact.submit');
Route::get('faq', [PublicController::class, 'faq'])->name('faq');
Route::get('page/{slug}', [PublicController::class, 'page'])->name('page.show');
Route::view('api/docs', 'docs.swagger')->name('api.docs');

/*
| Buyer / seller authentication
*/
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'showPortal'])->name('login');
    Route::post('login', [LoginController::class, 'portalLogin'])->middleware('throttle:login');
    Route::get('register/buyer', [RegisterController::class, 'showBuyer'])->name('register.buyer');
    Route::post('register/buyer', [RegisterController::class, 'registerBuyer'])->middleware('throttle:login');
    Route::get('register/seller', [RegisterController::class, 'showSeller'])->name('register.seller');
    Route::post('register/seller', [RegisterController::class, 'registerSeller'])->middleware('throttle:login');
    Route::get('forgot-password', [OtpController::class, 'showForgot'])->name('password.request');
    Route::post('reset-password', [OtpController::class, 'reset'])->middleware('throttle:login')->name('password.reset');
    Route::middleware('throttle:otp')->group(function () {
        Route::post('otp/send', [OtpController::class, 'send'])->name('otp.send');
        Route::post('otp/verify', [OtpController::class, 'verify'])->name('otp.verify');
    });
});

Route::post('logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

/*
| Buyer / seller shared account
*/
Route::prefix('account')->name('account.')->middleware(['auth', 'active', 'user.type:BUYER,SELLER'])->group(function () {
    Route::get('/', fn () => auth()->user()->isSeller() ? redirect()->route('seller.dashboard') : redirect()->route('buyer.dashboard'))->name('dashboard');
    Route::get('profile', [AccountController::class, 'profile'])->name('profile');
    Route::put('profile', [AccountController::class, 'updateProfile'])->name('profile.update');
    Route::put('password', [AccountController::class, 'changePassword'])->name('password.update');
});

/*
| Seller portal
*/
Route::prefix('seller')->name('seller.')->middleware(['auth', 'active', 'user.type:SELLER'])->group(function () {
    Route::get('dashboard', [SellerPropertyController::class, 'dashboard'])->name('dashboard');
    Route::get('properties', [SellerPropertyController::class, 'index'])->name('properties.index');
    Route::get('properties/create', [SellerPropertyController::class, 'create'])->name('properties.create');
    Route::post('properties', [SellerPropertyController::class, 'store'])->name('properties.store');
    Route::get('properties/{property}/edit', [SellerPropertyController::class, 'edit'])->name('properties.edit');
    Route::put('properties/{property}', [SellerPropertyController::class, 'update'])->name('properties.update');
    Route::post('properties/{property}/request', [SellerPropertyController::class, 'requestStatus'])->name('properties.request');
});

/*
| Buyer portal
*/
Route::prefix('buyer')->name('buyer.')->middleware(['auth', 'active', 'user.type:BUYER'])->group(function () {
    Route::get('dashboard', [BuyerPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('enquiries', [BuyerPortalController::class, 'enquiries'])->name('enquiries.index');
    Route::post('properties/{property}/enquire', [BuyerPortalController::class, 'submitEnquiry'])->name('enquiries.store');
    Route::get('favorites', [BuyerPortalController::class, 'favorites'])->name('favorites.index');
    Route::post('properties/{property}/favorite', [BuyerPortalController::class, 'toggleFavorite'])->name('favorites.toggle');
});

/*
| Admin web application
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [LoginController::class, 'showAdmin'])->name('login');
        Route::post('login', [LoginController::class, 'adminLogin'])->middleware('throttle:login');
        Route::get('forgot-password', [OtpController::class, 'showForgot'])->name('password.request');
    });

    Route::middleware(['auth', 'active', 'user.type:STAFF'])->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('profile', [AccountController::class, 'profile'])->name('profile');
        Route::put('profile', [AccountController::class, 'updateProfile'])->name('profile.update');
        Route::put('password', [AccountController::class, 'changePassword'])->name('password.update');

        // Notifications
        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
        Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

        // Properties
        Route::middleware('can:properties.create')->group(function () {
            Route::get('properties/create', [AdminPropertyController::class, 'create'])->name('properties.create');
            Route::post('properties', [AdminPropertyController::class, 'store'])->name('properties.store');
        });
        Route::middleware('can:properties.edit')->group(function () {
            Route::get('properties/{property}/edit', [AdminPropertyController::class, 'edit'])->name('properties.edit');
            Route::put('properties/{property}', [AdminPropertyController::class, 'update'])->name('properties.update');
            Route::delete('property-images/{image}', [AdminPropertyController::class, 'destroyImage'])->name('properties.images.destroy');
        });
        Route::middleware('can:properties.view')->group(function () {
            Route::get('properties', [AdminPropertyController::class, 'index'])->name('properties.index');
            Route::get('properties/{property}', [AdminPropertyController::class, 'show'])->name('properties.show');
        });
        Route::post('properties/{property}/action', [AdminPropertyController::class, 'action'])->middleware('can:properties.approve')->name('properties.action');
        Route::post('properties/{property}/featured', [AdminPropertyController::class, 'toggleFeatured'])->middleware('can:properties.publish')->name('properties.featured');
        Route::post('property-documents/{document}/verify', [AdminPropertyController::class, 'verifyDocument'])->middleware('can:properties.verify_documents')->name('properties.documents.verify');
        Route::get('property-documents/{document}/download', [AdminPropertyController::class, 'downloadDocument'])->middleware('can:properties.view_private')->name('properties.documents.download');
        Route::post('property-requests/{propertyRequest}', [AdminPropertyController::class, 'handleRequest'])->middleware('can:properties.mark_sold')->name('properties.requests.handle');

        // CRM & Enquiries
        Route::get('enquiries', [EnquiryController::class, 'index'])->name('enquiries.index');
        Route::get('enquiries/{enquiry}', [EnquiryController::class, 'show'])->name('enquiries.show');
        Route::post('enquiries/{enquiry}/assign', [EnquiryController::class, 'assign'])->middleware('can:enquiries.assign')->name('enquiries.assign');
        Route::post('enquiries/{enquiry}/status', [EnquiryController::class, 'updateStatus'])->middleware('can:enquiries.update_status')->name('enquiries.status');
        Route::post('enquiries/{enquiry}/activities', [EnquiryController::class, 'addActivity'])->middleware('can:enquiries.add_activity')->name('enquiries.activities.store');
        Route::post('enquiries/{enquiry}/won', [EnquiryController::class, 'markWon'])->middleware('can:enquiries.close')->name('enquiries.won');
        Route::post('enquiries/{enquiry}/lost', [EnquiryController::class, 'markLost'])->middleware('can:enquiries.close')->name('enquiries.lost');
        Route::post('enquiries/{enquiry}/reopen', [EnquiryController::class, 'reopen'])->middleware('can:enquiries.reopen')->name('enquiries.reopen');

        // Follow-ups
        Route::get('followups', [FollowupController::class, 'index'])->name('followups.index');
        Route::post('enquiries/{enquiry}/followups', [FollowupController::class, 'store'])->middleware('can:followups.manage')->name('followups.store');
        Route::post('followups/{followup}/complete', [FollowupController::class, 'complete'])->middleware('can:followups.manage')->name('followups.complete');
        Route::post('followups/{followup}/reschedule', [FollowupController::class, 'reschedule'])->middleware('can:followups.manage')->name('followups.reschedule');
        Route::post('followups/{followup}/cancel', [FollowupController::class, 'cancel'])->middleware('can:followups.manage')->name('followups.cancel');

        // Site Visits
        Route::get('site-visits', [SiteVisitController::class, 'index'])->name('site-visits.index');
        Route::post('enquiries/{enquiry}/site-visits', [SiteVisitController::class, 'store'])->middleware('can:site_visits.manage')->name('site-visits.store');
        Route::post('site-visits/{siteVisit}/complete', [SiteVisitController::class, 'complete'])->middleware('can:site_visits.manage')->name('site-visits.complete');
        Route::post('site-visits/{siteVisit}/cancel', [SiteVisitController::class, 'cancel'])->middleware('can:site_visits.manage')->name('site-visits.cancel');

        // Deals
        Route::get('deals', [DealController::class, 'index'])->middleware('can:deals.view')->name('deals.index');
        Route::post('deals/{deal}/payments', [DealController::class, 'addPayment'])->middleware('can:deals.manage')->name('deals.payments.store');

        // Users (Buyers, Sellers, Employees)
        Route::get('buyers', [UserManagementController::class, 'buyers'])->middleware('can:buyers.view')->name('buyers.index');
        Route::get('sellers', [UserManagementController::class, 'sellers'])->middleware('can:sellers.view')->name('sellers.index');
        Route::post('sellers/{user}/verify', [UserManagementController::class, 'verifySeller'])->middleware('can:sellers.verify')->name('sellers.verify');
        Route::get('employees', [UserManagementController::class, 'employees'])->middleware('can:employees.view')->name('employees.index');
        Route::post('employees', [UserManagementController::class, 'storeEmployee'])->middleware('can:employees.manage')->name('employees.store');
        Route::post('users/{user}/status', [UserManagementController::class, 'updateStatus'])->name('users.status');

        // Reports & Contacts
        Route::get('reports/{report?}', [ReportController::class, 'index'])->middleware('can:reports.view')->name('reports.index');
        Route::get('contacts', [ContactMessageController::class, 'index'])->middleware('can:contact_messages.view')->name('contacts.index');
        Route::put('contacts/{contactMessage}', [ContactMessageController::class, 'update'])->middleware('can:contact_messages.view')->name('contacts.update');

        // Masters, Roles, Settings, Logs
        Route::get('masters/{master?}', [MasterController::class, 'index'])->name('masters.index');
        Route::post('masters/{master}', [MasterController::class, 'store'])->name('masters.store');
        Route::put('masters/{master}/{id}', [MasterController::class, 'update'])->whereNumber('id')->name('masters.update');
        Route::delete('masters/{master}/{id}', [MasterController::class, 'destroy'])->whereNumber('id')->name('masters.destroy');
        Route::resource('roles', RoleController::class)->except('show')->middleware('can:roles.manage');
        Route::get('settings/{group?}', [SettingController::class, 'edit'])->middleware('can:settings.manage')->name('settings.edit');
        Route::put('settings/{group}', [SettingController::class, 'update'])->middleware('can:settings.manage')->name('settings.update');
        Route::middleware('can:audit_logs.view')->group(function () {
            Route::get('logs/audit', [LogController::class, 'audit'])->name('logs.audit');
            Route::get('logs/logins', [LogController::class, 'logins'])->name('logs.logins');
        });
    });
});
