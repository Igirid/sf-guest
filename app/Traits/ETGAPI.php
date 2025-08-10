<?php

namespace App\Traits;

use Exception;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

trait ETGAPI
{
    public function post($url, $body, $timeout = 60)
    {
        $response = Http::withBasicAuth(config('egt.b2b.key_id'), config('egt.b2b.api_key'))
            ->withHeaders([
                // 'content-type' => 'application/json',
            ])
            ->timeout($timeout)
            ->post(
                $url,
                $body
            );
        if ($response->failed()) {
            logger($response->json());
            // throw new Exception(
            //     $response->json('error') ?? $response->getReasonPhrase(),
            //     $response->getStatusCode()
            // );
        }
        return $response->json();
    }
    public function get($url)
    {
        $response = Http::withBasicAuth(config('egt.b2b.key_id'), config('egt.b2b.api_key'))
            ->withHeaders([
                'Content-type' => 'application/json',
            ])
            ->timeout(60)
            ->get(
                $url,
            );
        if ($response->failed()) {
            throw new Exception(
                $response->json('error') ?? $response->getReasonPhrase(),
                $response->getStatusCode()
            );
        }
        return $response->json();
    }
}
