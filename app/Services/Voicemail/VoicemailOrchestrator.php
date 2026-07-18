<?php

namespace App\Services\Voicemail;

use App\Jobs\DropVoicemailAudioJob;
use App\Jobs\ProcessVoicemailDropJob;
use App\Models\Campaign;
use App\Models\SmsProvider;
use App\Models\VoicemailDrop;
use App\Services\Telnyx\TelnyxCallControlService;
use App\Services\Telnyx\TelnyxSettings;
use Illuminate\Support\Facades\Log;

/**
 * Ports Campaign.handleEvent / dropAudio / handleLocalBeep from the Node orchestrator.
 * MVP uses Premium AMD + greeting.ended (local beep detect optional via provider settings).
 */
class VoicemailOrchestrator
{
    public function configFor(Campaign $campaign): array
    {
        $provider = $campaign->provider ?? TelnyxSettings::provider();

        $defaults = [
            'drop_call_delay_ms' => config('voicemail.drop_call_delay_ms'),
            'ring_hangup_delay_ms' => config('voicemail.ring_hangup_delay_ms'),
            'next_number_gap_ms' => config('voicemail.next_number_gap_ms'),
            'post_greeting_delay_ms' => config('voicemail.post_greeting_delay_ms'),
            'local_beep_settle_ms' => config('voicemail.local_beep_settle_ms'),
            'local_beep_fallback_ms' => config('voicemail.local_beep_fallback_ms'),
            'max_beep_wait_ms' => config('voicemail.max_beep_wait_ms'),
            'amd_analysis_ms' => config('voicemail.amd_analysis_ms'),
            'ring_timeout_secs' => config('voicemail.ring_timeout_secs'),
            'drop_timeout_secs' => config('voicemail.drop_timeout_secs'),
            'use_local_beep_detect' => TelnyxSettings::useLocalBeep($provider),
            'use_amd' => TelnyxSettings::useAmd($provider),
            'no_amd_fallback_ms' => config('voicemail.no_amd_fallback_ms'),
            'queue' => TelnyxSettings::voicemailQueue($provider),
        ];

        return array_merge($defaults, $campaign->voicemail_config ?? []);
    }

    public function queueFor(?Campaign $campaign = null): string
    {
        if ($campaign) {
            return $this->configFor($campaign)['queue'] ?? TelnyxSettings::voicemailQueue();
        }

        return TelnyxSettings::voicemailQueue();
    }

    public function telnyxFor(Campaign $campaign): TelnyxCallControlService
    {
        $provider = $campaign->provider
            ?? SmsProvider::where('name', 'telnyx')->where('is_active', true)->first();

        if (! $provider) {
            throw new \RuntimeException('No active Telnyx provider for voicemail campaign');
        }

        return TelnyxCallControlService::fromProvider($provider);
    }

    public function handleEvent(array $evt): void
    {
        $type = $evt['event_type'] ?? null;
        $payload = $evt['payload'] ?? [];
        $ccid = $payload['call_control_id'] ?? null;

        if (! $ccid || ! $type) {
            return;
        }

        $drop = VoicemailDrop::query()
            ->where(function ($q) use ($ccid) {
                $q->where('ring_call_control_id', $ccid)
                    ->orWhere('drop_call_control_id', $ccid);
            })
            ->first();

        if (! $drop) {
            return;
        }

        $leg = $drop->ring_call_control_id === $ccid ? 'ring' : 'drop';
        $campaign = $drop->campaign;
        $telnyx = $this->telnyxFor($campaign);
        $config = $this->configFor($campaign);

        if ($leg === 'ring') {
            $this->handleRingLeg($type, $ccid, $drop, $telnyx);

            return;
        }

        $this->handleDropLeg($type, $payload, $ccid, $drop, $campaign, $telnyx, $config);
    }

    protected function handleRingLeg(string $type, string $ccid, VoicemailDrop $drop, TelnyxCallControlService $telnyx): void
    {
        if ($type === 'call.answered') {
            $telnyx->hangup($ccid);
        }
    }

