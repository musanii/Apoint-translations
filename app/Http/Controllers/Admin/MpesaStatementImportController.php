<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MpesaStatementImport;
use App\Services\MpesaStatementImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MpesaStatementImportController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/payments/statements', [
            'imports' => MpesaStatementImport::query()->with('uploader:id,name')
                ->withCount('transactions')->latest()->paginate(10)->through(fn ($import) => [
                    'id' => $import->id,
                    'filename' => $import->original_filename,
                    'uploaded_by' => $import->uploader?->name ?? 'Unknown',
                    'total_rows' => $import->total_rows,
                    'matched_rows' => $import->matched_rows,
                    'unmatched_rows' => $import->unmatched_rows,
                    'duplicate_rows' => $import->duplicate_rows,
                    'mismatch_rows' => $import->mismatch_rows,
                    'transactions_count' => $import->transactions_count,
                    'created_at' => $import->created_at?->toIso8601String(),
                ]),
        ]);
    }

    public function store(Request $request, MpesaStatementImportService $service): RedirectResponse
    {
        $validated = $request->validate([
            'statement' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        $service->import($validated['statement'], $request->user());

        return back()->with('success', 'M-PESA statement imported and matched against the Apoint payment ledger.');
    }
}
