<?php

use App\Jobs\SendSmsJob;
use App\Models\SmsProvider;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Queue::fake();

    User::factory()->create([
        'email' => 'admin@example.com',
    ]);

    SmsProvider::create([
        'name' => 'telnyx',
        'display_name' => 'Telnyx',
        'is_active' => true,
        'is_default' => true,
        'credentials' => ['api_key' => 'test'],
        'priority' => 1,
    ]);
});

test('shopify order-created webhook queues an sms', function () {
    $payload = [
        'id' => 820982911946154508,
        'order_number' => 1234,
        'name' => '#9999',
        'total_price' => '496.98',
        'phone' => null,
        'customer' => [
            'first_name' => 'John',
            'last_name' => 'Smith',
            'phone' => null,
            'default_address' => [
                'phone' => '123-123-1234',
            ],
        ],
        'shipping_address' => [
            'first_name' => 'Steve',
            'phone' => '555-555-1212',
        ],
        'billing_address' => [
            'first_name' => 'Steve',
            'phone' => '555-555-1212',
        ],
    ];

    $response = $this->postJson('/api/shopify/order-created', $payload);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'SMS queued',
        ]);

    $this->assertDatabaseHas('sms_messages', [
        'to' => '+15555551212',
        'status' => 'pending',
    ]);

    $message = \App\Models\SmsMessage::first();
    expect($message->message)
        ->toContain('Hi John,')
        ->toContain('Order #1234')
        ->toContain('$496.98')
        ->toContain('https://buy.stripe.com/eVq6oI7x6gpOg9bafm4ZG00');

    Queue::assertPushed(SendSmsJob::class);
});

test('shopify order-created webhook returns 422 when phone is missing', function () {
    $response = $this->postJson('/api/shopify/order-created', [
        'id' => 1,
        'order_number' => 100,
        'total_price' => '10.00',
        'customer' => ['first_name' => 'John'],
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'success' => false,
            'message' => 'No phone number found on order',
        ]);

    Queue::assertNothingPushed();
});

test('shopify order-created webhook rejects invalid hmac when secret is set', function () {
    config(['services.shopify.webhook_secret' => 'test-secret']);

    $response = $this->postJson('/api/shopify/order-created', [
        'id' => 1,
        'order_number' => 100,
        'total_price' => '10.00',
        'phone' => '+15551234567',
        'customer' => ['first_name' => 'John'],
    ], [
        'X-Shopify-Hmac-Sha256' => 'invalid',
    ]);

    $response->assertUnauthorized();
    Queue::assertNothingPushed();
});
