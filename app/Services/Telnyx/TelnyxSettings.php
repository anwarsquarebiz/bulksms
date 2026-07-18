<?php

namespace App\Services\Telnyx;

use App\Models\SmsProvider;

/**
 * Resolves Telnyx / voicemail settings from the active Telnyx provider credentials (DB).
 */
class TelnyxSettings
{
    public static function provider(): ?SmsProvider
    {
        return SmsProvider::query()
            ->where('name', 'telnyx')
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('priority')
            ->first()
            ?? SmsProvider::query()->where('name', 'telnyx')->first();
    }

    public static function credentials(?SmsProvider $provider = null): array
    {
        $provider ??= self::provider();

        return is_array($provider?->credentials) ? $provider->credentials : [];
    }

    public static function connectionId(?SmsProvider $provider = null): ?string
    {
        $id = self::credentials($provider)['connection_id'] ?? null;

        return $id !== null && $id !== '' ? (string) $id : null;
    }

    public static function publicKey(?SmsProvider $provider = null): ?string
    {
        $key = self::credentials($provider)['public_key'] ?? null;

        return $key !== null && $key !== '' ? (string) $key : null;
    }

    public static function beepWebhookSecret(?SmsProvider $provider = null): ?string
    {
        $secret = self::credentials($provider)['beep_webhook_secret'] ?? null;

        return $secret !== null && $secret !== '' ? (string) $secret : null;
    }

    public static function voicemailQueue(?SmsProvider $provider = null): string
    {
        $queue = self::credentials($provider)['voicemail_queue'] ?? null;

        return ($queue !== null && $queue !== '') ? (string) $queue : 'voicemail';
    }

    public static function useAmd(?SmsProvider $provider = null): bool
    {
        $value = self::credentials($provider)['use_amd'] ?? true;

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    public static function useLocalBeep(?SmsProvider $provider = null): bool
    {
        $value = self::credentials($provider)['use_local_beep'] ?? false;

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
