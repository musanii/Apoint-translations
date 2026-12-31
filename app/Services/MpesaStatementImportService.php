<?php

namespace App\Services;

use App\Models\MpesaStatementImport;
use App\Models\MpesaStatementTransaction;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class MpesaStatementImportService
{
    private const REQUIRED_HEADERS = [
        'receipt no.', 'completion time', 'details', 'transaction status',
        'paid in', 'withdrawn', 'balance',
    ];

    public function import(UploadedFile $file, User $user): MpesaStatementImport
    {
        $hash = hash_file('sha256', $file->getRealPath());
        if (MpesaStatementImport::where('file_hash', $hash)->exists()) {
            throw ValidationException::withMessages(['statement' => 'This statement file has already been imported.']);
        }

        $handle = fopen($file->getRealPath(), 'rb');
        if ($handle === false) {
            throw new RuntimeException('Unable to read the uploaded statement.');
        }

        try {
            $headers = fgetcsv($handle);
            if (! is_array($headers)) {
                throw ValidationException::withMessages(['statement' => 'The CSV file is empty.']);
            }
            $headers = array_map(fn ($value) => strtolower(trim((string) $value)), $headers);
            $positions = [];
            foreach (self::REQUIRED_HEADERS as $required) {
                $position = array_search($required, $headers, true);
                if ($position === false) {
                    throw ValidationException::withMessages(['statement' => 'CSV must contain these columns: Receipt No., Completion Time, Details, Transaction Status, Paid In, Withdrawn, Balance.']);
                }
                $positions[$required] = $position;
            }

            $rows = [];
            while (($values = fgetcsv($handle)) !== false) {
                $receipt = trim((string) ($values[$positions['receipt no.']] ?? ''));
                if ($receipt === '') {
                    continue;
                }
                $rows[] = [
                    'receipt_number' => $receipt,
                    'completion_time' => $this->dateValue($values[$positions['completion time']] ?? null),
                    'details' => trim((string) ($values[$positions['details']] ?? '')),
                    'transaction_status' => trim((string) ($values[$positions['transaction status']] ?? '')),
                    'paid_in' => $this->amount($values[$positions['paid in']] ?? 0),
                    'withdrawn' => abs($this->amount($values[$positions['withdrawn']] ?? 0)),
                    'balance' => $this->amount($values[$positions['balance']] ?? 0),
                ];
            }
        } finally {
            fclose($handle);
        }

        if ($rows === []) {
            throw ValidationException::withMessages(['statement' => 'No transaction rows with receipt numbers were found.']);
        }

        return DB::transaction(function () use ($rows, $hash, $file, $user) {
            $import = MpesaStatementImport::create([
                'uploaded_by' => $user->id,
                'original_filename' => $file->getClientOriginalName(),
                'file_hash' => $hash,
            ]);
            $seen = [];
            $counts = ['matched' => 0, 'unmatched' => 0, 'duplicate' => 0, 'mismatch' => 0];

            foreach ($rows as $row) {
                $status = 'unmatched';
                $note = null;
                $payment = null;

                if (isset($seen[$row['receipt_number']])) {
                    $status = 'duplicate';
                    $note = 'Receipt number appears more than once in this statement.';
                } else {
                    $seen[$row['receipt_number']] = true;
                    if (strtolower($row['transaction_status']) !== 'completed') {
                        $note = 'Statement transaction is not marked Completed.';
                    } elseif ($row['paid_in'] > 0) {
                        $payment = Payment::query()
                            ->where('provider', 'daraja')
                            ->where('provider_reference', $row['receipt_number'])
                            ->first();
                        if ($payment) {
                            if (round((float) $payment->amount, 2) === round($row['paid_in'], 2)) {
                                $status = 'matched';
                                $note = 'Receipt and paid-in amount match an Apoint payment.';
                            } else {
                                $status = 'mismatch';
                                $note = 'Receipt matched, but the statement amount differs from the Apoint payment.';
                            }
                        } else {
                            $note = 'No Apoint Daraja payment has this provider receipt.';
                        }
                    } else {
                        $note = 'Outgoing or zero-value transaction; excluded from customer payment matching.';
                    }
                }

                MpesaStatementTransaction::create([
                    ...$row,
                    'statement_import_id' => $import->id,
                    'payment_id' => $payment?->id,
                    'match_status' => $status,
                    'match_note' => $note,
                ]);
                $counts[$status]++;
            }

            $import->update([
                'total_rows' => count($rows),
                'matched_rows' => $counts['matched'],
                'unmatched_rows' => $counts['unmatched'],
                'duplicate_rows' => $counts['duplicate'],
                'mismatch_rows' => $counts['mismatch'],
            ]);

            return $import->refresh();
        });
    }

    private function amount(mixed $value): float
    {
        $value = str_replace([',', 'KES', ' '], '', trim((string) $value));
        return is_numeric($value) ? (float) $value : 0.0;
    }

    private function dateValue(mixed $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        try {
            return \Illuminate\Support\Carbon::parse($value)->toDateTimeString();
        } catch (\Throwable) {
            return null;
        }
    }
}
