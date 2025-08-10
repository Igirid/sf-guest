<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CurrencyRate extends Model
{

    public const BASE_CURRENCY = 'USD';

    protected $table = 'currency_rates';

    protected $fillable = [
        'base_currency',
        'target_currency',
        'rate',
    ];

    public $timestamps = false;

    /**
     * Say base currency is USD and target currency is NGN
     * 1 USD = 500 NGN
     * So to conver 1000 NGN to USD
     * 1000 NGN / 500 NGN = 2 USD
     */
    public static function getRate($targetCurrency, $baseCurrency = self::BASE_CURRENCY): float
    {
        $rate = CurrencyRate::where([
                'base_currency' => $baseCurrency,
                'target_currency' => $targetCurrency,
            ])
            ->firstOrFail();
        return $rate->rate;
    }
}
