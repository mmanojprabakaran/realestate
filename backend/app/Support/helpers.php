<?php

use App\Services\SettingService;
use Illuminate\Support\Carbon;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return app(SettingService::class)->get($key, $default);
    }
}

if (! function_exists('business_tz')) {
    function business_tz(): string
    {
        return (string) setting('business_timezone', config('app.business_timezone'));
    }
}

if (! function_exists('local_time')) {
    /** Convert a stored (UTC) timestamp to the business timezone for display. */
    function local_time(mixed $value, string $format = 'd M Y, h:i A'): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return Carbon::parse($value)->setTimezone(business_tz())->format($format);
    }
}

if (! function_exists('to_utc')) {
    /** Parse a date/time entered in the business timezone and convert it to UTC for storage. */
    function to_utc(?string $value): ?Carbon
    {
        return $value ? Carbon::parse($value, business_tz())->utc() : null;
    }
}

if (! function_exists('money')) {
    /** Indian-style grouping (12,34,567) with the configured currency symbol. */
    function money(mixed $amount, bool $symbol = true): string
    {
        if ($amount === null || $amount === '') {
            return '—';
        }

        $amount = (float) $amount;
        $negative = $amount < 0;
        [$int, $dec] = explode('.', number_format(abs($amount), 2, '.', ''));
        $last3 = substr($int, -3);
        $rest = substr($int, 0, -3);
        $formatted = $rest !== '' ? preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest).','.$last3 : $last3;
        $formatted .= $dec !== '00' ? '.'.$dec : '';

        return ($negative ? '-' : '').($symbol ? setting('currency_symbol', '₹') : '').$formatted;
    }
}

if (! function_exists('short_money')) {
    /** Compact Indian notation: 45 L, 1.2 Cr. */
    function short_money(mixed $amount): string
    {
        if ($amount === null || $amount === '') {
            return '—';
        }
        $amount = (float) $amount;
        $symbol = setting('currency_symbol', '₹');

        return match (true) {
            $amount >= 1_00_00_000 => $symbol.rtrim(rtrim(number_format($amount / 1_00_00_000, 2), '0'), '.').' Cr',
            $amount >= 1_00_000 => $symbol.rtrim(rtrim(number_format($amount / 1_00_000, 2), '0'), '.').' L',
            default => money($amount),
        };
    }
}
