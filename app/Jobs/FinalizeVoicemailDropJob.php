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

class FinalizeVoicemailDropJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $voicemailDropId)
    {
        $this->onQueue(TelnyxSettings::voicemailQueue());
    }

    public function handle(VoicemailOrchestrator $orchestrator): void
    {
        $drop = VoicemailDrop::find($this->voicemailDropId);
        if (! $drop || $drop->isTerminal()) {
            return;
        }

        $drop->update([
            'status' => VoicemailDrop::STATUS_FAILED,
            'note' => $drop->note ?: 'timed out waiting for call events',
        ]);

        $orchestrator->finishDrop($drop);
    }
}
