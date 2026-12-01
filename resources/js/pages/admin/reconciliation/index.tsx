import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';

type PaymentOption = {
    id: number;
    reference: string;
    order_reference: string | null;
    customer: string | null;
    currency: string;
    amount: string;
};

type RefundEvent = {
    event: string;
    from_status: string | null;
    to_status: string | null;
    notes: string | null;
    actor: string;
    created_at: string | null;
};

type RefundRow = {
    id: number;
    reference: string;
    provider_reference: string | null;
    amount: string;
    status: string;
    reason: string | null;
    failure_reason: string | null;
    order_reference: string | null;
    customer: string | null;
    payment_reference: string | null;
    currency: string;
    events: RefundEvent[];
};

type Pagination<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    total: number;
};

type Props = {
    refunds: Pagination<RefundRow>;
    payments: PaymentOption[];
    orders: { id: number; reference: string; customer: string | null; currency: string; summary: { order_total: string; gross_payments: string; completed_refunds: string; net_received: string; balance_due: string; overpayment: string; reserved_refunds: string; refundable_balance: string; successful_payment_count: number; possible_duplicate_payment: boolean } }[];
};

type SharedProps = Record<string, unknown> & {
    errors?: Record<string, string>;
    flash?: { success?: string };
};

export default function ReconciliationIndex({ refunds, payments, orders }: Props) {
    const [paymentId, setPaymentId] = useState(payments[0]?.id.toString() ?? '');
    const [amount, setAmount] = useState('');
    const [reason, setReason] = useState('');
    const { errors, flash } = usePage<SharedProps>().props;

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        router.post('/admin/refunds', {
            payment_id: paymentId,
            amount,
            reason,
        }, { preserveScroll: true, onSuccess: () => { setAmount(''); setReason(''); } });
    }

    function transition(id: number, action: string) {
        let payload: { provider_reference?: string; notes?: string } = {};
        if (action === 'complete') {
            const provider_reference = window.prompt('Enter the provider refund transaction reference:');
            if (!provider_reference?.trim()) return;
            const notes = window.prompt('Record how the refund was independently verified:');
            if (!notes?.trim()) return;
            payload = { provider_reference: provider_reference.trim(), notes: notes.trim() };
        } else if (action === 'fail') {
            const notes = window.prompt('Reason the refund failed:');
            if (!notes?.trim()) return;
            payload = { notes: notes.trim() };
        }
        router.post(`/admin/refunds/${id}/${action}`, payload, { preserveScroll: true });
    }

    return (
        <>
            <Head title="Financial reconciliation · Apoint Admin" />
            <main className="min-h-screen bg-[#FAF6F0] px-4 py-8 text-[#3A091A] sm:px-6">
                <div className="mx-auto max-w-7xl">
                    <Link href="/admin" className="text-sm font-semibold text-[#705B60] hover:underline">← Admin dashboard</Link>
                    <div className="mt-5 flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <p className="text-xs font-semibold tracking-[.22em] text-[#A76D78]">FINANCIAL OPERATIONS</p>
                            <h1 className="mt-2 font-serif text-4xl">Reconciliation & refunds</h1>
                            <p className="mt-2 text-sm text-[#705B60]">Review refund requests, track each decision, and verify money returned to customers.</p>
                        </div>
                        <span className="rounded-full border border-[#3A091A]/10 bg-white px-4 py-2 text-sm">{refunds.total} refund records</span>
                    </div>

                    {flash?.success && <p role="status" className="mt-5 rounded-xl border border-[#9B6877]/25 bg-white px-4 py-3 text-sm">{flash.success}</p>}
                    {Object.entries(errors ?? {}).map(([key, value]) => <p key={key} role="alert" className="mt-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{value}</p>)}

                    <section className="mt-7 rounded-2xl border border-[#3A091A]/10 bg-white p-5">
                        <h2 className="font-serif text-2xl">Order balances & exceptions</h2>
                        <p className="mt-1 text-sm text-[#705B60]">Successful receipts less verified refunds determine the net received amount. Pending refunds reserve funds but do not count as paid out.</p>
                        <div className="mt-4 overflow-x-auto">
                            <table className="w-full min-w-[760px] text-left text-sm">
                                <thead className="bg-[#FAF6F0] text-xs uppercase tracking-wide text-[#806D70]"><tr><th className="px-3 py-3">Order / customer</th><th className="px-3 py-3">Order total</th><th className="px-3 py-3">Net received</th><th className="px-3 py-3">Balance due</th><th className="px-3 py-3">Overpayment</th><th className="px-3 py-3">Review flags</th></tr></thead>
                                <tbody className="divide-y divide-[#3A091A]/10">{orders.map(order => <tr key={order.id}><td className="px-3 py-3"><strong>{order.reference}</strong><span className="block text-xs text-[#705B60]">{order.customer}</span></td><td className="px-3 py-3">{order.currency} {order.summary.order_total}</td><td className="px-3 py-3">{order.currency} {order.summary.net_received}</td><td className="px-3 py-3">{order.currency} {order.summary.balance_due}</td><td className="px-3 py-3">{order.currency} {order.summary.overpayment}</td><td className="px-3 py-3 text-xs">{order.summary.possible_duplicate_payment ? <span className="block font-semibold text-amber-800">Multiple successful payments — review</span> : null}{Number(order.summary.overpayment) > 0 ? <span className="block font-semibold text-amber-800">Overpayment</span> : null}{Number(order.summary.balance_due) > 0 ? <span className="block text-[#705B60]">Outstanding</span> : null}{!order.summary.possible_duplicate_payment && Number(order.summary.overpayment) === 0 && Number(order.summary.balance_due) === 0 ? 'Balanced' : null}</td></tr>)}</tbody>
                            </table>
                        </div>
                    </section>

                    <section className="mt-7 rounded-2xl border border-[#3A091A]/10 bg-white p-5">
                        <h2 className="font-serif text-2xl">Record a refund request</h2>
                        <p className="mt-1 text-sm text-[#705B60]">This records a request for review. It does not send money or alter the original payment.</p>
                        <form onSubmit={submit} className="mt-4 grid gap-3 md:grid-cols-4">
                            <label className="text-sm md:col-span-2">Successful payment
                                <select required value={paymentId} onChange={e => setPaymentId(e.target.value)} className="mt-1 w-full rounded-xl border border-[#3A091A]/15 bg-white px-3 py-3">
                                    <option value="">Choose payment</option>
                                    {payments.map(payment => <option key={payment.id} value={payment.id}>{payment.order_reference} · {payment.customer} · {payment.currency} {payment.amount} ({payment.reference})</option>)}
                                </select>
                            </label>
                            <label className="text-sm">Refund amount
                                <input required type="number" min="0.01" step="0.01" value={amount} onChange={e => setAmount(e.target.value)} className="mt-1 w-full rounded-xl border border-[#3A091A]/15 px-3 py-3" placeholder="0.00" />
                            </label>
                            <label className="text-sm md:col-span-1">Reason
                                <input required value={reason} onChange={e => setReason(e.target.value)} className="mt-1 w-full rounded-xl border border-[#3A091A]/15 px-3 py-3" placeholder="Overpayment, duplicate..." />
                            </label>
                            <div className="md:col-span-4"><button disabled={!paymentId || !amount || !reason.trim()} className="rounded-full bg-[#3A091A] px-5 py-3 text-sm font-semibold text-white disabled:opacity-40">Submit for approval</button></div>
                        </form>
                    </section>

                    <section className="mt-6 space-y-4">
                        {refunds.data.length === 0 ? <div className="rounded-2xl border border-[#3A091A]/10 bg-white p-10 text-center"><h2 className="font-semibold">No refund records yet</h2><p className="mt-1 text-sm text-[#705B60]">Refund requests will appear here for review.</p></div> : refunds.data.map(refund => (
                            <article key={refund.id} className="rounded-2xl border border-[#3A091A]/10 bg-white p-5">
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p className="text-xs tracking-wide text-[#A76D78]">{refund.reference}</p>
                                        <h2 className="mt-1 font-serif text-2xl">{refund.currency} {Number(refund.amount).toLocaleString(undefined, { minimumFractionDigits: 2 })}</h2>
                                        <p className="mt-1 text-sm text-[#705B60]">{refund.order_reference ?? 'Order unavailable'} · {refund.customer ?? 'Customer unavailable'} · Payment {refund.payment_reference ?? '—'}</p>
                                    </div>
                                    <span className="rounded-full border border-[#3A091A]/15 px-3 py-1.5 text-xs font-semibold capitalize">{refund.status}</span>
                                </div>
                                {refund.reason && <p className="mt-3 text-sm">Reason: {refund.reason}</p>}
                                {refund.failure_reason && <p className="mt-2 text-sm text-red-700">Failure: {refund.failure_reason}</p>}
                                {refund.provider_reference && <p className="mt-2 text-sm">Provider reference: <strong>{refund.provider_reference}</strong></p>}
                                <div className="mt-4 flex flex-wrap gap-2">
                                    {refund.status === 'pending' && <button onClick={() => transition(refund.id, 'approve')} className="rounded-full bg-[#3A091A] px-4 py-2 text-xs font-semibold text-white">Approve</button>}
                                    {refund.status === 'approved' && <button onClick={() => transition(refund.id, 'process')} className="rounded-full bg-[#3A091A] px-4 py-2 text-xs font-semibold text-white">Mark processing</button>}
                                    {refund.status === 'processing' && <>
                                        <button onClick={() => transition(refund.id, 'complete')} className="rounded-full bg-[#3A091A] px-4 py-2 text-xs font-semibold text-white">Verify refund completed</button>
                                        <button onClick={() => transition(refund.id, 'fail')} className="rounded-full border border-red-200 px-4 py-2 text-xs font-semibold text-red-700">Mark failed</button>
                                    </>}
                                </div>
                                {refund.events.length > 0 && <details className="mt-4 border-t border-[#3A091A]/10 pt-3"><summary className="cursor-pointer text-sm font-semibold">Audit history ({refund.events.length})</summary><ol className="mt-3 space-y-2">{refund.events.map((event, index) => <li key={index} className="text-xs text-[#705B60]"><strong className="capitalize text-[#3A091A]">{event.event.replaceAll('_', ' ')}</strong> · {event.actor} · {event.created_at ? new Date(event.created_at).toLocaleString() : ''}{event.notes && <p className="mt-1">{event.notes}</p>}</li>)}</ol></details>}
                            </article>
                        ))}
                    </section>
                </div>
            </main>
        </>
    );
}
