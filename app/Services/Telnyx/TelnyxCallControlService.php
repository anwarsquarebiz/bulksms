<?php

namespace App\Services\Telnyx;

use App\Models\SmsProvider;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelnyxCallControlService
{
    protected string $apiKey;

    protected ?string $defaultConnectionId;

    public function __construct(?SmsProvider $provider = null)
    {
        if ($provider) {
            $credentials = $provider->credentials ?? [];
            $this->apiKey = $credentials['api_key'] ?? '';
            $this->defaultConnectionId = $credentials['connection_id'] ?? null;
        } else {
            $this->apiKey = '';
            $this->defaultConnectionId = null;
        }
    }

    public static function fromProvider(SmsProvider $provider): self
    {
        return new self($provider);
    }

    public function withApiKey(string $apiKey): self
    {
        $this->apiKey = $apiKey;

        return $this;
    }

    protected function client(): PendingRequest
    {
        if (! $this->apiKey) {
            throw new \RuntimeException('Telnyx API key not configured');
        }

        $http = Http::withHeaders([
            'Authorization' => "Bearer {$this->apiKey}",
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ])->timeout(20)->baseUrl('https://api.telnyx.com/v2');

        if (app()->environment('local')) {
            $http = $http->withoutVerifying();
        }

        return $http;
    }

    /**
     * @param  array{
     *     to: string,
     *     from: string,
     *     connectionId: string,
     *     clientState?: array|string,
     *     amd?: bool,
     *     amdAnalysisMs?: int,
     *     timeoutSecs?: int,
     *     ringTimeoutSecs?: int,
     *     webhookUrl?: string
     * }  $opts
     */
    public function dial(array $opts): array
    {
        $webhookUrl = $opts['webhookUrl']
            ?? (config('voicemail.public_url').'/webhooks/telnyx');

        $body = [
            'connection_id' => $opts['connectionId'] ?? $this->defaultConnectionId,
            'to' => $opts['to'],
            'from' => $opts['from'],
            'webhook_url' => $webhookUrl,
            'webhook_url_method' => 'POST',
            'timeout_secs' => $opts['ringTimeoutSecs'] ?? $opts['timeoutSecs'] ?? 30,
        ];

        if (! empty($opts['clientState'])) {
            $state = is_string($opts['clientState'])
                ? $opts['clientState']
                : base64_encode(json_encode($opts['clientState']));
            $body['client_state'] = $state;
        }

        if (! empty($opts['amd'])) {
            $body['answering_machine_detection'] = 'premium';
            $body['answering_machine_detection_config'] = [
                'total_analysis_time_millis' => $opts['amdAnalysisMs']
                    ?? config('voicemail.amd_analysis_ms', 30000),
            ];
        }

        $response = $this->client()->post('/calls', $body);

        if (! $response->successful()) {
            $detail = $response->json('errors.0.detail') ?? $response->body();
            throw new \RuntimeException('Telnyx dial failed: '.$detail);
        }

        return $response->json('data') ?? [];
    }

    public function hangup(string $callControlId): void
    {
        try {
            $this->action($callControlId, 'hangup');
        } catch (\Throwable $e) {
            Log::debug('Telnyx hangup ignored', [
                'call_control_id' => $callControlId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function playAudio(string $callControlId, string $audioUrl): array
    {
        return $this->action($callControlId, 'playback_start', [
            'audio_url' => $audioUrl,
            'overlay' => false,
        ]);
    }

    public function playMedia(string $callControlId, string $mediaName): array
    {
        return $this->action($callControlId, 'playback_start', [
            'media_name' => $mediaName,
            'overlay' => false,
        ]);
    }

    public function uploadMedia(string $mediaUrl, string $mediaName, ?int $ttlSecs = null): array
    {
        $response = $this->client()->post('/media', [
            'media_url' => $mediaUrl,
            'media_name' => $mediaName,
            'ttl_secs' => $ttlSecs ?? config('voicemail.media_ttl_secs', 604800),
        ]);

        if (! $response->successful()) {
            $detail = $response->json('errors.0.detail') ?? $response->body();
            throw new \RuntimeException('Telnyx media upload failed: '.$detail);
        }

        return $response->json('data') ?? ['media_name' => $mediaName];
    }

    public function streamStart(string $callControlId, string $wsUrl, string $track = 'inbound_track'): void
    {
        try {
            $this->action($callControlId, 'streaming_start', [
                'stream_url' => $wsUrl,
                'stream_track' => $track,
                'codec' => 'PCMU',
            ]);
        } catch (\Throwable $e) {
            Log::debug('Telnyx streamStart ignored', ['error' => $e->getMessage()]);
        }
    }

    public function streamStop(string $callControlId): void
    {
        try {
            $this->action($callControlId, 'streaming_stop');
        } catch (\Throwable $e) {
            // ignore
        }
    }

    public function listCallControlApps(): array
    {
        try {
            $response = $this->client()->get('/call_control_applications', [
                'page[size]' => 100,
            ]);

            return collect($response->json('data') ?? [])->map(fn ($a) => [
                'id' => $a['id'] ?? null,
                'name' => $a['application_name'] ?? null,
                'connection_id' => $a['id'] ?? null,
            ])->all();
        } catch (\Throwable) {
            return [];
        }
    }

    protected function action(string $callControlId, string $name, array $payload = []): array
    {
        $response = $this->client()->post("/calls/{$callControlId}/actions/{$name}", $payload);

        if (! $response->successful()) {
            $detail = $response->json('errors.0.detail') ?? $response->body();
            throw new \RuntimeException("Telnyx {$name} failed: ".$detail);
        }

        return $response->json('data') ?? [];
    }
}
