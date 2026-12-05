<?php

use App\Models\User;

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