    protected function handleDropLeg(
        string $type,
        array $payload,
        string $ccid,
        VoicemailDrop $drop,
        Campaign $campaign,
        TelnyxCallControlService $telnyx,
        array $config,
    ): void {
        if ($type === 'call.answered') {
            $drop->update([
                'status' => VoicemailDrop::STATUS_DROPPING,
                'note' => 'answered, listening for beep',
                'drop_answered_at' => now(),
            ]);

            if ($config['use_local_beep_detect'] && config('voicemail.public_url')) {
                $wsUrl = preg_replace('/^https:/i', 'wss:', config('voicemail.public_url'));
                $wsUrl = preg_replace('/^http:/i', 'ws:', $wsUrl).'/media';
                $telnyx->streamStart($ccid, $wsUrl);
            }

            if (! $config['use_amd']) {
                DropVoicemailAudioJob::dispatch($drop->id, $ccid, 'no beep heard (fallback)')
                    ->delay(now()->addMilliseconds($config['no_amd_fallback_ms']))
                    ->onQueue(TelnyxSettings::voicemailQueue());
            }
        }

        if (in_array($type, ['call.machine.premium.detection.ended', 'call.machine.detection.ended'], true)) {
            $result = $payload['result'] ?? 'unknown';
            $answerMs = $drop->drop_answered_at
                ? (int) $drop->drop_answered_at->diffInMilliseconds(now(), true)
                : 0;
            $fast = $answerMs > 0 && $answerMs < 8000;
            $isHuman = in_array($result, ['human', 'human_residence', 'human_business'], true);

            Log::info('Voicemail AMD result', [
                'drop_id' => $drop->id,
                'phone' => $drop->phone,
                'result' => $result,
                'answer_ms' => $answerMs,
            ]);

            if ($isHuman && ! $fast) {
                $drop->update([
                    'status' => VoicemailDrop::STATUS_DONE,
                    'note' => "human answered ({$result}) — no drop",
                ]);
                $telnyx->hangup($ccid);
                $this->finishDrop($drop);

                return;
            }

            $why = $isHuman
                ? "{$result} but fast answer -> treating as voicemail"
                : $result;
            $drop->update(['note' => "voicemail path ({$why}), waiting for beep"]);

            DropVoicemailAudioJob::dispatch($drop->id, $ccid, 'no greeting event (last-resort)')
                ->delay(now()->addMilliseconds($config['max_beep_wait_ms']))
                ->onQueue(TelnyxSettings::voicemailQueue());
        }

        if (in_array($type, ['call.machine.premium.greeting.ended', 'call.machine.greeting.ended'], true)) {
            $r = $payload['result'] ?? 'ended';

            if ($config['use_local_beep_detect']) {
                DropVoicemailAudioJob::dispatch($drop->id, $ccid, 'no local beep (fallback)')
                    ->delay(now()->addMilliseconds($config['local_beep_fallback_ms']))
                    ->onQueue(TelnyxSettings::voicemailQueue());
            } else {
                $reason = $r === 'beep_detected' ? 'beep detected' : "greeting ended ({$r})";
                DropVoicemailAudioJob::dispatch($drop->id, $ccid, $reason)
                    ->delay(now()->addMilliseconds($config['post_greeting_delay_ms']))
                    ->onQueue(TelnyxSettings::voicemailQueue());
            }
        }

        if ($type === 'call.playback.ended') {
            $telnyx->hangup($ccid);
        }

        if ($type === 'call.hangup') {
            if (in_array($drop->status, [VoicemailDrop::STATUS_DROPPING, VoicemailDrop::STATUS_RINGING, VoicemailDrop::STATUS_DIALING], true)) {
                $drop->update([
                    'status' => $drop->audio_played
                        ? VoicemailDrop::STATUS_DROPPED
                        : VoicemailDrop::STATUS_DONE,
                    'note' => $drop->audio_played
                        ? 'voicemail delivered'
                        : 'call ended (no voicemail)',
                ]);
            }
            $this->finishDrop($drop->fresh());
        }
    }

