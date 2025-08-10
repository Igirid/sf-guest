<?php

namespace App\IpResolver;

interface IpResolverContract
{
    public function getIpInfo(string $ip): LocationInfo;
}
