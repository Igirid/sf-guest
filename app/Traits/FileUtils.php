<?php

namespace App\Traits;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

trait FileUtils
{

    private const DISK = 's3';

    public function getSignedUrl(string $key, string $filePath, int $durationInMins): string
    {
        return Cache::remember($key, $durationInMins * 60, function () use ($filePath, $durationInMins) {
            $expiration = Carbon::now()->addMinutes($durationInMins);
            $signedUrl = Storage::disk(self::DISK)->temporaryUrl($filePath, $expiration);
            return $signedUrl;
        });
    }

}