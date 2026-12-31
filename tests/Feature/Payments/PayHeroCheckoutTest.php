<?php

use App\Models\Order;
use App\Models\User;

test('checkout fails closed while Daraja credentials are not configured', function () {
    config([
        'services.mpesa.consumer_key' => null,
        'services.mpesa.consumer_secret' => null,
        'services.mpesa.shortcode' => null,
        'services.mpesa.passkey' => null,
        'services.mpesa.callback_url' => null,
    ]);

    $order = Order::factory()->create();
    $customer = User::query()->findOrFail($order->user_id);

    $this->actingAs($customer)
        ->from(route('orders.show', $order))
        ->post(route('orders.payments.store', $order), [
            'phone_number' => '254712345678',
        ])
        ->assertRedirect(route('orders.show', $order))
        ->assertSessionHasErrors('payment');

    expect($order->fresh()->payment_status)->toBe(Order::PAYMENT_STATUS_UNPAID)
        ->and($order->payments()->count())->toBe(0);
});

test('customer cannot initiate checkout for another customers order', function () {
    $order = Order::factory()->create();
    $otherCustomer = User::factory()->create();

    $this->actingAs($otherCustomer)
        ->post(route('orders.payments.store', $order), [
            'phone_number' => '254712345678',
        ])
        ->assertNotFound();

    expect($order->payments()->count())->toBe(0);
});
