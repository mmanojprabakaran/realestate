<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

/** Development driver: writes outgoing SMS to the application log instead of sending. */
class LogSmsSender implements SmsSender
{
    public function send(string $mobile, string $message, array $meta = []): bool
    {
        Log::info("[SMS to {$mobile}] {$message}", $meta);

        return true;
    }
}
