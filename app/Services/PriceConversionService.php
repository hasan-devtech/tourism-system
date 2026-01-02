<?php

namespace App\Services;

use App\Models\ExchangeRate;
use Illuminate\Support\Facades\Http;

class PriceConversionService
{
    public function convertPrice($price, $currency)
    {
        $rate = ExchangeRate::where('currency', $currency)->first()->rate ?? 1;
        return round($price * $rate, 2);
    }
}

