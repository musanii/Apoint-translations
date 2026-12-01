<?php

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;

function payHeroPendingPayment(): Payment
{
    $order = Order::factory()->create();

    return Payment::factory()->create([
        'order_id' => $order->id,
        'currency_id' => $order->currency_id,
        'provider' => 'payhero',
        'payment_method' => 'mpesa',
        'provider_channel_id' => '12345',
        'provider_transaction_reference' => 'PH-TEST-REFERENCE',
        'provider_checkout_request_id' => 'ws_CO_TEST_'.fake()->unique()->numerify('######'),
        'amount' => $order->total,
        'status' => Payment::STATUS_PENDING,
    ]);
}

function payHeroCallback(Payment $payment, int $resultCode, string $status, array $extra = []): array
{
    return [
        'status' => true,
        'response' => array_merge([
            'CheckoutRequestID' => $payment->provider_checkout_request_id,
            'ExternalReference' => $payment->reference,
            'ResultCode' => $resultCode,
            'Status' => $status,
            'Amount' => (float) $payment->amount,
        ], $extra),
    ];
}

function fakePayHeroStatus(Payment $payment, string $status, string $receipt): void
{
    Http::fake([
        'backend.payhero.co.ke/api/v2/transaction-status*' => Http::response([
            'success' => true,
            'status' => $status,
            'reference' => $payment->provider_transaction_reference,
            'CheckoutRequestID' => $payment->provider_checkout_request_id,
            'provider_reference' => $receipt,
        ], 200),
    ]);
}

test('successful PayHero callback verifies provider status before marking order paid', function () {
    $payment = payHeroPendingPayment();
    fakePayHeroStatus($payment, 'SUCCESS', 'QWE123456');

    $this->postJson(route('payhero.callback'), payHeroCallback(
        $payment,
        0,
        'Success',
        ['MpesaReceiptNumber' => 'QWE123456'],
    ))->assertOk()->assertJson(['status' => true]);

    $payment->refresh();
    $order = $payment->order->fresh();

    expect($payment->status)->toBe(Payment::STATUS_SUCCESSFUL)
        ->and($payment->provider_reference)->toBe('QWE123456')
        ->and($order->payment_status)->toBe(Order::PAYMENT_STATUS_PAID)
        ->and($order->status)->toBe(Order::STATUS_CONFIRMED);

    Http::assertSent(fn ($request) => str_contains($request->url(), '/api/v2/transaction-status')
        && $request['reference'] === $payment->provider_transaction_reference);
});

test('repeated successful callbacks are idempotent and do not duplicate payments', function () {
    $payment = payHeroPendingPayment();
    fakePayHeroStatus($payment, 'SUCCESS', 'QWE654321');
    $payload = payHeroCallback($payment, 0, 'Success', [
        'MpesaReceiptNumber' => 'QWE654321',
    ]);

    $this->postJson(route('payhero.callback'), $payload)->assertOk();
    $this->postJson(route('payhero.callback'), $payload)->assertOk();

    expect(Payment::query()->where('order_id', $payment->order_id)->count())->toBe(1)
        ->and($payment->fresh()->provider_reference)->toBe('QWE654321');
});

test('failed callback is verified with PayHero before marking payment failed', function () {
    $payment = payHeroPendingPayment();
    fakePayHeroStatus($payment, 'FAILED', '');

    $this->postJson(route('payhero.callback'), payHeroCallback(
        $payment,
        1032,
        'Failed',
        ['ResultDesc' => 'The request was cancelled by the user.'],
    ))->assertOk()->assertJson(['status' => true]);

    expect($payment->fresh()->status)->toBe(Payment::STATUS_FAILED)
        ->and($payment->order->fresh()->payment_status)->toBe(Order::PAYMENT_STATUS_FAILED)
        ->and($payment->order->fresh()->status)->toBe(Order::STATUS_PENDING_PAYMENT);
});

test('callback cannot mark an order paid when PayHero reports a queued transaction', function () {
    $payment = payHeroPendingPayment();
    fakePayHeroStatus($payment, 'QUEUED', '');

    $this->postJson(route('payhero.callback'), payHeroCallback(
        $payment,
        0,
        'Success',
        ['MpesaReceiptNumber' => 'QWE999999'],
    ))->assertStatus(500);

    expect($payment->fresh()->status)->toBe(Payment::STATUS_PENDING)
        ->and($payment->order->fresh()->payment_status)->not->toBe(Order::PAYMENT_STATUS_PAID);
});

test('callback cannot mark an order paid when verified receipt differs', function () {
    $payment = payHeroPendingPayment();
    fakePayHeroStatus($payment, 'SUCCESS', 'DIFFERENT-RECEIPT');

    $this->postJson(route('payhero.callback'), payHeroCallback(
        $payment,
        0,
        'Success',
        ['MpesaReceiptNumber' => 'QWE123456'],
    ))->assertStatus(500);

    expect($payment->fresh()->status)->toBe(Payment::STATUS_PENDING)
        ->and($payment->order->fresh()->payment_status)->not->toBe(Order::PAYMENT_STATUS_PAID);
});

