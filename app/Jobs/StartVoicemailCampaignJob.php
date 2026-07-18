<?php

namespace App\Jobs;

use App\Models\Campaign;
use App\Models\SmsProvider;
use App\Models\VoicemailDrop;
use App\Services\Telnyx\TelnyxCallControlService;
use App\Services\Telnyx\TelnyxSettings;
use App\Services\Voicemail\VoicemailOrchestrator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class StartVoicemailCampaignJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 10;

    public function __construct(public int $campaignId)
    {
        $this->onQueue(TelnyxSettings::voicemailQueue());
    }

    public function handle(VoicemailOrchestrator $orchestrator): void
    {
        $campaign = Campaign::with('provider')->find($this->campaignId);
        if (! $campaign || ! in_array($campaign->channel, ['voicemail', 'both'], true)) {
            return;
        }

        // For "both": wait until SMS jobs have left pending before starting dual-calls.
        if ($campaign->channel === 'both') {
            $smsPending = $campaign->messages()->where('status', 'pending')->exists();
            if ($smsPending) {
                $this->release(30);

                return;
            }
        }

        if (! $campaign->audio_url) {
            Log::error('StartVoicemailCampaignJob: missing audio_url', ['campaign_id' => $campaign->id]);
            $campaign->update(['status' => 'failed', 'completed_at' => now()]);

            return;
        }

        $provider = $campaign->provider
            ?? SmsProvider::where('name', 'telnyx')->where('is_active', true)->first();

        if (! $provider) {
            Log::error('StartVoicemailCampaignJob: no Telnyx provider', ['campaign_id' => $campaign->id]);
            $campaign->update(['status' => 'failed', 'completed_at' => now()]);

            return;
        }

        $telnyx = TelnyxCallControlService::fromProvider($provider);
        $mediaName = 'vmdrop_'.$campaign->id.'_'.time();

        try {
            $telnyx->uploadMedia($campaign->audio_url, $mediaName);
            $campaign->update(['telnyx_media_name' => $mediaName]);
        } catch (\Throwable $e) {
            Log::warning('Telnyx media upload failed; falling back to audio_url', [
                'campaign_id' => $campaign->id,
                'error' => $e->getMessage(),
            ]);
        }

        if ($campaign->status !== 'sending') {
            $campaign->update([
                'status' => 'sending',
                'started_at' => $campaign->started_at ?? now(),
            ]);
        }

        $first = $campaign->voicemailDrops()
            ->where('status', VoicemailDrop::STATUS_PENDING)
            ->orderBy('id')
            ->first();

        if (! $first) {
            $orchestrator->advanceCampaign($campaign);

            return;
        }

        ProcessVoicemailDropJob::dispatch($first->id)
            ->onQueue(TelnyxSettings::voicemailQueue());
    }
}
