<?php

namespace App\Http\Controllers;

use App\Models\SmsProvider;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SmsProviderController extends Controller
{
    private const PROVIDER_TYPES = [
        ['value' => 'telnyx', 'label' => 'Telnyx'],
        ['value' => 'twilio', 'label' => 'Twilio'],
        ['value' => 'signalwire', 'label' => 'SignalWire'],
    ];

    public function index()
    {
        $providers = SmsProvider::orderBy('priority')->get();

        return Inertia::render('sms-providers/index', [
            'providers' => $providers,
        ]);
    }

    public function create()
    {
        $existing = SmsProvider::pluck('name')->all();

        return Inertia::render('sms-providers/create', [
            'providerTypes' => array_values(array_filter(
                self::PROVIDER_TYPES,
                fn (array $type) => ! in_array($type['value'], $existing, true)
            )),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', Rule::in(array_column(self::PROVIDER_TYPES, 'value')), 'unique:sms_providers,name'],
            'display_name' => 'required|string|max:255',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'priority' => 'integer|min:0',
        ]);

        $credentials = $this->validateCredentials($validated['name'], $request);

        if ($validated['is_default'] ?? false) {
            SmsProvider::query()->update(['is_default' => false]);
        }

        SmsProvider::create([
            'name' => $validated['name'],
            'display_name' => $validated['display_name'],
            'is_active' => $validated['is_active'] ?? false,
            'is_default' => $validated['is_default'] ?? false,
            'priority' => $validated['priority'] ?? 0,
            'credentials' => $credentials,
        ]);

        return redirect()->route('sms-providers.index')
            ->with('success', 'Provider created successfully');
    }

    public function edit(SmsProvider $smsProvider)
    {
        return Inertia::render('sms-providers/edit', [
            'provider' => $smsProvider,
        ]);
    }

    public function update(Request $request, SmsProvider $smsProvider)
    {
        $validated = $request->validate([
            'display_name' => 'required|string|max:255',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'priority' => 'integer|min:0',
        ]);

        $credentials = $this->validateCredentials($smsProvider->name, $request);

        if ($validated['is_default'] ?? false) {
            SmsProvider::where('id', '!=', $smsProvider->id)
                ->update(['is_default' => false]);
        }

        $smsProvider->update([
            'display_name' => $validated['display_name'],
            'is_active' => $validated['is_active'] ?? false,
            'is_default' => $validated['is_default'] ?? false,
            'priority' => $validated['priority'] ?? 0,
            'credentials' => $credentials,
        ]);

        return redirect()->route('sms-providers.index')
            ->with('success', 'Provider updated successfully');
    }

    private function validateCredentials(string $providerName, Request $request): array
    {
        $credInput = $request->input('credentials', []);

        switch ($providerName) {
            case 'telnyx':
                $request->validate([
                    'credentials' => 'required|array',
                    'credentials.api_key' => 'required|string',
                    'credentials.messaging_profile_id' => 'nullable|string',
                    'credentials.from_number' => 'nullable|string',
                    'credentials.connection_id' => 'nullable|string',
                    'credentials.public_key' => 'nullable|string',
                    'credentials.beep_webhook_secret' => 'nullable|string',
                    'credentials.voicemail_queue' => 'nullable|string|max:64',
                    'credentials.use_amd' => 'nullable|boolean',
                    'credentials.use_local_beep' => 'nullable|boolean',
                ]);

                return [
                    'api_key' => $credInput['api_key'] ?? '',
                    'messaging_profile_id' => $credInput['messaging_profile_id'] ?? '',
                    'from_number' => $credInput['from_number'] ?? '',
                    'connection_id' => $credInput['connection_id'] ?? '',
                    'public_key' => $credInput['public_key'] ?? '',
                    'beep_webhook_secret' => $credInput['beep_webhook_secret'] ?? '',
                    'voicemail_queue' => $credInput['voicemail_queue'] ?: 'voicemail',
                    'use_amd' => filter_var($credInput['use_amd'] ?? true, FILTER_VALIDATE_BOOLEAN),
                    'use_local_beep' => filter_var($credInput['use_local_beep'] ?? false, FILTER_VALIDATE_BOOLEAN),
                ];

            case 'twilio':
                $request->validate([
                    'credentials' => 'required|array',
                    'credentials.account_sid' => 'required|string',
                    'credentials.auth_token' => 'required|string',
                    'credentials.from_number' => 'nullable|string',
                ]);

                return [
                    'account_sid' => $credInput['account_sid'] ?? '',
                    'auth_token' => $credInput['auth_token'] ?? '',
                    'from_number' => $credInput['from_number'] ?? '',
                ];

            case 'signalwire':
                $request->validate([
                    'credentials' => 'required|array',
                    'credentials.project_id' => 'required|string',
                    'credentials.api_token' => 'required|string',
                    'credentials.space_url' => 'required|string',
                    'credentials.from_number' => 'nullable|string',
                ]);

                return [
                    'project_id' => $credInput['project_id'] ?? '',
                    'api_token' => $credInput['api_token'] ?? '',
                    'space_url' => $credInput['space_url'] ?? '',
                    'from_number' => $credInput['from_number'] ?? '',
                ];

            default:
                abort(422, 'Unsupported provider type');
        }
    }
}
