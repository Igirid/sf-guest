<?php

namespace App\IpResolver;

use Illuminate\Support\Facades\Http;

class IP2LocationService implements IpResolverContract
{
    public function getIpInfo(string $ip): LocationInfo
    {
        $key = config('services.ip2location.key');
        $url = "https://api.ip2location.io/?key=$key&ip=$ip";
        $response = Http::get($url);
        $data = $response->throw()->json();

        return new LocationInfo(
            countryName: $data['country_name'],
            countryCode: $data['country_code'],
            cityName: $data['city_name']
        );
    }
}