<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\DeviceToken;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Firebase Cloud Messaging (HTTP v1) sender.
 * Reads project ID and service-account JSON from Master Settings (or config/realestate.php).
 * When disabled or unconfigured, logs the push payload without failing the request.
 */
class FirebasePushService
{
    public function __construct(private readonly SettingService $settings)
    {
    }

    public function sendForNotification(AppNotification $notification): void
    {
        $tokens = DeviceToken::where('user_id', $notification->user_id)
            ->where('is_active', true)
            ->pluck('token');

        if ($tokens->isEmpty()) {
            return;
        }

        if (! $this->settings->get('firebase_enabled', false)) {
            Log::info('[FCM disabled] Would push', ['user_id' => $notification->user_id, 'title' => $notification->title, 'data' => $notification->data]);

            return;
        }

        $projectId = $this->settings->get('firebase_project_id', config('realestate.firebase.project_id'));
        $accessToken = $this->accessToken();
        if (! $projectId || ! $accessToken) {
            Log::warning('FCM enabled but credentials/project_id are missing.');

            return;
        }

        $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
        $data = array_map('strval', $notification->data ?? []);

        foreach ($tokens as $token) {
            try {
                $resp = Http::withToken($accessToken)->timeout(8)->post($url, [
                    'message' => [
                        'token' => $token,
                        'notification' => ['title' => $notification->title, 'body' => (string) $notification->body],
                        'data' => $data,
                    ],
                ]);
                if ($resp->status() === 404 || str_contains($resp->body(), 'UNREGISTERED')) {
                    DeviceToken::where('token_hash', hash('sha256', $token))->update(['is_active' => false]);
                }
            } catch (Throwable $e) {
                Log::error('FCM push error: '.$e->getMessage());
            }
        }

        $notification->update(['push_sent_at' => now()]);
    }

    private function accessToken(): ?string
    {
        $json = $this->settings->get('firebase_service_account');
        if (! $json && ($path = config('realestate.firebase.credentials')) && file_exists(base_path($path))) {
            $json = file_get_contents(base_path($path));
        }
        $creds = $json ? json_decode($json, true) : null;
        if (! is_array($creds) || empty($creds['client_email']) || empty($creds['private_key'])) {
            return null;
        }

        $now = time();
        $header = rtrim(strtr(base64_encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])), '+/', '-_'), '=');
        $claims = rtrim(strtr(base64_encode(json_encode([
            'iss' => $creds['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ])), '+/', '-_'), '=');

        $signature = '';
        if (! openssl_sign("{$header}.{$claims}", $signature, $creds['private_key'], OPENSSL_ALGO_SHA256)) {
            return null;
        }
        $jwt = "{$header}.{$claims}.".rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');

        $resp = Http::asForm()->timeout(8)->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]);

        return $resp->json('access_token');
    }
}
