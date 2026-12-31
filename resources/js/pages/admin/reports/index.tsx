import { Head } from '@inertiajs/react';
import { Download, Printer } from 'lucide-react';

type CountRow = { count: number; status?: string; service?: string; language_pair?: string };
type FinancialRow = {
    currency: string; symbol: string; orders_count: number;
    order_value_minor: string; successful_payments_minor: string;
    successful_refunds_minor: string; net_collected_minor: string;
    outstanding_balance_minor: string;
};
type PaymentRow = { currency: string; method: string; count: number; amount: string };
type Report = {
    financialByCurrency: FinancialRow[];
    paymentsByMethod: PaymentRow[];
    ordersByStatus: CountRow[];
    quoteRequestsByStatus: CountRow[];
    serviceDemand: CountRow[];
    languagePairs: CountRow[];
    metrics: {
        orders: number; successfulPayments: number; successfulRefunds: number;
        quoteRequests: number; quotesCreated: number; acceptedQuotes: number;
        activeCustomers: number;
    };
};
type Props = { filters: { from: string; to: string }; report: Report };

const money = (symbol: string, amount: string) =>
    symbol + ' ' + Number(amount).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });

function Section({ title, children, exportType, filters }: {
    title: string; children: React.ReactNode; exportType: string; filters: Props['filters'];
}) {
    const params = new URLSearchParams({ from: filters.from, to: filters.to, type: exportType });
    return (
        <section className="rounded-2xl border border-[#3A091A]/10 bg-white p-5 shadow-sm">
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <h2 className="font-serif text-xl text-[#3A091A]">{title}</h2>
                <a href={'/admin/reports/export?' + params.toString()} className="inline-flex items-center gap-2 rounded-full border border-[#3A091A]/15 px-3 py-2 text-xs font-semibold text-[#3A091A] hover:bg-[#FAF6F0]">
                    <Download className="size-4" /> Export CSV / Excel
                </a>
            </div>
            {children}
        </section>
    );
}

function CountTable({ rows, label }: { rows: CountRow[]; label: string }) {
    if (!rows.length) return <p className="text-sm text-[#705B60]">No records in this period.</p>;
    return (
        <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
                <thead className="text-xs uppercase tracking-wide text-[#705B60]">
                    <tr><th className="pb-3">{label}</th><th className="pb-3 text-right">Count</th></tr>
                </thead>
                <tbody>
                    {rows.map((row) => {
                        const name = row.status ?? row.service ?? row.language_pair ?? 'Other';
                        return <tr key={name} className="border-t border-[#3A091A]/10">
                            <td className="py-3 text-[#3A091A]">{name}</td>
                            <td className="py-3 text-right font-semibold tabular-nums">{row.count.toLocaleString()}</td>
                        </tr>;
                    })}
                </tbody>
            </table>
        </div>
    );
}

