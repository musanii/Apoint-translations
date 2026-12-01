<?php

use App\Models\Order;
use App\Models\Payment;
use App\Services\PayHeroStkPushService;
use Illuminate\Support\Facades\Http;

function pendingPayHeroStkPayment(): Payment
{
    $order = Order::factory()->create();

    return Payment::factory()->create([
        'order_id' => $order->id,
        'currency_id' => $order->currency_id,
        'provider' => 'payhero',
        'payment_method' => 'mpesa',
        'provider_channel_id' => '12345',
        'amount' => $order->total,
        'status' => Payment::STATUS_PENDING,
        'provider_transaction_reference' => null,
        'provider_checkout_request_id' => null,
        'provider_initiation_started_at' => null,
    ]);
}

test('PayHero STK initiation stores the provider reference and checkout ID', function () {
    config([
        'services.payhero.base_url' => 'https://backend.payhero.co.ke',
        'services.payhero.username' => 'test-user',
        'services.payhero.password' => 'test-password',
        'services.payhero.callback_url' => 'https://example.test/payhero/callback',
    ]);

    Http::fake([
        'backend.payhero.co.ke/api/v2/payments' => Http::response([
            'success' => true,
            'status' => 'QUEUED',
            'reference' => 'PH-REFERENCE-123',
            'CheckoutRequestID' => 'ws_CO_TEST_123',
        ], 201),
    ]);

    $payment = pendingPayHeroStkPayment();

    $updated = app(PayHeroStkPushService::class)->initiate($payment, '254712345678');

    expect($updated->provider_transaction_reference)->toBe('PH-REFERENCE-123')
        ->and($updated->provider_checkout_request_id)->toBe('ws_CO_TEST_123')
        ->and($updated->provider_initiation_started_at)->toBeNull()
        ->and($updated->status)->toBe(Payment::STATUS_PENDING);

    Http::assertSent(fn ($request) => $request->url() === 'https://backend.payhero.co.ke/api/v2/payments'
        && $request['amount'] === (int) $payment->amount
        && $request['phone_number'] === '254712345678'
        && $request['channel_id'] === 12345
        && $request['external_reference'] === $payment->reference);
});

test('PayHero STK initiation rejects invalid phone numbers before contacting provider', function () {
    $payment = pendingPayHeroStkPayment();

    expect(fn () => app(PayHeroStkPushService::class)->initiate($payment, '0712345678'))
        ->toThrow(InvalidArgumentException::class);

    Http::assertNothingSent();
});

test('PayHero STK initiation cannot be submitted twice for the same payment', function () {
    $payment = pendingPayHeroStkPayment();
    $payment->update(['provider_checkout_request_id' => 'ws_CO_ALREADY_SENT']);

    expect(fn () => app(PayHeroStkPushService::class)->initiate($payment, '254712345678'))
        ->toThrow(InvalidArgumentException::class);

    Http::assertNothingSent();
});

test('PayHero STK client rejection releases the initiation claim', function () {
    config([
        'services.payhero.base_url' => 'https://backend.payhero.co.ke',
        'services.payhero.username' => 'test-user',
        'services.payhero.password' => 'test-password',
        'services.payhero.callback_url' => 'https://example.test/payhero/callback',
    ]);

    Http::fake([
        'backend.payhero.co.ke/api/v2/payments' => Http::response([
            'error' => 'Invalid channel',
        ], 422),
    ]);

    $payment = pendingPayHeroStkPayment();

    expect(fn () => app(PayHeroStkPushService::class)->initiate($payment, '254712345678'))
        ->toThrow(\Illuminate\Http\Client\RequestException::class);

    expect($payment->fresh()->provider_initiation_started_at)->toBeNull();
});


test('ambiguous PayHero server failure keeps the initiation claim to prevent duplicate prompts', function () {
    config([
        'services.payhero.base_url' => 'https://backend.payhero.co.ke',
        'services.payhero.username' => 'test-user',
        'services.payhero.password' => 'test-password',
        'services.payhero.callback_url' => 'https://example.test/payhero/callback',
    ]);

    Http::fake([
        'backend.payhero.co.ke/api/v2/payments' => Http::response([
            'error' => 'Temporary provider failure',
        ], 500),
    ]);

    $payment = pendingPayHeroStkPayment();

    expect(fn () => app(PayHeroStkPushService::class)->initiate($payment, '254712345678'))
        ->toThrow(\Illuminate\Http\Client\RequestException::class);

    expect($payment->fresh()->provider_initiation_started_at)->not->toBeNull()
        ->and($payment->fresh()->provider_checkout_request_id)->toBeNull();
});


test('PayHero STK initiation cannot be repeated when a provider transaction reference already exists', function () {
    $payment = pendingPayHeroStkPayment();
    $payment->update(['provider_transaction_reference' => 'PH-ALREADY-CREATED']);

    expect(fn () => app(PayHeroStkPushService::class)->initiate($payment, '254712345678'))
        ->toThrow(InvalidArgumentException::class);

    Http::assertNothingSent();
});
