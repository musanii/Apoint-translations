<?php

use App\\Models\\Order;
use App\\Models\\Payment;
use App\\Models\\Refund;
use App\\Services\\OrderFinancialSummary;
use Illuminate\\Foundation\\Testing\\RefreshDatabase;

uses(RefreshDatabase::class);

it('calculates an overpayment after successful refunds and reserves in-flight refunds', function () {
    $order = Order::factory()->create(['total' => '5000.00']);
    $payment = Payment::factory()->create([
        'order_id' => $order->id,
        'amount' => '6000.00',
        'status' => Payment::STATUS_SUCCESSFUL,
    ]);

    Refund::factory()->create([
        'payment_id' => $payment->id,
        'amount' => '250.00',
        'status' => Refund::STATUS_SUCCESSFUL,
    ]);
    Refund::factory()->create([
        'payment_id' => $payment->id,
        'amount' => '500.00',
        'status' => Refund::STATUS_PROCESSING,
    ]);
    Refund::factory()->create([
        'payment_id' => $payment->id,
        'amount' => '100.00',
        'status' => Refund::STATUS_FAILED,
    ]);

    $summary = app(OrderFinancialSummary::class)->forOrder($order);

    expect($summary)->toMatchArray([
        'order_total' => '5000.00',
        'gross_payments' => '6000.00',
        'completed_refunds' => '250.00',
        'net_received' => '5750.00',
        'balance_due' => '0.00',
        'overpayment' => '750.00',
        'reserved_refunds' => '500.00',
        'refundable_balance' => '5250.00',
        'successful_payment_count' => 1,
        'possible_duplicate_payment' => false,
    ]);
});

it('reports an outstanding balance and flags multiple successful payments for review', function () {
    $order = Order::factory()->create(['total' => '5000.00']);

    Payment::factory()->create([
        'order_id' => $order->id,
        'amount' => '2000.00',
        'status' => Payment::STATUS_SUCCESSFUL,
    ]);
    Payment::factory()->create([
        'order_id' => $order->id,
        'amount' => '2000.00',
        'status' => Payment::STATUS_SUCCESSFUL,
    ]);
    Payment::factory()->create([
        'order_id' => $order->id,
        'amount' => '9000.00',
        'status' => Payment::STATUS_FAILED,
    ]);

    $summary = app(OrderFinancialSummary::class)->forOrder($order);

    expect($summary['gross_payments'])->toBe('4000.00')
        ->and($summary['net_received'])->toBe('4000.00')
        ->and($summary['balance_due'])->toBe('1000.00')
        ->and($summary['overpayment'])->toBe('0.00')
        ->and($summary['successful_payment_count'])->toBe(2)
        ->and($summary['possible_duplicate_payment'])->toBeTrue();
});