export default function AdminReports({ filters, report }: Props) {
    const metrics = [
        ['Orders created', report.metrics.orders],
        ['Successful payments', report.metrics.successfulPayments],
        ['Successful refunds', report.metrics.successfulRefunds],
        ['Quote requests', report.metrics.quoteRequests],
        ['Quotes created', report.metrics.quotesCreated],
        ['Quotes accepted', report.metrics.acceptedQuotes],
        ['Active requesting customers', report.metrics.activeCustomers],
    ] as const;

    return (
        <>
            <Head title="Reports · Apoint" />
            <div className="min-h-screen bg-[#FAF6F0] px-5 py-8 text-[#3A091A] sm:px-8">
                <main className="mx-auto max-w-7xl">
                    <a href="/admin" className="text-sm font-semibold text-[#8D5965] hover:underline">← Admin dashboard</a>
                    <div className="mt-5 flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <p className="text-xs font-semibold tracking-[.22em] text-[#A76D78]">BUSINESS INTELLIGENCE</p>
                            <h1 className="mt-2 font-serif text-4xl">Reports</h1>
                            <p className="mt-2 max-w-2xl text-sm leading-6 text-[#705B60]">
                                Financial and operational performance. Monetary figures are grouped by currency and never added across currencies.
                            </p>
                        </div>
                        <button type="button" onClick={() => window.print()} className="inline-flex items-center gap-2 rounded-full border border-[#3A091A]/15 bg-white px-4 py-2.5 text-sm font-semibold hover:bg-[#FAF6F0]">
                            <Printer className="size-4" /> Print / Save PDF
                        </button>
                    </div>

                    <form action="/admin/reports" method="get" className="mt-7 flex flex-wrap items-end gap-3 rounded-2xl border border-[#3A091A]/10 bg-white p-4">
                        <label className="grid gap-1 text-xs font-semibold text-[#705B60]">From
                            <input type="date" name="from" defaultValue={filters.from} className="rounded-lg border border-[#3A091A]/15 px-3 py-2 text-sm text-[#3A091A]" />
                        </label>
                        <label className="grid gap-1 text-xs font-semibold text-[#705B60]">To
                            <input type="date" name="to" defaultValue={filters.to} className="rounded-lg border border-[#3A091A]/15 px-3 py-2 text-sm text-[#3A091A]" />
                        </label>
                        <button type="submit" className="rounded-full bg-[#3A091A] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#4A1525]">Apply filters</button>
                    </form>

                    <div className="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        {metrics.map(([label, value]) => (
                            <article key={label} className="rounded-2xl border border-[#3A091A]/10 bg-white p-5">
                                <p className="text-sm text-[#705B60]">{label}</p>
                                <p className="mt-2 font-serif text-3xl tabular-nums">{value.toLocaleString()}</p>
                            </article>
                        ))}
                    </div>

                    <div className="mt-6 grid gap-5 lg:grid-cols-2">
                        <Section title="Financial performance by currency" exportType="financial" filters={filters}>
                            {!report.financialByCurrency.length ? <p className="text-sm text-[#705B60]">No financial activity in this period.</p> : (
                                <div className="overflow-x-auto">
                                    <table className="w-full min-w-[620px] text-left text-sm">
                                        <thead className="text-xs uppercase tracking-wide text-[#705B60]">
                                            <tr><th className="pb-3">Currency</th><th className="pb-3 text-right">Order value</th><th className="pb-3 text-right">Collected</th><th className="pb-3 text-right">Refunded</th><th className="pb-3 text-right">Net collected</th><th className="pb-3 text-right">Outstanding</th></tr>
                                        </thead>
                                        <tbody>{report.financialByCurrency.map((row) => (
                                            <tr key={row.currency} className="border-t border-[#3A091A]/10">
                                                <td className="py-3 font-semibold">{row.currency}</td>
                                                <td className="py-3 text-right tabular-nums">{money(row.symbol, row.order_value_minor)}</td>
                                                <td className="py-3 text-right tabular-nums">{money(row.symbol, row.successful_payments_minor)}</td>
                                                <td className="py-3 text-right tabular-nums">{money(row.symbol, row.successful_refunds_minor)}</td>
                                                <td className="py-3 text-right font-semibold tabular-nums">{money(row.symbol, row.net_collected_minor)}</td>
                                                <td className="py-3 text-right tabular-nums">{money(row.symbol, row.outstanding_balance_minor)}</td>
                                            </tr>
                                        ))}</tbody>
                                    </table>
                                </div>
                            )}
                        </Section>
                        <Section title="Payments by provider / method" exportType="payments" filters={filters}>
                            {!report.paymentsByMethod.length ? <p className="text-sm text-[#705B60]">No successful payments in this period.</p> : (
                                <div className="overflow-x-auto">
                                    <table className="w-full text-left text-sm">
                                        <thead className="text-xs uppercase tracking-wide text-[#705B60]"><tr><th className="pb-3">Currency</th><th className="pb-3">Method</th><th className="pb-3 text-right">Count</th><th className="pb-3 text-right">Amount</th></tr></thead>
                                        <tbody>{report.paymentsByMethod.map((row) => (
                                            <tr key={row.currency + '-' + row.method} className="border-t border-[#3A091A]/10">
                                                <td className="py-3">{row.currency}</td><td className="py-3">{row.method}</td>
                                                <td className="py-3 text-right tabular-nums">{row.count}</td><td className="py-3 text-right font-semibold tabular-nums">{row.amount}</td>
                                            </tr>
                                        ))}</tbody>
                                    </table>
                                </div>
                            )}
                        </Section>
                        <Section title="Orders by status" exportType="orders" filters={filters}><CountTable rows={report.ordersByStatus} label="Order status" /></Section>
                        <Section title="Quote requests by status" exportType="quotes" filters={filters}><CountTable rows={report.quoteRequestsByStatus} label="Request status" /></Section>
                        <Section title="Demand by translation service" exportType="services" filters={filters}><CountTable rows={report.serviceDemand} label="Service" /></Section>
                        <Section title="Language-pair demand" exportType="languages" filters={filters}><CountTable rows={report.languagePairs} label="Language pair" /></Section>
                    </div>
                    <p className="mt-6 text-xs text-[#705B60] print:hidden">
                        CSV exports open in Excel and other spreadsheet tools. Use Print / Save PDF for a date-filtered PDF copy.
                    </p>
                </main>
            </div>
        </>
    );
}
