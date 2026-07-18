<?php

namespace App\Http\Controllers;

use App\Jobs\SendSmsJob;
use App\Jobs\StartVoicemailCampaignJob;
use App\Models\Campaign;
use App\Models\ContactGroup;
use App\Models\SmsMessage;
use App\Models\SmsProvider;
use App\Models\SmsTemplate;
use App\Models\VoicemailDrop;
use App\Services\Telnyx\TelnyxSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CampaignController extends Controller
{
    public function index()
    {
        $campaigns = Campaign::with(['provider', 'groups'])
            ->where('user_id', auth()->id())
            ->latest()
            ->paginate(20);

        return Inertia::render('campaigns/index', [
            'campaigns' => $campaigns,
        ]);
    }

    public function create()
    {
        $providers = SmsProvider::where('is_active', true)->get();
        $groups = ContactGroup::withCount('contacts')->get();
        $templates = SmsTemplate::where('user_id', auth()->id())->get();

        $telnyx = $providers->firstWhere('name', 'telnyx');
        $defaultConnectionId = $telnyx?->credentials['connection_id']
            ?? TelnyxSettings::connectionId();

        return Inertia::render('campaigns/create', [
            'providers' => $providers,
            'groups' => $groups,
            'templates' => $templates,
            'defaultTelnyxConnectionId' => $defaultConnectionId,
            'publicUrl' => config('voicemail.public_url'),
        ]);
    }

    public function store(Request $request)
    {
        $channel = $request->input('channel', 'sms');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'channel' => 'required|in:sms,voicemail,both',
            'message' => [
                Rule::requiredIf(in_array($channel, ['sms', 'both'], true)),
                'nullable',
                'string',
                'max:1600',
            ],
            'audio' => [
                Rule::requiredIf(in_array($channel, ['voicemail', 'both'], true)),
                'nullable',
                'file',
                'mimes:mp3,wav,ogg,mpeg',
                'max:25600',
            ],
            'telnyx_connection_id' => [
                Rule::requiredIf(in_array($channel, ['voicemail', 'both'], true)),
                'nullable',
                'string',
                'max:255',
            ],
            'caller_id' => [
                Rule::requiredIf(in_array($channel, ['voicemail', 'both'], true)),
                'nullable',
                'string',
                'max:20',
            ],
            'sender_id' => 'nullable|string|max:20',
            'is_unicode' => 'boolean',
            'template_id' => 'nullable|exists:sms_templates,id',
            'routing_strategy' => [
                Rule::requiredIf(in_array($channel, ['sms', 'both'], true)),
                'nullable',
                'in:single,distribute,failover',
            ],
            'provider_id' => [
                Rule::requiredIf(
                    in_array($channel, ['sms', 'both'], true)
                    && $request->input('routing_strategy') === 'single'
                ),
                'nullable',
                'exists:sms_providers,id',
            ],
            'provider_distribution' => 'nullable|array',
            'provider_failover_order' => 'nullable|array',
            'group_ids' => 'required|array|min:1',
            'group_ids.*' => 'exists:contact_groups,id',
            'scheduled_at' => 'nullable|date|after:now',
        ]);

        if (in_array($channel, ['voicemail', 'both'], true)) {
            $providerId = $validated['provider_id'] ?? null;
            $provider = $providerId
                ? SmsProvider::find($providerId)
                : SmsProvider::where('name', 'telnyx')->where('is_active', true)->first();

            if (! $provider || $provider->name !== 'telnyx') {
                return back()->withErrors([
                    'provider_id' => 'Voicemail campaigns require an active Telnyx provider.',
                ]);
            }

            $validated['provider_id'] = $provider->id;
            $validated['routing_strategy'] = $validated['routing_strategy'] ?? 'single';
        }

        DB::beginTransaction();
        try {
            $audioPath = null;
            $audioUrl = null;

            if ($request->hasFile('audio')) {
                $audioPath = $request->file('audio')->store('voicemail', 'public');
                $audioUrl = rtrim(config('voicemail.public_url'), '/').'/storage/'.$audioPath;
            }

            $campaign = Campaign::create([
                'user_id' => auth()->id(),
                'template_id' => $validated['template_id'] ?? null,
                'name' => $validated['name'],
                'channel' => $channel,
                'message' => $validated['message'] ?? '',
                'audio_path' => $audioPath,
                'audio_url' => $audioUrl,
                'telnyx_connection_id' => $validated['telnyx_connection_id'] ?? null,
                'caller_id' => $validated['caller_id'] ?? null,
                'sender_id' => $validated['sender_id'] ?? $validated['caller_id'] ?? null,
                'is_unicode' => $validated['is_unicode'] ?? false,
                'routing_strategy' => $validated['routing_strategy'] ?? 'single',
                'provider_id' => $validated['provider_id'] ?? null,
                'provider_distribution' => $validated['provider_distribution'] ?? null,
                'provider_failover_order' => $validated['provider_failover_order'] ?? null,
                'status' => ! empty($validated['scheduled_at']) ? 'scheduled' : 'draft',
                'scheduled_at' => $validated['scheduled_at'] ?? null,
            ]);

            $campaign->groups()->attach($validated['group_ids']);

            $groups = ContactGroup::whereIn('id', $validated['group_ids'])
                ->with('contacts')
                ->get();

            $recipients = [];
            foreach ($groups as $group) {
                foreach ($group->contacts as $contact) {
                    if ($contact->status === 'active') {
                        $recipients[] = [
                            'phone' => $contact->phone_number,
                            'name' => $contact->name,
                            'contact_id' => $contact->id,
                        ];
                    }
                }
            }

            $recipients = collect($recipients)->unique('phone')->values()->all();
            $campaign->update(['total_recipients' => count($recipients)]);

            $scheduledAt = $validated['scheduled_at'] ?? null;
            $includesSms = in_array($channel, ['sms', 'both'], true);
            $includesVm = in_array($channel, ['voicemail', 'both'], true);

            if ($includesSms) {
                foreach ($recipients as $recipient) {
                    $message = SmsMessage::create([
                        'user_id' => auth()->id(),
                        'campaign_id' => $campaign->id,
                        'contact_id' => $recipient['contact_id'],
                        'to' => $recipient['phone'],
                        'from' => $validated['sender_id'] ?? null,
                        'message' => $validated['message'] ?? '',
                        'is_unicode' => $validated['is_unicode'] ?? false,
                        'status' => 'pending',
                    ]);

                    if (! $scheduledAt) {
                        SendSmsJob::dispatch($message);
                    } else {
                        SendSmsJob::dispatch($message)->delay($scheduledAt);
                    }
                }
            }

            if ($includesVm) {
                foreach ($recipients as $recipient) {
                    VoicemailDrop::create([
                        'campaign_id' => $campaign->id,
                        'contact_id' => $recipient['contact_id'],
                        'phone' => $recipient['phone'],
                        'status' => VoicemailDrop::STATUS_PENDING,
                    ]);
                }

                $vmJob = StartVoicemailCampaignJob::dispatch($campaign->id)
                    ->onQueue(TelnyxSettings::voicemailQueue());

                if ($scheduledAt) {
                    $vmJob->delay($scheduledAt);
                }
            }

            DB::commit();

            if ($scheduledAt) {
                $campaign->update(['status' => 'scheduled']);

                return redirect()->route('campaigns.index')
                    ->with('success', 'Campaign scheduled successfully');
            }

            $campaign->update(['status' => 'sending', 'started_at' => now()]);

            return redirect()->route('campaigns.show', $campaign)
                ->with('success', 'Campaign started successfully');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'Failed to create campaign: '.$e->getMessage()]);
        }
    }

    public function show(Campaign $campaign)
    {
        abort_unless($campaign->user_id === auth()->id(), 403);

        $campaign->load([
            'provider',
            'groups',
            'messages.provider',
            'template',
            'voicemailDrops' => fn ($q) => $q->orderBy('id'),
        ]);

        return Inertia::render('campaigns/show', [
            'campaign' => $campaign,
        ]);
    }
}
