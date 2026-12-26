<?php

namespace App\Services;

use App\Models\SystemSetting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SettingService
{
    private const CACHE_KEY = 'system_settings.all';

    /** Setting definitions editable from Master Settings, grouped by screen. */
    public const DEFINITIONS = [
        'website' => [
            'site_name' => ['label' => 'Company / Site Name', 'type' => 'string', 'public' => true],
            'site_tagline' => ['label' => 'Tagline', 'type' => 'string', 'public' => true],
            'company_description' => ['label' => 'Company Description', 'type' => 'text', 'public' => true],
            'company_mission' => ['label' => 'Mission', 'type' => 'text', 'public' => true],
            'company_vision' => ['label' => 'Vision', 'type' => 'text', 'public' => true],
            'company_image' => ['label' => 'Company Image', 'type' => 'image', 'public' => true],
            'founder_photo' => ['label' => 'Founder Photo', 'type' => 'image', 'public' => true],
            'founder_name' => ['label' => 'Founder Name', 'type' => 'string', 'public' => true],
            'founder_title' => ['label' => 'Founder Title', 'type' => 'string', 'public' => true],
            'site_logo' => ['label' => 'Logo', 'type' => 'image', 'public' => true],
            'hero_title' => ['label' => 'Hero Title', 'type' => 'string', 'public' => true],
            'hero_subtitle' => ['label' => 'Hero Subtitle', 'type' => 'string', 'public' => true],
            'hero_image' => ['label' => 'Hero Banner Image', 'type' => 'image', 'public' => true],
            'contact_phone' => ['label' => 'Contact Phone', 'type' => 'string', 'public' => true],
            'contact_whatsapp' => ['label' => 'WhatsApp Number', 'type' => 'string', 'public' => true],
            'contact_email' => ['label' => 'Contact Email', 'type' => 'string', 'public' => true],
            'contact_address' => ['label' => 'Office Address', 'type' => 'text', 'public' => true],
            'office_hours' => ['label' => 'Office Hours', 'type' => 'string', 'public' => true],
            'map_embed_url' => ['label' => 'Office Google Map Embed URL', 'type' => 'string', 'public' => true],
        ],
        'application' => [
            'business_timezone' => ['label' => 'Business Timezone', 'type' => 'string'],
            'currency_symbol' => ['label' => 'Currency Symbol', 'type' => 'string', 'public' => true],
            'registration_otp_channel' => ['label' => 'Registration OTP Channel (SMS/EMAIL)', 'type' => 'string'],
            'property_auto_expiry_days' => ['label' => 'Listing Expiry (days, 0 = never)', 'type' => 'int'],
            'duplicate_enquiry_days' => ['label' => 'Duplicate Enquiry Window (days)', 'type' => 'int'],
            'followup_day_reminder_time' => ['label' => 'Daily Follow-up Reminder Time (HH:MM)', 'type' => 'string'],
            'admin_notification_emails' => ['label' => 'Admin Alert Emails (comma separated)', 'type' => 'string'],
        ],
        'smtp' => [
            'smtp_host' => ['label' => 'SMTP Host', 'type' => 'string'],
            'smtp_port' => ['label' => 'SMTP Port', 'type' => 'int'],
            'smtp_username' => ['label' => 'SMTP Username', 'type' => 'string'],
            'smtp_password' => ['label' => 'SMTP Password', 'type' => 'secret'],
            'smtp_encryption' => ['label' => 'Encryption (tls/ssl)', 'type' => 'string'],
            'mail_from_address' => ['label' => 'From Address', 'type' => 'string'],
            'mail_from_name' => ['label' => 'From Name', 'type' => 'string'],
        ],
        'sms' => [
            'sms_enabled' => ['label' => 'Enable SMS', 'type' => 'bool'],
            'sms_api_url' => ['label' => 'SMS Gateway URL', 'type' => 'string'],
            'sms_api_key' => ['label' => 'SMS API Key', 'type' => 'secret'],
            'sms_sender_id' => ['label' => 'Sender ID', 'type' => 'string'],
            'sms_otp_template_id' => ['label' => 'OTP Template ID (DLT)', 'type' => 'string'],
            'whatsapp_enabled' => ['label' => 'Enable WhatsApp (future)', 'type' => 'bool'],
            'whatsapp_api_url' => ['label' => 'WhatsApp API URL', 'type' => 'string'],
            'whatsapp_api_key' => ['label' => 'WhatsApp API Key', 'type' => 'secret'],
        ],
        'firebase' => [
            'firebase_enabled' => ['label' => 'Enable Push Notifications', 'type' => 'bool'],
            'firebase_project_id' => ['label' => 'Firebase Project ID', 'type' => 'string'],
            'firebase_service_account' => ['label' => 'Service Account JSON', 'type' => 'secret'],
        ],
    ];

    public const GROUP_LABELS = [
        'website' => 'Website Settings',
        'application' => 'Application Settings',
        'smtp' => 'SMTP Settings',
        'sms' => 'SMS / WhatsApp Settings',
        'firebase' => 'Firebase Settings',
    ];

    private ?Collection $settings = null;

    public function get(string $key, mixed $default = null): mixed
    {
        $setting = $this->all()->get($key);
        if ($setting === null || $setting['value'] === null || $setting['value'] === '') {
            return $default;
        }

        return $this->cast($setting['value'], $setting['type']);
    }

    /** @return array<string, mixed> */
    public function group(string $group): array
    {
        $values = [];
        foreach (self::DEFINITIONS[$group] ?? [] as $key => $definition) {
            $values[$key] = $this->get($key);
        }

        return $values;
    }

    /** @return array<string, mixed> Public settings safe for the website and unauthenticated API. */
    public function publicSettings(): array
    {
        return $this->all()
            ->filter(fn (array $s) => $s['is_public'])
            ->map(fn (array $s) => $this->cast($s['value'], $s['type']))
            ->all();
    }

    public function set(string $key, mixed $value, ?int $userId = null): void
    {
        $definition = $this->definition($key);
        $type = $definition['type'] ?? 'string';
        $isSecret = $type === 'secret';

        if (is_bool($value)) {
            $value = $value ? '1' : '0';
        } elseif (is_array($value)) {
            $value = json_encode($value);
        }

        SystemSetting::updateOrCreate(['key' => $key], [
            'group' => $this->groupOf($key) ?? 'application',
            'value' => $isSecret && $value !== null && $value !== '' ? Crypt::encryptString((string) $value) : $value,
            'type' => $type,
            'is_encrypted' => $isSecret,
            'is_public' => (bool) ($definition['public'] ?? false),
            'updated_by' => $userId,
        ]);

        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->settings = null;
    }

    /** @return array{label: string, type: string, public?: bool}|null */
    public function definition(string $key): ?array
    {
        foreach (self::DEFINITIONS as $definitions) {
            if (isset($definitions[$key])) {
                return $definitions[$key];
            }
        }

        return null;
    }

    private function groupOf(string $key): ?string
    {
        foreach (self::DEFINITIONS as $group => $definitions) {
            if (isset($definitions[$key])) {
                return $group;
            }
        }

        return null;
    }

    private function all(): Collection
    {
        if ($this->settings !== null) {
            return $this->settings;
        }

        try {
            if (! Schema::hasTable('system_settings')) {
                return $this->settings = collect();
            }
        } catch (Throwable) {
            return $this->settings = collect();
        }

        return $this->settings = Cache::rememberForever(self::CACHE_KEY, function () {
            return SystemSetting::all()->mapWithKeys(function (SystemSetting $s) {
                $value = $s->value;
                if ($s->is_encrypted && $value) {
                    try {
                        $value = Crypt::decryptString($value);
                    } catch (Throwable) {
                        $value = null;
                    }
                }

                return [$s->key => ['value' => $value, 'type' => $s->type, 'is_public' => $s->is_public]];
            });
        });
    }

    private function cast(mixed $value, string $type): mixed
    {
        return match ($type) {
            'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'int' => (int) $value,
            'json' => json_decode((string) $value, true),
            default => $value,
        };
    }
}
