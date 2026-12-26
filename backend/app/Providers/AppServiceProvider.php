<?php

namespace App\Providers;

use App\Models\User;
use App\Services\SettingService;
use App\Services\Sms\HttpSmsSender;
use App\Services\Sms\LogSmsSender;
use App\Services\Sms\SmsSender;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingService::class);

        $this->app->bind(SmsSender::class, function ($app) {
            $enabled = $app->make(SettingService::class)->get('sms_enabled', false);

            return config('realestate.sms.driver') === 'http' || $enabled
                ? $app->make(HttpSmsSender::class)
                : new LogSmsSender();
        });
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Password::defaults(fn () => Password::min(8)->letters()->mixedCase()->numbers());

        // Permission slugs are Gate abilities: @can('properties.approve'), ->middleware('can:properties.approve').
        // Super admin passes every check; null lets explicit policies/gates decide.
        Gate::before(function (User $user, string $ability) {
            if ($user->isSuperAdmin()) {
                return true;
            }

            return str_contains($ability, '.') && $user->hasPermission($ability) ? true : null;
        });

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(10)->by($request->ip()),
            Limit::perMinute(5)->by(strtolower((string) $request->input('identifier')).'|'.$request->ip()),
        ]);
        RateLimiter::for('otp', fn (Request $request) => [
            Limit::perMinute(5)->by($request->ip()),
            Limit::perHour(10)->by((string) $request->input('identifier', $request->input('mobile'))),
        ]);
        RateLimiter::for('public-forms', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));

        $this->applyMailSettings();
    }

    /** SMTP values saved in Master Settings override .env mail configuration. */
    private function applyMailSettings(): void
    {
        $settings = $this->app->make(SettingService::class);
        $host = $settings->get('smtp_host');
        if (! $host) {
            return;
        }

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => $host,
            'mail.mailers.smtp.port' => $settings->get('smtp_port', 587),
            'mail.mailers.smtp.username' => $settings->get('smtp_username'),
            'mail.mailers.smtp.password' => $settings->get('smtp_password'),
            'mail.mailers.smtp.encryption' => $settings->get('smtp_encryption', 'tls'),
            'mail.from.address' => $settings->get('mail_from_address', config('mail.from.address')),
            'mail.from.name' => $settings->get('mail_from_name', config('mail.from.name')),
        ]);
    }
}
