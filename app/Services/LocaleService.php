<?php

namespace App\Services;

use App\Models\CurrencyRate;

class LocaleService
{
    private $currenciesMap = [];

    public function __construct()
    {
        $currenciesPath = resource_path('json/currencies.json');
        if (file_exists($currenciesPath)) {
            $this->currenciesMap = json_decode(file_get_contents($currenciesPath), true);
        }
    }

    public function getCountryCurrency(string $countryCode): string
    {
        return $this->currenciesMap[$countryCode] ?? 'NGN';
    }

    public function getCountries(): array
    {
        return array_keys($this->currenciesMap);
    }

    public function convertCurrencyFromTo(string $from, string $to, float $amount): float
    {
        if ($from === $to) {
            return $amount;
        }

        if ($from === CurrencyRate::BASE_CURRENCY) {
            $rate = CurrencyRate::getRate($to);
            return $amount * $rate;
        } elseif ($to === CurrencyRate::BASE_CURRENCY) {
            $rate = CurrencyRate::getRate($from);
            return $amount / $rate;
        } else {
            $baseToFrom = CurrencyRate::getRate($from);
            $baseToTo = CurrencyRate::getRate($to);
            return ($amount / $baseToFrom) * $baseToTo;
        }
    }
}