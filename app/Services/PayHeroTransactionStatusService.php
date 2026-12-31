<?php

namespace App\Services;

use App\Models\Payment;
use InvalidArgumentException;

class PayHeroTransactionStatusService
{
    public function __construct(
        private readonly PayHeroApiClient $apiClient
    ) {}

    public function verifySuccessfulCallback(Payment $payment, string $receiptNumber): array
    {
        $this->assertPayHeroPayment($payment);

        if ($payment->status !== Payment::STATUS_PENDING) {
            throw new InvalidArgumentException(
                'Only pending payments can be verified from a successful callback.'
            );
        }

        if (trim($receiptNumber) === '') {
            throw new InvalidArgumentException('A provider receipt is required.');
        }

        $transaction = $this->lookup($payment);

        if (strtoupper((string) ($transaction['status'] ?? '')) !== 'SUCCESS') {
            throw new InvalidArgumentException(
                'PayHero has not independently confirmed a successful payment.'
            );
        }

        $verifiedReceipt = $transaction['provider_reference']
            ?? $transaction['third_party_reference']
            ?? null;

        if (! is_string($verifiedReceipt) || $verifiedReceipt !== $receiptNumber) {
            throw new InvalidArgumentException(
                'The PayHero verified receipt does not match the callback receipt.'
            );
        }

        return $transaction;
    }

    public function verifyFailedCallback(Payment $payment): array
    {
        $this->assertPayHeroPayment($payment);

        if ($payment->status !== Payment::STATUS_PENDING) {
            throw new InvalidArgumentException(
                'Only pending payments can be verified from a failed callback.'
            );
        }

        $transaction = $this->lookup($payment);

        if (strtoupper((string) ($transaction['status'] ?? '')) !== 'FAILED') {
            throw new InvalidArgumentException(
                'PayHero has not independently confirmed a failed payment.'
            );
        }

        return $transaction;
    }

    public function verifyLateSuccess(Payment $payment): array
    {
        $this->assertPayHeroPayment($payment);

        if ($payment->status !== Payment::STATUS_FAILED) {
            throw new InvalidArgumentException(
                'Only failed payments can undergo late-success verification.'
            );
        }

        $transaction = $this->lookup($payment);

        if (strtoupper((string) ($transaction['status'] ?? '')) !== 'SUCCESS') {
            throw new InvalidArgumentException(
                'PayHero has not independently confirmed a successful payment.'
            );
        }

        $receipt = $transaction['provider_reference']
            ?? $transaction['third_party_reference']
            ?? null;

        if (! is_string($receipt) || $receipt === '') {
            throw new InvalidArgumentException(
                'The verified PayHero transaction is missing its provider receipt.'
            );
        }

        return $transaction;
    }

    private function lookup(Payment $payment): array
    {
        $reference = $payment->provider_transaction_reference;

        if (! is_string($reference) || $reference === '') {
            throw new InvalidArgumentException(
                'The payment is missing its PayHero transaction reference.'
            );
        }

        $response = $this->apiClient->getTransactionStatus($reference);

        if (($response['success'] ?? false) !== true) {
            throw new InvalidArgumentException(
                'PayHero did not confirm the transaction status lookup.'
            );
        }

        if (($response['reference'] ?? null) !== $reference) {
            throw new InvalidArgumentException(
                'The PayHero transaction reference does not match the payment.'
            );
        }

        // Some PayHero status responses omit amount; when supplied, it must match.
        $verifiedAmount = $response['amount'] ?? $response['Amount'] ?? null;

        if ($verifiedAmount !== null && (! is_numeric($verifiedAmount) || (float) $verifiedAmount !== (float) $payment->amount)) {
            throw new InvalidArgumentException(
                'The PayHero transaction amount does not match the payment.'
            );
        }

        $checkoutRequestId = $response['CheckoutRequestID'] ?? null;

        // PayHero documents this field as potentially empty in status lookups.
        if (
            is_string($checkoutRequestId) &&
            $checkoutRequestId !== '' &&
            $checkoutRequestId !== $payment->provider_checkout_request_id
        ) {
            throw new InvalidArgumentException(
                'The PayHero checkout request ID does not match the payment.'
            );
        }

        return $response;
    }

    private function assertPayHeroPayment(Payment $payment): void
    {
        if (
            $payment->provider !== 'payhero' ||
            $payment->payment_method !== 'mpesa'
        ) {
            throw new InvalidArgumentException(
                'Only PayHero M-Pesa payments can be verified.'
            );
        }
    }
}
