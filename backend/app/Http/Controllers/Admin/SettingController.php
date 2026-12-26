<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        private readonly SettingService $settings,
        private readonly AuditLogger $audit,
    ) {
    }

    public function edit(string $group = 'website'): View
    {
        abort_unless(isset(SettingService::DEFINITIONS[$group]), 404);

        return view('admin.settings.edit', [
            'group' => $group,
            'groups' => SettingService::GROUP_LABELS,
            'definitions' => SettingService::DEFINITIONS[$group],
            'values' => $this->settings->group($group),
        ]);
    }

    public function update(Request $request, string $group): RedirectResponse
    {
        abort_unless(isset(SettingService::DEFINITIONS[$group]), 404);
        $definitions = SettingService::DEFINITIONS[$group];

        $rules = [];
        foreach ($definitions as $key => $definition) {
            $rules[$key] = match ($definition['type']) {
                'bool' => ['nullable', 'boolean'],
                'int' => ['nullable', 'integer', 'min:0'],
                'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('realestate.uploads.image_max_kb')],
                'text', 'secret' => ['nullable', 'string', 'max:20000'],
                default => ['nullable', 'string', 'max:500'],
            };
        }
        $rules['business_timezone'] = ['sometimes', 'nullable', 'timezone'];
        $rules['registration_otp_channel'] = ['sometimes', 'nullable', 'in:SMS,EMAIL'];
        $rules['contact_email'] = ['sometimes', 'nullable', 'email'];
        $rules['mail_from_address'] = ['sometimes', 'nullable', 'email'];
        $rules['followup_day_reminder_time'] = ['sometimes', 'nullable', 'date_format:H:i'];
        $rules['map_embed_url'] = ['sometimes', 'nullable', 'url:https'];
        $rules['firebase_service_account'] = ['sometimes', 'nullable', 'json'];

        $request->validate($rules);

        $changed = [];
        foreach ($definitions as $key => $definition) {
            $value = match ($definition['type']) {
                'bool' => $request->boolean($key),
                'image' => $request->hasFile($key) ? $request->file($key)->store('settings', 'public') : null,
                default => $request->input($key),
            };

            // Blank secrets and missing images keep the stored value.
            if (in_array($definition['type'], ['secret', 'image'], true) && ($value === null || $value === '')) {
                continue;
            }

            $this->settings->set($key, $value, $request->user()->id);
            $changed[] = $key;
        }

        $this->audit->log('settings.updated', null, SettingService::GROUP_LABELS[$group].' updated', new: ['keys' => $changed]);

        return back()->with('success', SettingService::GROUP_LABELS[$group].' saved.');
    }
}
