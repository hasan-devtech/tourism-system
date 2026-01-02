<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Country;
use App\Models\City;
use App\Models\Address;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class CountriesCitiesAddressesSeeder extends Seeder
{
    public function run()
    {
        // Load JSON data
        $json = File::get(database_path('seeders/countries_cities_addresses.json'));
        $data = json_decode($json, true);

        foreach ($data['countries'] as $countryData) {
            // Create Country
            $country = Country::create([
                'name' => $countryData['name'],
                "url_name"=>Str::slug( $countryData['name'],"-")
            ]);

            foreach ($countryData['cities'] as $cityData) {
                // Create City
                $city = $country->cities()->create([
                    'name' => $cityData['name'],
                    "url_name"=>Str::slug( $cityData['name'],"-")
                ]);
            }
        }
    }
}
