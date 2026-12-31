<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MpesaStatementImport extends Model
{
    protected $fillable = [
        'uploaded_by', 'original_filename', 'file_hash', 'total_rows',
        'matched_rows', 'unmatched_rows', 'duplicate_rows', 'mismatch_rows',
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(MpesaStatementTransaction::class, 'statement_import_id');
    }
}
