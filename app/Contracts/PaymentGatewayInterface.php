<?php

namespace App\Contracts;

interface PaymentGatewayInterface
{
    /**
     * Create an order/transaction on the gateway.
     */
    public function createOrder(float $amount, string $currency, array $metadata = []): array;

    /**
     * Verify a payment signature/webhook from the gateway.
     */
    public function verifyPayment(string $transactionId, array $payload): bool;

    /**
     * Process a refund back to the original payment source.
     */
    public function refund(string $transactionId, float $amount, string $reason): array;
}
