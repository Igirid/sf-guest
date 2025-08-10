<?php

namespace App\IpResolver;

class LocationInfo
{
    public function __construct(
        public readonly string $countryName,
        public readonly string $countryCode,
        public readonly string $cityName
    )
    { }
}