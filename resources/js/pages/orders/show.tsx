import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import type { FormEvent } from 'react';
import { ArrowLeft, CheckCircle2, Clock3, Download, Eye, FileText, ReceiptText } from 'lucide-react';

type Order = {
    id: number; reference: string; status: string; payment_status: string;
    subtotal: string; express_fee: string; certification_fee: string;
    courier_fee: string; total: string; delivery_method: string;
    currency: { code: string; symbol: string }; service: string;
    quote_reference: string;
    latest_payment: { status: string; provider_checkout_request_id: string | null; failure_reason: string | null } | null;
    delivery_documents: { id: number; original_name: string; mime_type: string; size: number; created_at: string | null }[];
    delivery_status: string;
    courier_name: string | null;
    tracking_number: string | null;
    dispatched_at: string | null;
    delivered_at: string | null;
    delivery_notes: string | null;
};
type SuccessfulPayment = { id: number; reference: string; amount: string };

export default function ShowOrder({ order, canPayOnline, successfulPayments }: { order: Order; canPayOnline: boolean; successfulPayments: SuccessfulPayment[] }) {
    const { data, setData, post, processing, errors } = useForm({ phone_number: '' });
    const refundForm = useForm({ payment_id: successfulPayments[0]?.id.toString() ?? '', amount: '', reason: '' });
    const page = usePage();
    const flash = (page.props as { flash?: { success?: string; error?: string } }).flash;
    const pageErrors = (page.props as { errors?: { payment?: string } }).errors;
    const money = (value: string) => order.currency.code + ' ' + Number(value).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    useEffect(() => {
        const paymentPending = order.payment_status === 'pending'
            && order.latest_payment?.status === 'pending';
        const fulfilmentActive = ['confirmed', 'in_progress'].includes(order.status);

        if (!paymentPending && !fulfilmentActive) return;

        const interval = window.setInterval(() => {
            router.reload({ only: ['order'], preserveScroll: true });
        }, paymentPending ? 4000 : 15000);

        return () => window.clearInterval(interval);
    }, [order.status, order.payment_status, order.latest_payment?.status]);

    const rows: [string, string][] = [['Subtotal', order.subtotal], ['Express service', order.express_fee], ['Certification', order.certification_fee], ['Courier / delivery', order.courier_fee]];

    function requestRefund(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        refundForm.post('/orders/' + order.id + '/refund-requests', { preserveScroll: true, onSuccess: () => refundForm.reset('amount', 'reason') });
    }

    function pay(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        post('/orders/' + order.id + '/payments', { preserveScroll: true });
    }

    return <>
        <Head title={'Order ' + order.reference} />
        <div className="min-h-screen bg-[#FAF6F0] px-4 py-8 text-[#3A091A] sm:px-6">
            <div className="mx-auto max-w-3xl">
                <Link href="/dashboard" className="inline-flex items-center gap-2 text-sm font-semibold text-[#705B60]"><ArrowLeft size={16} /> Back to dashboard</Link>
                <div className="mt-6 rounded-3xl border border-[#3A091A]/10 bg-white p-6 shadow-sm sm:p-9">
                    <div className="flex size-12 items-center justify-center rounded-full bg-[#E7F1E8] text-[#386547]"><CheckCircle2 size={24}/></div>
                    <p className="mt-5 text-xs font-semibold tracking-[.22em] text-[#9B6877] uppercase">Quotation accepted</p>
                    <h1 className="mt-2 font-serif text-3xl">Order {order.reference}</h1>
                    <p className="mt-2 text-sm leading-6 text-[#705B60]">Your order for {order.service.toLowerCase()} has been created. We have saved the agreed quotation and delivery details.</p>
                    {flash?.success && <p role="status" className="mt-5 rounded-xl border border-[#9B6877]/25 bg-[#FAF6F0] px-4 py-3 text-sm">{flash.success}</p>}
                    {flash?.error && <p role="alert" className="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{flash.error}</p>}
                    <div className="mt-6 grid gap-3 sm:grid-cols-2">
                        <div className="rounded-xl bg-[#FAF6F0] p-4"><p className="text-xs text-[#806D70]">Order status</p><p className="mt-1 font-semibold capitalize">{order.status.replaceAll('_',' ')}</p></div>
                        <div className="rounded-xl bg-[#FAF6F0] p-4"><p className="text-xs text-[#806D70]">Payment status</p><p className="mt-1 font-semibold capitalize">{order.payment_status.replaceAll('_',' ')}</p></div>
                    </div>
                    <section className="mt-8">
                        <h2 className="font-serif text-xl font-semibold">Order total</h2>
                        <div className="mt-3 divide-y divide-[#3A091A]/10 rounded-xl border border-[#3A091A]/10 px-4">
                            {rows.map(([label,value]) => <div key={label} className="flex justify-between gap-3 py-3 text-sm"><span className="text-[#705B60]">{label}</span><strong>{money(value)}</strong></div>)}
                            <div className="flex justify-between py-4"><strong>Total due</strong><strong className="font-serif text-xl">{money(order.total)}</strong></div>
                        </div>
                    </section>
                    {order.delivery_method === 'physical' && <section className="mt-7 rounded-2xl border border-[#3A091A]/10 bg-[#FAF6F0] p-5">
                        <h2 className="font-serif text-xl font-semibold">Physical delivery</h2>
                        <p className="mt-2 text-sm capitalize text-[#705B60]">Status: {order.delivery_status.replaceAll('_', ' ')}</p>
                        {order.courier_name && <p className="mt-2 text-sm">Courier: <strong>{order.courier_name}</strong></p>}
                        {order.tracking_number && <p className="mt-1 text-sm">Tracking reference: <strong>{order.tracking_number}</strong></p>}
                        {order.dispatched_at && <p className="mt-1 text-xs text-[#705B60]">Dispatched: {new Date(order.dispatched_at).toLocaleString()}</p>}
                        {order.delivered_at && <p className="mt-1 text-xs text-[#705B60]">Delivered: {new Date(order.delivered_at).toLocaleString()}</p>}
                        {order.delivery_notes && <p className="mt-2 text-sm">{order.delivery_notes}</p>}
                    </section>}
                    {order.delivery_documents.length > 0 && <section className="mt-7 rounded-2xl border border-[#9B6877]/25 bg-[#FAF6F0] p-5">
                        <h2 className="font-serif text-xl font-semibold">Your delivered documents</h2>
                        <p className="mt-1 text-sm text-[#705B60]">Your completed files are stored privately and only available to your account.</p>
                        <ul className="mt-4 divide-y divide-[#3A091A]/10">{order.delivery_documents.map(document => <li key={document.id} className="flex flex-wrap items-center justify-between gap-3 py-3 text-sm"><span className="font-medium">{document.original_name}</span><span className="flex gap-3"><a className="font-semibold text-[#705B60] underline" href={`/orders/${order.id}/documents/${document.id}/preview`} target="_blank" rel="noreferrer">Preview</a><a className="font-semibold text-[#3A091A] underline" href={`/orders/${order.id}/documents/${document.id}/download`}>Download</a></span></li>)}</ul>
                    </section>}
                    {order.payment_status === 'paid' ? <div className="mt-7 rounded-2xl border border-[#9B6877]/25 bg-[#E7F1E8] p-5 text-sm font-semibold text-[#386547]">Payment received. Your order is now confirmed.</div> : order.latest_payment?.status === 'pending' && order.latest_payment.provider_checkout_request_id ? <div className="mt-7 rounded-2xl border border-[#D4AF37]/40 bg-[#FAF6F0] p-5"><div className="flex items-center gap-2 font-semibold"><Clock3 size={17}/> M-Pesa prompt sent</div><p className="mt-2 text-sm leading-6 text-[#705B60]">Check your phone and approve the pending M-Pesa prompt. Refresh this page after completing payment.</p></div> : canPayOnline ? <div className="mt-7 rounded-2xl border border-[#D4AF37]/40 bg-[#FAF6F0] p-5">
                        <div className="flex items-center gap-2 font-semibold"><ReceiptText size={17}/> Pay securely with M-Pesa</div>
                        <p className="mt-2 text-sm leading-6 text-[#705B60]">Enter the Safaricom number that should receive the STK Push. Confirm the amount on your phone before entering your M-Pesa PIN.</p>
                        <form onSubmit={pay} className="mt-4 space-y-3">
                            <label className="block text-sm font-semibold" htmlFor="phone_number">M-Pesa phone number</label>
                            <input id="phone_number" inputMode="numeric" autoComplete="tel" placeholder="2547XXXXXXXX" value={data.phone_number} onChange={event => setData('phone_number', event.target.value)} className="w-full rounded-xl border border-[#3A091A]/15 bg-white px-4 py-3 text-sm outline-none focus:border-[#D4AF37]"/>
                            {errors.phone_number && <p className="text-xs text-red-700">{errors.phone_number}</p>}
                            {pageErrors?.payment && <p className="text-xs text-red-700">{pageErrors.payment}</p>}
                            <button disabled={processing || !data.phone_number.trim()} className="w-full rounded-full bg-[#3A091A] px-5 py-3.5 text-sm font-semibold text-white hover:bg-[#4A1525] disabled:opacity-50">{processing ? 'Requesting prompt…' : 'Request M-Pesa payment prompt'}</button>
                        </form>
                    </div> : <div className="mt-7 rounded-2xl border border-[#D4AF37]/40 bg-[#FAF6F0] p-5">
                        <div className="flex items-center gap-2 font-semibold"><Clock3 size={17}/> Payment is the next step</div>
                        <p className="mt-2 text-sm leading-6 text-[#705B60]">Your order is safely recorded and no payment has been taken. Online checkout is not available for this order yet. Please contact Apoint to arrange payment; we will update this page when checkout is available.</p>
                    </div>}
                    {successfulPayments.length > 0 && <section className="mt-7 rounded-2xl border border-[#3A091A]/10 bg-white p-5">
                        <h2 className="font-serif text-xl font-semibold">Request a refund</h2>
                        <p className="mt-2 text-sm leading-6 text-[#705B60]">If you believe you overpaid or a payment was duplicated, submit a request for Apoint to review. This does not automatically transfer money.</p>
                        <form onSubmit={requestRefund} className="mt-4 space-y-3">
                            <label className="block text-sm font-semibold">Payment
                                <select value={refundForm.data.payment_id} onChange={event => refundForm.setData('payment_id', event.target.value)} className="mt-1 w-full rounded-xl border border-[#3A091A]/15 bg-white px-3 py-3">{successfulPayments.map(payment => <option key={payment.id} value={payment.id}>{payment.reference} · {money(payment.amount)}</option>)}</select>
                            </label>
                            <label className="block text-sm font-semibold">Amount requested
                                <input type="number" min="0.01" step="0.01" value={refundForm.data.amount} onChange={event => refundForm.setData('amount', event.target.value)} className="mt-1 w-full rounded-xl border border-[#3A091A]/15 px-3 py-3" required />
                            </label>
                            <label className="block text-sm font-semibold">Reason
                                <textarea value={refundForm.data.reason} onChange={event => refundForm.setData('reason', event.target.value)} className="mt-1 w-full rounded-xl border border-[#3A091A]/15 px-3 py-3" rows={3} required />
                            </label>
                            {(refundForm.errors.amount || refundForm.errors.payment_id || refundForm.errors.reason) && <p role="alert" className="text-sm text-red-700">{refundForm.errors.amount || refundForm.errors.payment_id || refundForm.errors.reason}</p>}
                            <button disabled={refundForm.processing} className="rounded-full bg-[#3A091A] px-5 py-3 text-sm font-semibold text-white disabled:opacity-50">{refundForm.processing ? 'Submitting…' : 'Submit refund request'}</button>
                        </form>
                    </section>}
                    <p className="mt-6 text-center text-xs text-[#806D70]">Quotation {order.quote_reference} · Delivery preference: {order.delivery_method}</p>
                    <Link href="/dashboard" className="mt-6 inline-flex w-full items-center justify-center rounded-full bg-[#3A091A] px-5 py-3 font-semibold text-white hover:bg-[#4A1525]"><ReceiptText size={17} className="mr-2"/> View my dashboard</Link>
                </div>
            </div>
        </div>
    </>;
}