    public function handleLocalBeep(string $callControlId, array $info = []): void
    {
        $drop = VoicemailDrop::where('drop_call_control_id', $callControlId)->first();
        if (! $drop || $drop->audio_played) {
            return;
        }

        $config = $this->configFor($drop->campaign);
        $ratio = isset($info['ratio']) ? number_format((float) $info['ratio'], 2) : '?';

        Log::info('Local beep detected', [
            'drop_id' => $drop->id,
            'phone' => $drop->phone,
            'ratio' => $ratio,
        ]);

        DropVoicemailAudioJob::dispatch($drop->id, $callControlId, 'local beep')
            ->delay(now()->addMilliseconds($config['local_beep_settle_ms']))
            ->onQueue(TelnyxSettings::voicemailQueue());
    }

    public function dropAudio(VoicemailDrop $drop, string $ccid, string $reason): void
    {
        $drop->refresh();

        if ($drop->audio_played || $drop->isTerminal()) {
            return;
        }

        if ($drop->drop_call_control_id !== $ccid) {
            return;
        }

        $campaign = $drop->campaign;
        $telnyx = $this->telnyxFor($campaign);

        $drop->update([
            'audio_played' => true,
            'drop_commanded_at' => now(),
        ]);

        $telnyx->streamStop($ccid);

        try {
            if ($campaign->telnyx_media_name) {
                $telnyx->playMedia($ccid, $campaign->telnyx_media_name);
            } elseif ($campaign->audio_url) {
                $telnyx->playAudio($ccid, $campaign->audio_url);
            } else {
                throw new \RuntimeException('No audio_url or media_name configured');
            }

            $drop->update([
                'status' => VoicemailDrop::STATUS_DROPPED,
                'note' => "voicemail delivered ({$reason})",
            ]);
        } catch (\Throwable $e) {
            $drop->update([
                'audio_played' => false,
                'status' => VoicemailDrop::STATUS_FAILED,
                'note' => 'playback error: '.$e->getMessage(),
            ]);
            $telnyx->hangup($ccid);
            $this->finishDrop($drop);
        }
    }

    public function finishDrop(VoicemailDrop $drop): void
    {
        $drop->refresh();

        if (! $drop->isTerminal()) {
            return;
        }

        $campaign = $drop->campaign;
        $meta = $drop->metadata ?? [];

        if (! empty($meta['finished'])) {
            return;
        }

        $meta['finished'] = true;
        $drop->update(['metadata' => $meta]);

        if ($drop->status === VoicemailDrop::STATUS_DROPPED) {
            $campaign->increment('voicemail_dropped_count');
            $campaign->increment('sent_count');
        } elseif ($drop->status === VoicemailDrop::STATUS_FAILED) {
            $campaign->increment('voicemail_failed_count');
            $campaign->increment('failed_count');
        }

        $this->advanceCampaign($campaign);
    }

    public function advanceCampaign(Campaign $campaign): void
    {
        $campaign->refresh();

        $next = $campaign->voicemailDrops()
            ->where('status', VoicemailDrop::STATUS_PENDING)
            ->orderBy('id')
            ->first();

        if ($next) {
            $config = $this->configFor($campaign);
            ProcessVoicemailDropJob::dispatch($next->id)
                ->delay(now()->addMilliseconds($config['next_number_gap_ms']))
                ->onQueue(TelnyxSettings::voicemailQueue());

            return;
        }

        $inFlight = $campaign->voicemailDrops()
            ->whereNotIn('status', VoicemailDrop::TERMINAL_STATUSES)
            ->exists();

        if ($inFlight) {
            return;
        }

        // For SMS+VM campaigns, also wait for SMS messages to settle
        if ($campaign->channel === 'both') {
            $smsPending = $campaign->messages()
                ->where('status', 'pending')
                ->exists();
            if ($smsPending) {
                return;
            }
        }

        if (in_array($campaign->status, ['completed', 'failed'], true)) {
            return;
        }

        $failedAll = $campaign->voicemailDrops()->count() > 0
            && $campaign->voicemailDrops()
                ->where('status', '!=', VoicemailDrop::STATUS_FAILED)
                ->doesntExist()
            && $campaign->channel === 'voicemail';

        $campaign->update([
            'status' => $failedAll ? 'failed' : 'completed',
            'completed_at' => now(),
        ]);
    }
}
