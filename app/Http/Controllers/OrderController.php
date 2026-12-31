<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\RefundWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function show(Request $request, Order $order): Response
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        $order->load([
            'currency:id,code,symbol',
            'quote.currency:id,code,symbol',
            'quote.quoteRequest.service:id,name',
            'payments' => fn ($query) => $query->latest()->limit(1),
            'deliveryDocuments' => fn ($query) => $query->latest(),
        ]);

        $latestPayment = $order->payments->first();
        $successfulPayments = $order->payments()->where('status', Payment::STATUS_SUCCESSFUL)->get(['id', 'reference', 'amount']);
        $payHeroConfigured = filled(config('services.payhero.username'))
            && filled(config('services.payhero.password'))
            && filled(config('services.payhero.callback_url'))
            && filled(config('services.payhero.channel_id'));

        $canPayOnline = $darajaConfigured
            && $order->currency->code === 'KES'
            && floor((float) $order->total) === (float) $order->total
            && $order->status === Order::STATUS_PENDING_PAYMENT
            && in_array($order->payment_status, [Order::PAYMENT_STATUS_UNPAID, Order::PAYMENT_STATUS_FAILED, Order::PAYMENT_STATUS_PENDING], true);

        return Inertia::render('orders/show', [
            'order' => [
                'id' => $order->id,
                'reference' => $order->reference,
                'status' => $order->status,
                'payment_status' => $order->payment_status,
                'subtotal' => $order->subtotal,
                'express_fee' => $order->express_fee,
                'certification_fee' => $order->certification_fee,
                'courier_fee' => $order->courier_fee,
                'total' => $order->total,
                'delivery_method' => $order->delivery_method,
                'delivery_status' => $order->delivery_status,
                'courier_name' => $order->courier_name,
                'tracking_number' => $order->tracking_number,
                'dispatched_at' => $order->dispatched_at?->toIso8601String(),
                'delivered_at' => $order->delivered_at?->toIso8601String(),
                'delivery_notes' => $order->delivery_notes,
                'currency' => $order->currency,
                'service' => $order->quote->quoteRequest->service->name,
                'quote_reference' => $order->quote->reference,
                'delivery_documents' => $order->deliveryDocuments->map(fn ($document): array => [
                    'id' => $document->id,
                    'original_name' => $document->original_name,
                    'mime_type' => $document->mime_type,
                    'size' => $document->size,
                    'created_at' => $document->created_at?->toIso8601String(),
                ])->all(),
                'latest_payment' => $latestPayment ? [
                    'status' => $latestPayment->status,
                    'provider_checkout_request_id' => $latestPayment->provider_checkout_request_id,
                    'provider_initiation_started_at' => $latestPayment->provider_initiation_started_at?->toIso8601String(),
                    'failure_reason' => $latestPayment->failure_reason,
                ] : null,
            ],
            'canPayOnline' => $canPayOnline,
            'successfulPayments' => $successfulPayments,
        ]);
    }

    public function requestRefund(Request $request, Order $order, RefundWorkflowService $workflow): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'payment_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $payment = $order->payments()->whereKey($data['payment_id'])->firstOrFail();
        $workflow->request($payment, (string) $data['amount'], $data['reason'], (int) $request->user()->id);

        return back()->with('success', 'Your refund request has been submitted for review. No money has been transferred.');
    }
}