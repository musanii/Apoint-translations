<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;

class OrderFinancialSummary
{
    /**
     * Summarize confirmed money received and refunds for an order.
     *
     * Pending and processing refunds reserve refundable funds, but only
     * successful refunds reduce the amount actually received.
     *
     * @return array{
     *     order_total: string,
     *     gross_payments: string,
     *     completed_refunds: string,
     *     net_received: string,
     *     balance_due: string,
     *     overpayment: string,
     *     reserved_refunds: string,
     *     refundable_balance: string,
     *     successful_payment_count: int,
     *     possible_duplicate_payment: bool
     * }
     */
    public function forOrder(Order $order): array
    {
        $payments = $order->payments()
            ->with('refunds')
            ->get();

        $successfulPayments = $payments
            ->where('status', Payment::STATUS_SUCCESSFUL);

        $grossPayments = $successfulPayments->sum(
            fn (Payment $payment): int => $this->toMinorUnits((string) $payment->amount),
        );

        $completedRefunds = 0;
        $reservedRefunds = 0;
        $refundableBalance = 0;

        foreach ($successfulPayments as $payment) {
            $paymentRefunded = 0;
            $paymentReserved = 0;

            foreach ($payment->refunds as $refund) {
                if ($refund->status === Refund::STATUS_SUCCESSFUL) {
                    $paymentRefunded += $this->toMinorUnits((string) $refund->amount);
                } elseif (in_array($refund->status, [Refund::STATUS_PENDING, Refund::STATUS_APPROVED, Refund::STATUS_PROCESSING], true)) {
                    $paymentReserved += $this->toMinorUnits((string) $refund->amount);
                }
            }

            $completedRefunds += $paymentRefunded;
            $reservedRefunds += $paymentReserved;
            $refundableBalance += max(
                $this->toMinorUnits((string) $payment->amount) - $paymentRefunded - $paymentReserved,
                0,
            );
        }

        $orderTotal = $this->toMinorUnits((string) $order->total);
        $netReceived = $grossPayments - $completedRefunds;

        return [
            'order_total' => $this->fromMinorUnits($orderTotal),
            'gross_payments' => $this->fromMinorUnits($grossPayments),
            'completed_refunds' => $this->fromMinorUnits($completedRefunds),
            'net_received' => $this->fromMinorUnits($netReceived),
            'balance_due' => $this->fromMinorUnits(max($orderTotal - $netReceived, 0)),
            'overpayment' => $this->fromMinorUnits(max($netReceived - $orderTotal, 0)),
            'reserved_refunds' => $this->fromMinorUnits($reservedRefunds),
            'refundable_balance' => $this->fromMinorUnits($refundableBalance),
            'successful_payment_count' => $successfulPayments->count(),
            'possible_duplicate_payment' => $successfulPayments->count() > 1,
        ];
    }

    private function toMinorUnits(string $amount): int
    {
        if (! preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $amount, $matches)) {
            throw new \InvalidArgumentException('Financial amounts must be non-negative values with at most two decimal places.');
        }

        $whole = (int) $matches[1];
        $fraction = str_pad($matches[2] ?? '', 2, '0');

        return ($whole * 100) + (int) $fraction;
    }

    private function fromMinorUnits(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
