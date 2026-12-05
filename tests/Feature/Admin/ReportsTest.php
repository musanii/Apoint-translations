<?php

use App\Models\Currency;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use App\Services\AdminReportingService;
use Carbon\CarbonImmutable;

test('admin reports are restricted to administrators', function () {
    $user = User::factory()->create(['is_admin' => false]);

    $this->actingAs($user)
        ->get(route('admin.reports.index'))
        ->assertForbidden();
});

test('an administrator can view filtered financial and operational reports', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->get(route('admin.reports.index', [
            'from' => now()->subDays(7)->toDateString(),
            'to' => now()->toDateString(),
        ]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/reports/index')
            ->has('report.financialByCurrency')
            ->has('report.ordersByStatus')
            ->has('report.serviceDemand')
            ->has('report.languagePairs'));
});

test('report exports are downloadable CSV files', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->get(route('admin.reports.export', [
            'type' => 'financial',
            'from' => now()->subDays(7)->toDateString(),
            'to' => now()->toDateString(),
        ]))
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8')
        ->assertDownload();
});

test('report exports reject unsupported report types', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->get(route('admin.reports.export', ['type' => 'all-data']))
        ->assertSessionHasErrors('type');
});

test('report date filters cannot exceed one year', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->get(route('admin.reports.index', [
            'from' => now()->subYears(2)->toDateString(),
            'to' => now()->toDateString(),
        ]))
        ->assertStatus(422);
});


test('financial reports keep currencies separate and calculate net collections and outstanding balances', function () {
    $kesOrder = Order::factory()->create(['total' => '1000.00']);

    $payment = Payment::factory()->create([
        'order_id' => $kesOrder->id,
        'currency_id' => $kesOrder->currency_id,
        'amount' => '600.00',
        'status' => Payment::STATUS_SUCCESSFUL,
        'payment_method' => 'mpesa',
        'paid_at' => now(),
    ]);

    Refund::factory()->create([
        'payment_id' => $payment->id,
        'amount' => '100.00',
        'status' => Refund::STATUS_SUCCESSFUL,
        'completed_at' => now(),
    ]);

    $usd = Currency::factory()->create([
        'code' => 'USD',
        'name' => 'US Dollar',
        'symbol' => '$',
    ]);

    Order::factory()->create([
        'currency_id' => $usd->id,
        'total' => '2000.00',
    ]);

    $report = app(AdminReportingService::class)->build(
        CarbonImmutable::now()->subDay()->startOfDay(),
        CarbonImmutable::now()->endOfDay(),
    );

    $rows = collect($report['financialByCurrency'])->keyBy('currency');

    expect($rows)->toHaveCount(2)
        ->and($rows['KES']['successful_payments_minor'])->toBe('600.00')
        ->and($rows['KES']['successful_refunds_minor'])->toBe('100.00')
        ->and($rows['KES']['net_collected_minor'])->toBe('500.00')
        ->and($rows['KES']['outstanding_balance_minor'])->toBe('400.00')
        ->and($rows['USD']['order_value_minor'])->toBe('2000.00')
        ->and($rows['USD']['successful_payments_minor'])->toBe('0.00')
        ->and($rows['USD']['outstanding_balance_minor'])->toBe('2000.00');
});
