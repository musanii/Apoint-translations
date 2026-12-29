<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('delivery_status', 30)->default('pending')->after('delivery_method');
            $table->string('courier_name', 120)->nullable()->after('delivery_status');
            $table->string('tracking_number', 120)->nullable()->after('courier_name');
            $table->timestamp('dispatched_at')->nullable()->after('tracking_number');
            $table->timestamp('delivered_at')->nullable()->after('dispatched_at');
            $table->text('delivery_notes')->nullable()->after('delivered_at');
            $table->index(['delivery_method', 'delivery_status']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['delivery_method', 'delivery_status']);
            $table->dropColumn([
                'delivery_status',
                'courier_name',
                'tracking_number',
                'dispatched_at',
                'delivered_at',
                'delivery_notes',
            ]);
        });
    }
};
