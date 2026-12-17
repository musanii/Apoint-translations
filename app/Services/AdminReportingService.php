<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Quote;
use App\Models\QuoteRequest;
use App\Models\Refund;
use Carbon\CarbonImmutable;

class AdminReportingService
{
    /**
     * Build reporting datasets without combining monetary values from different currencies.
     *
     * @return array<string, mixed>
     */
    public function build(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $financial = [];
        $ordersByStatus = [];
        $paymentsByMethod = [];
        $serviceDemand = [];
        $quoteRequestsByStatus = [];
        $languagePairs = [];

        $orders = Order::query()
            ->with([
                'currency',
                'payments' => fn ($query) => $query->where('status', Payment::STATUS_SUCCESSFUL),
            ])
            ->whereBetween('created_at', [$from, $to])
            ->get();

        foreach ($orders as $order) {
            $currency = $order->currency;
            $code = $currency?->code ?? 'KES';
            $financial[$code] ??= $this->emptyFinancialRow(
                $code,
                $currency?->symbol ?? $code,
            );

            $orderTotal = $this->toMinorUnits((string) $order->total);
            $paidTotal = $order->payments->sum(
                fn (Payment $payment): int => $this->toMinorUnits((string) $payment->amount),
            );

            $financial[$code]['orders_count']++;
            $financial[$code]['order_value_minor'] += $orderTotal;
            $financial[$code]['outstanding_balance_minor'] += max($orderTotal - $paidTotal, 0);

            $status = (string) $order->status;
            $ordersByStatus[$status] = ($ordersByStatus[$status] ?? 0) + 1;
        }

        $payments = Payment::query()
            ->with('currency')
            ->where('status', Payment::STATUS_SUCCESSFUL)
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$from, $to])
            ->get();

        foreach ($payments as $payment) {
            $currency = $payment->currency;
            $code = $currency?->code ?? 'KES';
            $financial[$code] ??= $this->emptyFinancialRow(
                $code,
                $currency?->symbol ?? $code,
            );

            $amount = $this->toMinorUnits((string) $payment->amount);
            $financial[$code]['successful_payments_minor'] += $amount;

            $method = $payment->payment_method ?: $payment->provider ?: 'unknown';
            $key = $code.'|'.$method;
            $paymentsByMethod[$key] ??= [
                'currency' => $code,
                'method' => $method,
                'count' => 0,
                'amount_minor' => 0,
            ];
            $paymentsByMethod[$key]['count']++;
            $paymentsByMethod[$key]['amount_minor'] += $amount;
        }

        $refunds = Refund::query()
            ->with('payment.currency')
            ->where('status', Refund::STATUS_SUCCESSFUL)
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$from, $to])
            ->get();

        foreach ($refunds as $refund) {
            $currency = $refund->payment?->currency;
            $code = $currency?->code ?? 'KES';
            $financial[$code] ??= $this->emptyFinancialRow(
                $code,
                $currency?->symbol ?? $code,
            );
            $financial[$code]['successful_refunds_minor'] += $this->toMinorUnits(
                (string) $refund->amount,
            );
        }

        $requests = QuoteRequest::query()
            ->with(['service', 'sourceLanguage', 'targetLanguage'])
            ->whereBetween('created_at', [$from, $to])
            ->get();

        foreach ($requests as $request) {
            $status = (string) $request->status;
            $quoteRequestsByStatus[$status] = ($quoteRequestsByStatus[$status] ?? 0) + 1;

            $service = $request->service?->name ?? 'Unassigned';
            $serviceDemand[$service] = ($serviceDemand[$service] ?? 0) + 1;

            $source = $request->sourceLanguage?->name ?? 'Unspecified';
            $target = $request->targetLanguage?->name ?? 'Unspecified';
            $pair = $source.' → '.$target;
            $languagePairs[$pair] = ($languagePairs[$pair] ?? 0) + 1;
        }

        $acceptedQuotes = Quote::query()
            ->where('status', Quote::STATUS_ACCEPTED)
            ->whereNotNull('accepted_at')
            ->whereBetween('accepted_at', [$from, $to])
            ->count();

        $quoteCount = Quote::query()
            ->whereBetween('created_at', [$from, $to])
            ->count();

        $financialRows = collect($financial)
            ->map(function (array $row): array {
                $row['net_collected_minor'] = $row['successful_payments_minor']
                    - $row['successful_refunds_minor'];

                foreach ([
                    'order_value_minor',
                    'successful_payments_minor',
                    'successful_refunds_minor',
                    'net_collected_minor',
                    'outstanding_balance_minor',
                ] as $field) {
                    $row[$field] = $this->fromMinorUnits($row[$field]);
                }

                return $row;
            })
            ->sortKeys()
            ->values()
            ->all();

        $methodRows = collect($paymentsByMethod)
            ->map(function (array $row): array {
                $row['amount'] = $this->fromMinorUnits($row['amount_minor']);
                unset($row['amount_minor']);

                return $row;
            })
            ->sortBy(['currency', 'method'])
            ->values()
            ->all();

        return [
            'financialByCurrency' => $financialRows,
            'paymentsByMethod' => $methodRows,
            'ordersByStatus' => $this->countRows($ordersByStatus, 'status'),
            'quoteRequestsByStatus' => $this->countRows($quoteRequestsByStatus, 'status'),
            'serviceDemand' => $this->countRows($serviceDemand, 'service'),
            'languagePairs' => $this->countRows($languagePairs, 'language_pair'),
            'metrics' => [
                'orders' => $orders->count(),
                'successfulPayments' => $payments->count(),
                'successfulRefunds' => $refunds->count(),
                'quoteRequests' => $requests->count(),
                'quotesCreated' => $quoteCount,
                'acceptedQuotes' => $acceptedQuotes,
                'activeCustomers' => $requests->pluck('user_id')->unique()->count(),
            ],
        ];
    }

    /**
     * @return array<string, int|string>
     */
    private function emptyFinancialRow(string $code, string $symbol): array
    {
        return [
            'currency' => $code,
            'symbol' => $symbol,
            'orders_count' => 0,
            'order_value_minor' => 0,
            'successful_payments_minor' => 0,
            'successful_refunds_minor' => 0,
            'net_collected_minor' => 0,
            'outstanding_balance_minor' => 0,
        ];
    }

    private function toMinorUnits(string $amount): int
    {
        $amount = trim($amount);
        $negative = str_starts_with($amount, '-');
        $amount = ltrim($amount, '-');
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');
        $minor = ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');

        return $negative ? -$minor : $minor;
    }

    private function fromMinorUnits(int $amount): string
    {
        $sign = $amount < 0 ? '-' : '';
        $amount = abs($amount);

        return $sign.intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array<string, int>  $counts
     * @return list<array<string, int|string>>
     */
    private function countRows(array $counts, string $label): array
    {
        $rows = [];

        foreach ($counts as $name => $count) {
            $rows[] = [$label => $name, 'count' => $count];
        }

        usort($rows, fn (array $left, array $right): int => $right['count'] <=> $left['count']);

        return $rows;
    }
}
