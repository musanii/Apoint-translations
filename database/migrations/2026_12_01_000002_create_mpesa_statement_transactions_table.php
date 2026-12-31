<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mpesa_statement_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('statement_import_id');
            $table->unsignedBigInteger('payment_id')->nullable();
            $table->string('receipt_number', 80);
            $table->dateTime('completion_time')->nullable();
            $table->text('details')->nullable();
            $table->string('transaction_status', 80)->nullable();
            $table->decimal('paid_in', 14, 2)->default(0);
            $table->decimal('withdrawn', 14, 2)->default(0);
            $table->decimal('balance', 14, 2)->nullable();
            $table->string('match_status', 30)->default('unmatched');
            $table->string('match_note')->nullable();
            $table->timestamps();

            $table->foreign('statement_import_id', 'mpesa_stmt_tx_import_fk')
                ->references('id')
                ->on('mpesa_statement_imports')
                ->cascadeOnDelete();

            $table->foreign('payment_id', 'mpesa_stmt_tx_payment_fk')
                ->references('id')
                ->on('payments')
                ->nullOnDelete();

            $table->index(['receipt_number', 'match_status'], 'mpesa_stmt_tx_receipt_match_idx');
            $table->index(['statement_import_id', 'match_status'], 'mpesa_stmt_tx_import_match_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mpesa_statement_transactions');
    }
};