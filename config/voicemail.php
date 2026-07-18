<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Ringless voicemail timing defaults (ms unless noted)
    |--------------------------------------------------------------------------
    |
    | Mirrors the Ringless VM Drop orchestrator DEFAULTS.
    | Campaigns may override via campaigns.voicemail_config JSON.
    | Telnyx connection / AMD / queue settings live on SmsProvider credentials.
    |
    */

    'drop_call_delay_ms' => 2500,
    'ring_hangup_delay_ms' => 6000,
    'next_number_gap_ms' => 5000,
    'post_greeting_delay_ms' => 1000,
    'local_beep_settle_ms' => 500,
    'local_beep_fallback_ms' => 1200,
    'max_beep_wait_ms' => 35000,
    'amd_analysis_ms' => 30000,
    'ring_timeout_secs' => 20,
    'drop_timeout_secs' => 120,
    'no_amd_fallback_ms' => 18000,

    /*
    |--------------------------------------------------------------------------
    | Public URL for Telnyx webhooks + audio fetch
    |--------------------------------------------------------------------------
    |
    | Always APP_URL from .env (set APP_URL to your ngrok/public host in local).
    |
    */

    'public_url' => rtrim(env('APP_URL', 'http://localhost'), '/'),

    'media_ttl_secs' => 604800,

];
