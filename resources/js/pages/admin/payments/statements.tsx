import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { FileSpreadsheet, Upload } from 'lucide-react';
import type { FormEvent } from 'react';

type ImportRow = {
    id: number; filename: string; uploaded_by: string; total_rows: number;
    matched_rows: number; unmatched_rows: number; duplicate_rows: number;
    mismatch_rows: number; transactions_count: number; created_at: string | null;
};
type Props = { imports: { data: ImportRow[]; links: { url: string | null; label: string; active: boolean }[]; total: number } };

export default function Statements({ imports }: Props) {
    const [file, setFile] = useState<File | null>(null);
    const [processing, setProcessing] = useState(false);

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (!file) return;
        const data = new FormData();
        data.append('statement', file);
        router.post('/admin/payments/reconciliation/statements', data, {
            forceFormData: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onSuccess: () => setFile(null),
        });
    }

    return (
        <>
            <Head title="M-PESA statements · Apoint Admin" />
            <main className="min-h-screen bg-[#FAF6F0] px-4 py-8 text-[#3A091A] sm:px-6">
                <div className="mx-auto max-w-6xl">
                    <Link href="/admin/payments/reconciliation" className="text-sm font-semibold text-[#705B60] hover:underline">← Payments & reconciliation</Link>
                    <h1 className="mt-5 font-serif text-4xl">M-PESA statement imports</h1>
                    <p className="mt-2 max-w-2xl text-sm leading-6 text-[#705B60]">Import a CSV containing the detailed statement columns: Receipt No., Completion Time, Details, Transaction Status, Paid In, Withdrawn and Balance. Incoming completed transactions are matched by receipt and amount. Imports never change payment or order status.</p>

                    <form onSubmit={submit} className="mt-7 rounded-2xl border border-[#3A091A]/10 bg-white p-5">
                        <label className="block text-sm font-semibold">Safaricom statement CSV</label>
                        <input type="file" accept=".csv,.txt,text/csv" onChange={event => setFile(event.target.files?.[0] ?? null)} className="mt-3 block w-full text-sm file:mr-4 file:rounded-full file:border-0 file:bg-[#FAF6F0] file:px-4 file:py-2 file:font-semibold file:text-[#3A091A]" />
                        {file && <p className="mt-2 text-xs text-[#705B60]">{file.name}</p>}
                        <button disabled={!file || processing} className="mt-4 inline-flex items-center gap-2 rounded-full bg-[#3A091A] px-5 py-3 text-sm font-semibold text-white disabled:opacity-50">
                            <Upload className="size-4" /> {processing ? 'Importing…' : 'Import and match'}
                        </button>
                    </form>

                    <section className="mt-7 overflow-hidden rounded-2xl border border-[#3A091A]/10 bg-white">
                        <div className="border-b border-[#3A091A]/10 px-5 py-4"><h2 className="font-semibold">Import history</h2></div>
                        {imports.data.length === 0 ? <div className="px-5 py-12 text-center text-sm text-[#705B60]"><FileSpreadsheet className="mx-auto mb-3 size-7" />No statements imported yet.</div> : (
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[800px] text-left text-sm">
                                    <thead className="bg-[#FAF6F0] text-xs uppercase text-[#806D70]"><tr>{['File', 'Uploaded by', 'Rows', 'Matched', 'Unmatched', 'Duplicates', 'Amount mismatch', 'Imported'].map(label => <th key={label} className="px-4 py-3">{label}</th>)}</tr></thead>
                                    <tbody className="divide-y divide-[#3A091A]/10">{imports.data.map(item => <tr key={item.id}><td className="px-4 py-3 font-medium">{item.filename}</td><td className="px-4 py-3">{item.uploaded_by}</td><td className="px-4 py-3 tabular-nums">{item.total_rows}</td><td className="px-4 py-3 tabular-nums">{item.matched_rows}</td><td className="px-4 py-3 tabular-nums">{item.unmatched_rows}</td><td className="px-4 py-3 tabular-nums">{item.duplicate_rows}</td><td className="px-4 py-3 tabular-nums">{item.mismatch_rows}</td><td className="px-4 py-3">{item.created_at ? new Date(item.created_at).toLocaleString() : '—'}</td></tr>)}</tbody>
                                </table>
                            </div>
                        )}
                        <div className="flex justify-end gap-2 border-t border-[#3A091A]/10 p-4">{imports.links.map((link, index) => <button key={index} disabled={!link.url} onClick={() => link.url && router.visit(link.url)} className={`rounded-lg px-3 py-1.5 text-sm ${link.active ? 'bg-[#3A091A] text-white' : 'bg-[#FAF6F0]'} disabled:opacity-40`}>{link.label.replace('&laquo;', '«').replace('&raquo;', '»')}</button>)}</div>
                    </section>
                </div>
            </main>
        </>
    );
}
