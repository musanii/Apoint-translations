<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MpesaStatementTransaction extends Model
{
    protected $fillable = [
        'statement_import_id', 'payment_id', 'receipt_number', 'completion_time',
        'details', 'transaction_status', 'paid_in', 'withdrawn', 'balance',
        'match_status', 'match_note',
    ];

    protected function casts(): array
    {
        return [
            'completion_time' => 'datetime',
            'paid_in' => 'decimal:2',
            'withdrawn' => 'decimal:2',
            'balance' => 'decimal:2',
        ];
    }

    public function statementImport(): BelongsTo
    {
        return $this->belongsTo(MpesaStatementImport::class, 'statement_import_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
