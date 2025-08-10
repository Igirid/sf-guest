<?php

namespace App\Payment;

interface PaymentProvider
{
    public function charge(array $data): array;

    public function createPayment(PaymentInfo $paymentInfo, float $amount, string $currency): array;

    public function getPaymentInfo(string $reference, string $country): array;

    public function verifyWebhookPayload(array $data): array;

    public function refundPayment(
        float $amount,
        string $currency,
        string $country,
        string $reference,
        string $originalReference,
    ): array;
}