test('callback rejects external reference and amount mismatches', function () {
    $payment = payHeroPendingPayment();

    $this->postJson(route('payhero.callback'), [
        'status' => true,
        'response' => array_merge(payHeroCallback($payment, 0, 'Success', [
            'MpesaReceiptNumber' => 'QWE123456',
        ])['response'], ['ExternalReference' => 'WRONG-REFERENCE']),
    ])->assertStatus(500);

    $payload = payHeroCallback($payment, 0, 'Success', [
        'MpesaReceiptNumber' => 'QWE123456',
        'Amount' => (float) $payment->amount + 1,
    ]);

    $this->postJson(route('payhero.callback'), $payload)->assertStatus(500);

    expect($payment->fresh()->status)->toBe(Payment::STATUS_PENDING);
});

test('unknown checkout request IDs are acknowledged without changing any payment', function () {
    $payment = payHeroPendingPayment();
    $payload = payHeroCallback($payment, 0, 'Success', ['MpesaReceiptNumber' => 'QWE123456']);
    $payload['response']['CheckoutRequestID'] = 'UNKNOWN-CHECKOUT';

    $this->postJson(route('payhero.callback'), $payload)
        ->assertOk()
        ->assertJson(['status' => true]);

    expect($payment->fresh()->status)->toBe(Payment::STATUS_PENDING);
});


test('a failed payment can recover only after PayHero confirms the late success', function () {
    $payment = payHeroPendingPayment();
    $payment->update([
        'status' => Payment::STATUS_FAILED,
        'failure_reason' => 'Initial callback reported failure.',
    ]);
    $payment->order->update([
        'payment_status' => Order::PAYMENT_STATUS_FAILED,
        'status' => Order::STATUS_PENDING_PAYMENT,
    ]);

    fakePayHeroStatus($payment, 'SUCCESS', 'LATE123456');

    $this->postJson(route('payhero.callback'), payHeroCallback(
        $payment,
        0,
        'Success',
        ['MpesaReceiptNumber' => 'LATE123456'],
    ))->assertOk()->assertJson(['status' => true]);

    expect($payment->fresh()->status)->toBe(Payment::STATUS_SUCCESSFUL)
        ->and($payment->fresh()->failure_reason)->toBeNull()
        ->and($payment->fresh()->provider_reference)->toBe('LATE123456')
        ->and($payment->order->fresh()->payment_status)->toBe(Order::PAYMENT_STATUS_PAID)
        ->and($payment->order->fresh()->status)->toBe(Order::STATUS_CONFIRMED);
});

test('a failed callback is rejected if PayHero reports success', function () {
    $payment = payHeroPendingPayment();
    fakePayHeroStatus($payment, 'SUCCESS', 'RECEIPT123');

    $this->postJson(route('payhero.callback'), payHeroCallback(
        $payment,
        1032,
        'Failed',
        ['ResultDesc' => 'Cancelled'],
    ))->assertStatus(500);

    expect($payment->fresh()->status)->toBe(Payment::STATUS_PENDING)
        ->and($payment->order->fresh()->payment_status)->not->toBe(Order::PAYMENT_STATUS_FAILED);
});


test('status lookup accepts the documented empty checkout ID while matching the provider reference', function () {
    $payment = payHeroPendingPayment();

    Http::fake([
        'backend.payhero.co.ke/api/v2/transaction-status*' => Http::response([
            'success' => true,
            'status' => 'SUCCESS',
            'reference' => $payment->provider_transaction_reference,
            'CheckoutRequestID' => '',
            'provider_reference' => 'EMPTYID123',
        ], 200),
    ]);

    $this->postJson(route('payhero.callback'), payHeroCallback(
        $payment,
        0,
        'Success',
        ['MpesaReceiptNumber' => 'EMPTYID123'],
    ))->assertOk();

    expect($payment->fresh()->status)->toBe(Payment::STATUS_SUCCESSFUL);
});

test('status lookup rejects a different non-empty checkout ID', function () {
    $payment = payHeroPendingPayment();

    Http::fake([
        'backend.payhero.co.ke/api/v2/transaction-status*' => Http::response([
            'success' => true,
            'status' => 'SUCCESS',
            'reference' => $payment->provider_transaction_reference,
            'CheckoutRequestID' => 'ANOTHER-CHECKOUT',
            'provider_reference' => 'RECEIPT123',
        ], 200),
    ]);

    $this->postJson(route('payhero.callback'), payHeroCallback(
        $payment,
        0,
        'Success',
        ['MpesaReceiptNumber' => 'RECEIPT123'],
    ))->assertStatus(500);

    expect($payment->fresh()->status)->toBe(Payment::STATUS_PENDING);
});
