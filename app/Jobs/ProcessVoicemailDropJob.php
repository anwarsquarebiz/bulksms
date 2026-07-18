<?php

namespace App\Jobs;

use App\Models\VoicemailDrop;
use App\Services\Telnyx\TelnyxSettings;
use App\Services\Voicemail\VoicemailOrchestrator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessVoicemailDropJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 180;

    public function __construct(public int $voicemailDropId)
    {
        $this->onQueue(TelnyxSettings::voicemailQueue());
    }

    public function handle(VoicemailOrchestrator $orchestrator): void
    {
        $drop = VoicemailDrop::with('campaign.provider')->find($this->voicemailDropId);
        if (! $drop || $drop->status !== VoicemailDrop::STATUS_PENDING) {
            return;
        }

        $campaign = $drop->campaign;
        if (! $campaign || in_array($campaign->status, ['completed', 'failed'], true)) {
            return;
        }

        // Ensure only one active dual-call at a time for this campaign
        $active = $campaign->voicemailDrops()
            ->whereIn('status', [
                VoicemailDrop::STATUS_DIALING,
                VoicemailDrop::STATUS_RINGING,
                VoicemailDrop::STATUS_DROPPING,
            ])
            ->where('id', '!=', $drop->id)
            ->exists();

        if ($active) {
            $this->release(5);

            return;
        }

        $config = $orchestrator->configFor($campaign);
        $telnyx = $orchestrator->telnyxFor($campaign);
        $connectionId = $campaign->telnyx_connection_id
            ?? ($campaign->provider?->credentials['connection_id'] ?? null);
        $from = $campaign->caller_id
            ?? $campaign->sender_id
            ?? ($campaign->provider?->credentials['from_number'] ?? null);

        if (! $connectionId || ! $from) {
            $drop->update([
                'status' => VoicemailDrop::STATUS_FAILED,
                'note' => 'missing connection_id or caller_id',
            ]);
            $orchestrator->finishDrop($drop);

            return;
        }

        $drop->update([
            'status' => VoicemailDrop::STATUS_DIALING,
            'note' => 'placing ring call',
        ]);

        try {
            $callA = $telnyx->dial([
                'to' => $drop->phone,
                'from' => $from,
                'connectionId' => $connectionId,
                'clientState' => [
                    'campaign' => $campaign->id,
                    'drop' => $drop->id,
                    'leg' => 'ring',
                ],
                'ringTimeoutSecs' => $config['ring_timeout_secs'],
            ]);

            $ringId = $callA['call_control_id'] ?? null;
            $drop->update([
                'ring_call_control_id' => $ringId,
                'status' => VoicemailDrop::STATUS_RINGING,
                'note' => 'ringing customer',
            ]);

            if ($ringId) {
                HangupRingCallJob::dispatch($drop->id, $ringId)
                    ->delay(now()->addMilliseconds($config['ring_hangup_delay_ms']))
                    ->onQueue(TelnyxSettings::voicemailQueue());
            }
        } catch (\Throwable $e) {
            Log::warning('Ring dial error', [
                'drop_id' => $drop->id,
                'error' => $e->getMessage(),
            ]);
            $drop->update(['note' => 'ring dial error: '.$e->getMessage()]);
        }

        PlaceDropCallJob::dispatch($drop->id)
            ->delay(now()->addMilliseconds($config['drop_call_delay_ms']))
            ->onQueue(TelnyxSettings::voicemailQueue());

        // Safety: force-finish if webhooks never arrive
        FinalizeVoicemailDropJob::dispatch($drop->id)
            ->delay(now()->addSeconds($config['drop_timeout_secs'] + 15))
            ->onQueue(TelnyxSettings::voicemailQueue());
    }
}
