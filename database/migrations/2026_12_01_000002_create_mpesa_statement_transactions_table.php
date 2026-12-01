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
            $table->foreignId('statement_import_id')->constrained('mpesa_statement_imports')->cascadeOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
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
            $table->index(['receipt_number', 'match_status']);
            $table->index(['statement_import_id', 'match_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mpesa_statement_transactions');
    }
};
