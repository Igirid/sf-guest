<?php

namespace App\IpResolver;

class IPLocationProviderFactory
{
    private const PROVIDERS = [
        IPLocationProviders::IP2Location->value => IP2LocationService::class
    ];

    public static function getProvider(IPLocationProviders $provider): IpResolverContract
    {
        if (!array_key_exists($provider->value, self::PROVIDERS)) {
            throw new \InvalidArgumentException('Invalid IP Location provider');
        }

        $providerClass = self::PROVIDERS[$provider];

        return new $providerClass();
    }
}