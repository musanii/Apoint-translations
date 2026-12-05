<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Refund;
use App\Models\Payment;
use App\Models\Order;
use App\Services\OrderFinancialSummary;
use App\Services\RefundWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Validation\ValidationException;

class RefundController extends Controller
{
    public function index(OrderFinancialSummary $financialSummary): Response
    {
        $refunds = Refund::query()
            ->with(['payment.order.user', 'events.user'])
            ->latest()
            ->paginate(20)
            ->through(function (Refund $refund): array {
                $payment = $refund->payment;
                $order = $payment?->order;

                return [
                    'id' => $refund->id,
                    'reference' => $refund->reference,
                    'provider_reference' => $refund->provider_reference,
                    'amount' => (string) $refund->amount,
                    'status' => $refund->status,
                    'reason' => $refund->reason,
                    'failure_reason' => $refund->failure_reason,
                    'order_reference' => $order?->reference,
                    'customer' => $order?->user?->name,
                    'payment_reference' => $payment?->reference,
                    'currency' => $order?->currency?->code ?? 'KES',
                    'events' => $refund->events->map(fn ($event): array => [
                        'event' => $event->event,
                        'from_status' => $event->from_status,
                        'to_status' => $event->to_status,
                        'notes' => $event->notes,
                        'actor' => $event->user?->name ?? 'System',
                        'created_at' => $event->created_at?->toIso8601String(),
                    ])->all(),
                ];
            });

        $orders = Order::query()
            ->with(['user', 'currency', 'payments.refunds'])
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn (Order $order): array => [
                'id' => $order->id,
                'reference' => $order->reference,
                'customer' => $order->user?->name,
                'currency' => $order->currency?->code ?? 'KES',
                'summary' => $financialSummary->forOrder($order),
            ]);

        $payments = Payment::query()
            ->with(['order.user', 'order.currency'])
            ->where('status', Payment::STATUS_SUCCESSFUL)
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn (Payment $payment): array => [
                'id' => $payment->id,
                'reference' => $payment->reference,
                'order_reference' => $payment->order?->reference,
                'customer' => $payment->order?->user?->name,
                'currency' => $payment->order?->currency?->code ?? 'KES',
                'amount' => (string) $payment->amount,
            ]);

        return Inertia::render('admin/reconciliation/index', [
            'refunds' => $refunds,
            'orders' => $orders,
            'payments' => $payments,
        ]);
    }

    public function request(Request $request, RefundWorkflowService $workflow): RedirectResponse
    {
        $data = $request->validate([
            'payment_id' => ['required', 'integer', 'exists:payments,id'],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $payment = \App\Models\Payment::query()->findOrFail($data['payment_id']);
        $workflow->request($payment, (string) $data['amount'], $data['reason'], (int) $request->user()->id);

        return back()->with('success', 'Refund request recorded for review. No money has been transferred.');
    }

    public function transition(Request $request, Refund $refund, string $action, RefundWorkflowService $workflow): RedirectResponse
    {
        $data = $request->validate([
            'provider_reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $workflow->transition(
                $refund,
                $action,
                (int) $request->user()->id,
                $data['provider_reference'] ?? null,
                $data['notes'] ?? null,
            );
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['refund' => $exception->getMessage()]);
        }

        return back()->with('success', 'Refund status updated and audit event recorded.');
    }
}