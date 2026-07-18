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

class DropVoicemailAudioJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $voicemailDropId,
        public string $callControlId,
        public string $reason,
    ) {
        $this->onQueue(TelnyxSettings::voicemailQueue());
    }

    public function handle(VoicemailOrchestrator $orchestrator): void
    {
        $drop = VoicemailDrop::with('campaign.provider')->find($this->voicemailDropId);
        if (! $drop) {
            return;
        }

        $orchestrator->dropAudio($drop, $this->callControlId, $this->reason);
    }
}
