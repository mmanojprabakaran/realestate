<?php

namespace App\Services\Sms;

use App\Services\SettingService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Generic HTTP gateway driver. Most Indian SMS providers (MSG91, Textlocal, Fast2SMS…) accept a
 * POST with api key, sender, mobile and message; adapt the payload keys here for the chosen provider.
 */
class HttpSmsSender implements SmsSender
{
    public function __construct(private readonly SettingService $settings)
    {
    }

    public function send(string $mobile, string $message, array $meta = []): bool
    {
        $url = $this->settings->get('sms_api_url', config('realestate.sms.api_url'));
        $key = $this->settings->get('sms_api_key', config('realestate.sms.api_key'));

        if (! $url || ! $key) {
            Log::warning('SMS gateway not configured; message not sent.', ['mobile' => $mobile]);

            return false;
        }

        try {
            $response = Http::timeout(10)->asForm()->post($url, [
                'apikey' => $key,
                'sender' => $this->settings->get('sms_sender_id', config('realestate.sms.sender_id')),
                'numbers' => $mobile,
                'message' => $message,
                'template_id' => $meta['template_id'] ?? $this->settings->get('sms_otp_template_id'),
            ]);

            return $response->successful();
        } catch (Throwable $e) {
            Log::error('SMS sending failed: '.$e->getMessage(), ['mobile' => $mobile]);

            return false;
        }
    }
}
