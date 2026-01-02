<?php
namespace App\Services;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Cache;
use App\Models\ExchangeRate;
use Illuminate\Support\Facades\Log;

class ExchangeRateService
{
    protected $client;
    protected $apiUrl;
    protected $apiKey;

    public function __construct(Client $client)
    {
        $this->client = $client;
        $this->apiUrl = 'https://v6.exchangerate-api.com/v6/';
        $this->apiKey = env('EXCHANGE_RATE_API_KEY'); // Retrieve API key from environment
    }

    public function getExchangeRate($fromCurrency, $toCurrency)
    {
        // Check if exchange rate is cached
        $cacheKey = "exchange_rate_{$fromCurrency}_{$toCurrency}";
        $rate = Cache::get($cacheKey);
        if ($rate) {
            return $rate;
        }
        // Fetch the exchange rate from the API
        try {
            $response = $this->client->get("{$this->apiUrl}{$this->apiKey}/pair/{$fromCurrency}/{$toCurrency}");
            $data = json_decode($response->getBody()->getContents(), true);
            if ($data['result'] === 'success' && isset($data['conversion_rate'])) {
                $exchangeRate = $data['conversion_rate'];
                // Cache the exchange rate for future use
                Cache::put($cacheKey, $exchangeRate, 86400); // Cache for 24 hours
                // Store or update the rate in the database
                ExchangeRate::updateOrCreate(
                    [
                        'from_currency' => $fromCurrency,
                        'to_currency' => $toCurrency,
                    ],
                    [
                        'rate' => $exchangeRate,
                    ]
                );
                return $exchangeRate;
            } else {
                Log::error("Exchange rate not found in API response: " . $response->getBody()->getContents());
                return null;
            }
        } catch (\Exception $e) {
            Log::error("Failed to fetch exchange rate: " . $e->getMessage());
            return null;
        }
    }

    public function convertPrice($amount, $fromCurrency, $toCurrency)
    {
        if ($fromCurrency === $toCurrency) {
            return $amount;
        }
        $exchangeRate = $this->getExchangeRate($fromCurrency, $toCurrency);
        if ($exchangeRate === null) {
            throw new \Exception("Could not fetch exchange rate");
        }
        return $amount * $exchangeRate;
    }
}
