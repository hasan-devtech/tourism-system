<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeocodingService
{
    protected $apiKey;

    public function __construct()
    {
        $this->apiKey = env('GEOCODING_API_KEY');
    }

    public function getCoordinatesFromAddress($address)
    {
        return Cache::remember("geocode.address.{$address}", 60 * 60, function () use ($address) {
            try {
                $response = Http::get("https://geocode.maps.co/search", [
                    'q' => $address,
                    'api_key' => $this->apiKey
                ]);
                if ($response->successful()) {
                    $data = $response->json();
                    return [
                        'lat' => $data[0]['lat'],
                        'lon' => $data[0]['lon']
                    ];
                }
                Log::error('Geocoding API request failed for address: ' . $address);
                return null;
            } catch (\Exception $e) {
                Log::error('Geocoding API request encountered an exception for address: ' . $address);
                return null;
            }
        });
    }
}
