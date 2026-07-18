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

class PlaceDropCallJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(public int $voicemailDropId)
    {
        $this->onQueue(TelnyxSettings::voicemailQueue());
    }

    public function handle(VoicemailOrchestrator $orchestrator): void
    {
        $drop = VoicemailDrop::with('campaign.provider')->find($this->voicemailDropId);
        if (! $drop || $drop->isTerminal()) {
            return;
        }

        $campaign = $drop->campaign;
        $config = $orchestrator->configFor($campaign);
        $telnyx = $orchestrator->telnyxFor($campaign);
        $connectionId = $campaign->telnyx_connection_id
            ?? ($campaign->provider?->credentials['connection_id'] ?? null);
        $from = $campaign->caller_id
            ?? $campaign->sender_id
            ?? ($campaign->provider?->credentials['from_number'] ?? null);

        $drop->update([
            'status' => VoicemailDrop::STATUS_DIALING,
            'note' => 'placing drop call',
        ]);

        try {
            $callB = $telnyx->dial([
                'to' => $drop->phone,
                'from' => $from,
                'connectionId' => $connectionId,
                'clientState' => [
                    'campaign' => $campaign->id,
                    'drop' => $drop->id,
                    'leg' => 'drop',
                ],
                'amd' => (bool) $config['use_amd'],
                'amdAnalysisMs' => $config['amd_analysis_ms'],
                'timeoutSecs' => $config['drop_timeout_secs'],
            ]);

            $dropId = $callB['call_control_id'] ?? null;
            $drop->update([
                'drop_call_control_id' => $dropId,
                'status' => VoicemailDrop::STATUS_DROPPING,
                'note' => 'drop call placed, awaiting voicemail',
            ]);
        } catch (\Throwable $e) {
            Log::error('Drop dial error', [
                'drop_id' => $drop->id,
                'error' => $e->getMessage(),
            ]);
            $drop->update([
                'status' => VoicemailDrop::STATUS_FAILED,
                'note' => 'dial error: '.$e->getMessage(),
            ]);
            $orchestrator->finishDrop($drop);
        }
    }
}
