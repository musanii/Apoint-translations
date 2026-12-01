<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Model;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;
use Override;

class RefundEvent extends Model
{
    protected $fillable = [
        'refund_id',
        'user_id',
        'event',
        'from_status',
        'to_status',
        'amount',
        'notes',
        'metadata',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'metadata' => 'array',
        ];
    }

    public function refund(): BelongsTo
    {
        return $this->belongsTo(Refund::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}