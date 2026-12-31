<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminReportingService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, AdminReportingService $reports): Response
    {
        [$from, $to] = $this->dateRange($request);

        return Inertia::render('admin/reports/index', [
            'filters' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'report' => $reports->build($from, $to),
        ]);
    }

    public function export(Request $request, AdminReportingService $reports): StreamedResponse
    {
        [$from, $to] = $this->dateRange($request);
        $data = $reports->build($from, $to);
        $type = $request->validate([
            'type' => ['required', 'in:financial,payments,orders,quotes,services,languages'],
        ])['type'];

        [$headers, $rows] = match ($type) {
            'financial' => [
                ['Currency', 'Orders', 'Order value', 'Successful payments', 'Successful refunds', 'Net collected', 'Outstanding balance'],
                array_map(fn (array $row): array => [
                    $row['currency'], $row['orders_count'], $row['order_value_minor'],
                    $row['successful_payments_minor'], $row['successful_refunds_minor'],
                    $row['net_collected_minor'], $row['outstanding_balance_minor'],
                ], $data['financialByCurrency']),
            ],
            'payments' => [
                ['Currency', 'Payment method/provider', 'Transactions', 'Amount'],
                array_map(fn (array $row): array => [
                    $row['currency'], $row['method'], $row['count'], $row['amount'],
                ], $data['paymentsByMethod']),
            ],
            'orders' => [
                ['Order status', 'Orders'],
                array_map(fn (array $row): array => [$row['status'], $row['count']], $data['ordersByStatus']),
            ],
            'quotes' => [
                ['Quote request status', 'Requests'],
                array_map(fn (array $row): array => [$row['status'], $row['count']], $data['quoteRequestsByStatus']),
            ],
            'services' => [
                ['Service', 'Quote requests'],
                array_map(fn (array $row): array => [$row['service'], $row['count']], $data['serviceDemand']),
            ],
            'languages' => [
                ['Language pair', 'Quote requests'],
                array_map(fn (array $row): array => [$row['language_pair'], $row['count']], $data['languagePairs']),
            ],
        };

        $filename = sprintf('apoint-%s-%s-to-%s.csv', $type, $from->toDateString(), $to->toDateString());

        return response()->streamDownload(function () use ($headers, $rows): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                return;
            }

            fputcsv($output, $headers);

            foreach ($rows as $row) {
                fputcsv($output, array_map($this->safeCsvCell(...), $row));
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** @return array{CarbonImmutable, CarbonImmutable} */
    private function dateRange(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $toDate = $validated['to'] ?? now()->toDateString();
        $fromDate = $validated['from'] ?? CarbonImmutable::parse($toDate)->subDays(29)->toDateString();
        $from = CarbonImmutable::parse($fromDate)->startOfDay();
        $to = CarbonImmutable::parse($toDate)->endOfDay();

        abort_if($from->diffInDays($to) > 366, 422, 'Report date ranges cannot exceed 366 days.');

        return [$from, $to];
    }

    private function safeCsvCell(mixed $value): string|int|float
    {
        if (is_string($value) && preg_match('/^\s*[=+\-@]/u', $value) === 1) {
            return "'".$value;
        }

        if (is_int($value) || is_float($value)) {
            return $value;
        }

        return $value === null ? '' : (string) $value;
    }
}
