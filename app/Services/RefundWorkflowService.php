<?php

namespace App\\Services;

use App\\Models\\Payment;
use App\\Models\\Refund;
use App\\Models\\RefundEvent;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Validation\\ValidationException;
use InvalidArgumentException;

class RefundWorkflowService
{
    public function request(Payment $payment, string $amount, string $reason, int $userId): Refund
    {
        return DB::transaction(function () use ($payment, $amount, $reason, $userId): Refund {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($lockedPayment->status !== Payment::STATUS_SUCCESSFUL) {
                throw ValidationException::withMessages(['payment' => 'Only successful payments can be refunded.']);
            }

            $requested = $this->minorUnits($amount);
            $reserved = $lockedPayment->refunds()
                ->whereIn('status', [
                    Refund::STATUS_PENDING,
                    Refund::STATUS_APPROVED,
                    Refund::STATUS_PROCESSING,
                    Refund::STATUS_SUCCESSFUL,
                ])
                ->get()
                ->sum(fn (Refund $refund): int => $this->minorUnits((string) $refund->amount));
            $paid = $this->minorUnits((string) $lockedPayment->amount);

            if ($requested < 1 || $requested > $paid - $reserved) {
                throw ValidationException::withMessages([
                    'amount' => 'The requested refund exceeds the payment amount still available for refund.',
                ]);
            }

            $refund = $lockedPayment->refunds()->create([
                'reference' => app(RefundReferenceGenerator::class)->generate(),
                'amount' => $this->decimal($requested),
                'status' => Refund::STATUS_PENDING,
                'reason' => $reason,
                'initiated_at' => now(),
            ]);

            $this->event($refund, $userId, 'requested', null, Refund::STATUS_PENDING, $reason);

            return $refund;
        });
    }

    public function transition(Refund $refund, string $action, int $userId, ?string $providerReference = null, ?string $notes = null): Refund
    {
        return DB::transaction(function () use ($refund, $action, $userId, $providerReference, $notes): Refund {
            $lockedRefund = Refund::query()->lockForUpdate()->findOrFail($refund->id);
            $from = $lockedRefund->status;

            $next = match ($action) {
                'approve' => Refund::STATUS_APPROVED,
                'process' => Refund::STATUS_PROCESSING,
                'complete' => Refund::STATUS_SUCCESSFUL,
                'fail' => Refund::STATUS_FAILED,
                default => throw new InvalidArgumentException('Unsupported refund action.'),
            };

            $allowed = match ($action) {
                'approve' => [Refund::STATUS_PENDING],
                'process' => [Refund::STATUS_APPROVED],
                'complete', 'fail' => [Refund::STATUS_PROCESSING],
                default => [],
            };

            if (! in_array($from, $allowed, true)) {
                throw ValidationException::withMessages(['refund' => 'This refund cannot make that transition.']);
            }

            if ($action === 'complete' && (blank($providerReference) || blank($notes))) {
                throw ValidationException::withMessages([
                    'provider_reference' => 'A provider refund reference and verification note are required before marking a refund successful.',
                ]);
            }

            if ($action === 'complete') {
                $lockedRefund->provider_reference = $providerReference;
                $lockedRefund->completed_at = now();
            }

            if ($action === 'fail') {
                $lockedRefund->failure_reason = $notes;
            }

            $lockedRefund->status = $next;
            $lockedRefund->save();

            $this->event(
                $lockedRefund,
                $userId,
                $action,
                $from,
                $next,
                $notes,
                $providerReference,
            );

            return $lockedRefund->refresh();
        });
    }

    private function event(Refund $refund, int $userId, string $event, ?string $from, string $to, ?string $notes, ?string $providerReference = null): void
    {
        RefundEvent::query()->create([
            'refund_id' => $refund->id,
            'user_id' => $userId,
            'event' => $event,
            'from_status' => $from,
            'to_status' => $to,
            'amount' => $refund->amount,
            'notes' => $notes,
            'metadata' => $providerReference ? ['provider_reference' => $providerReference] : null,
        ]);
    }

    private function minorUnits(string $amount): int
    {
        if (! preg_match('/^(\\d+)(?:\\.(\\d{1,2}))?$/', $amount, $matches)) {
            throw new InvalidArgumentException('Refund amounts must be non-negative values with at most two decimal places.');
        }

        return ((int) $matches[1] * 100) + (int) str_pad($matches[2] ?? '', 2, '0');
    }

    private function decimal(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}