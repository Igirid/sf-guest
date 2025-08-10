<?php

namespace App\Payment;

class PaymentProviderFactory
{
    private const PROVIDERS = [
        PaymentProviderEnum::OPAY->value => OpayPaymentProvider::class,
        PaymentProviderEnum::PAYSTACK->value => PaystackPaymentProvider::class,
    ];

    public static function getProvider(string $provider): PaymentProvider
    {
        if (!array_key_exists($provider, self::PROVIDERS)) {
            throw new \InvalidArgumentException('Invalid payment provider');
        }

        $providerClass = self::PROVIDERS[$provider];

        return new $providerClass();
    }
}