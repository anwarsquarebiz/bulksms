<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Jobs\SendSmsJob;
use App\Models\SmsMessage;
use App\Models\SmsProvider;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ShopifyWebhookController extends Controller
{
    public function orderCreated(Request $request): JsonResponse
    {
        if (! $this->verifyShopifyHmac($request)) {
            Log::warning('Shopify webhook HMAC verification failed');

            return response()->json(['error' => 'Invalid signature'], 401);
        }

        $order = $request->all();
        $orderId = $order['id'] ?? null;
        $orderNumber = $order['order_number'] ?? $order['name'] ?? null;
        $amount = $order['total_price'] ?? $order['current_total_price'] ?? null;
        $firstName = $this->resolveFirstName($order);
        $phone = $this->resolvePhone($order);

        if (! $phone) {
            Log::warning('Shopify order-created: no phone number found', [
                'order_id' => $orderId,
                'order_number' => $orderNumber,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'No phone number found on order',
            ], 422);
        }

        $provider = SmsProvider::where('is_active', true)
            ->where('is_default', true)
            ->first()
            ?? SmsProvider::where('is_active', true)->first();

        if (! $provider) {
            Log::error('Shopify order-created: no active SMS provider');

            return response()->json([
                'success' => false,
                'message' => 'No active SMS provider configured',
            ], 503);
        }

        $messageBody = $this->buildMessage(
            firstName: $firstName ?: 'Customer',
            orderNumber: (string) ($orderNumber ?? $orderId ?? ''),
            amount: (string) ($amount ?? '0.00'),
        );

        $normalizedPhone = $this->normalizePhone($phone);
        $digitCount = strlen(preg_replace('/\D+/', '', $normalizedPhone) ?? '');

        if ($digitCount < 10) {
            Log::warning('Shopify order-created: invalid phone number', [
                'order_id' => $orderId,
                'raw_phone' => $phone,
                'normalized_phone' => $normalizedPhone,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Invalid phone number on order',
            ], 422);
        }

        $message = SmsMessage::create([
            'user_id' => $this->resolveUserId(),
            'provider_id' => $provider->id,
            'direction' => 'outbound',
            'to' => $normalizedPhone,
            'from' => null,
            'message' => $messageBody,
            'is_unicode' => false,
            'status' => 'pending',
            'metadata' => [
                'source' => 'shopify',
                'event' => 'order-created',
                'shopify_order_id' => $orderId,
                'shopify_order_number' => $orderNumber,
                'shopify_order_name' => $order['name'] ?? null,
                'raw_phone' => $phone,
            ],
        ]);

        SendSmsJob::dispatch($message, $provider->id);

        Log::info('Shopify order-created SMS queued', [
            'sms_message_id' => $message->id,
            'order_id' => $orderId,
            'to' => $normalizedPhone,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'SMS queued',
            'sms_message_id' => $message->id,
        ]);
    }

    protected function buildMessage(string $firstName, string $orderNumber, string $amount): string
    {
        $orderNumber = ltrim($orderNumber, '#');
        $template = config('services.shopify.order_created_sms_template');
        $paymentLink = config('services.shopify.payment_link');

        return str_replace(
            ['[FIRST_NAME]', '[ORDER_NUMBER]', '[AMOUNT]', '[PAYMENT_LINK]'],
            [$firstName, $orderNumber, $amount, $paymentLink],
            $template
        );
    }

    protected function resolveFirstName(array $order): ?string
    {
        return $order['customer']['first_name']
            ?? $order['shipping_address']['first_name']
            ?? $order['billing_address']['first_name']
            ?? null;
    }

    protected function resolvePhone(array $order): ?string
    {
        $candidates = [
            $order['phone'] ?? null,
            $order['shipping_address']['phone'] ?? null,
            $order['billing_address']['phone'] ?? null,
            $order['customer']['phone'] ?? null,
            $order['customer']['default_address']['phone'] ?? null,
        ];

        foreach ($candidates as $phone) {
            if (is_string($phone) && trim($phone) !== '') {
                return trim($phone);
            }
        }

        return null;
    }

    protected function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return $phone;
        }

        // US/CA 10-digit local numbers
        if (strlen($digits) === 10) {
            return '+1'.$digits;
        }

        // Already includes country code
        if (strlen($digits) >= 11) {
            return '+'.$digits;
        }

        return '+'.$digits;
    }

    protected function resolveUserId(): ?int
    {
        $configured = config('services.shopify.sms_user_id');

        if ($configured) {
            return (int) $configured;
        }

        return User::query()->value('id');
    }

    protected function verifyShopifyHmac(Request $request): bool
    {
        $secret = config('services.shopify.webhook_secret');

        // Allow unverified requests when no secret is configured (local/dev).
        if (! $secret) {
            return true;
        }

        $hmacHeader = $request->header('X-Shopify-Hmac-Sha256');

        if (! $hmacHeader) {
            return false;
        }

        $calculated = base64_encode(hash_hmac('sha256', $request->getContent(), $secret, true));

        return hash_equals($calculated, $hmacHeader);
    }
}
