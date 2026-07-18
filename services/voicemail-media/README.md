<?php

/**
 * Optional Node sidecar for local Goertzel beep detection.
 *
 * MVP ships AMD-only drops in Laravel (no WebSocket required).
 * To enable acoustic beep detection later:
 *
 * 1. Reuse the Ringless VM Drop server/beep-detector.js + /media WebSocket
 *    (or port them here).
 * 2. Enable "Use local beep detection" on the Telnyx provider in the DB.
 * 3. Point Telnyx media streams at wss://{APP_URL}/media
 * 4. On beep, POST to Laravel:
 *      POST {APP_URL}/webhooks/telnyx/beep
 *      Headers: X-Voicemail-Secret: {provider credentials.beep_webhook_secret}
 *      Body: { "call_control_id": "...", "ratio": 0.42, "sustained_ms": 200 }
 *
 * Laravel VoicemailOrchestrator::handleLocalBeep will play media idempotently.
 */

echo "See README in this folder — sidecar not required for AMD-only MVP.\n";
