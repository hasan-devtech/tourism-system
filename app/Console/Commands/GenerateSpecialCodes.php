<?php

namespace App\Console\Commands;

use App\Models\Flight;
use Illuminate\Console\Command;

class GenerateSpecialCodes extends Command
{

    protected $signature = 'generate:special-codes';
    protected $description = 'Generate special codes for existing flights';


    public function handle()
    {
        $flights = Flight::whereNull('special_code')->get();
        foreach ($flights as $flight) {
            $flight->special_code = Flight::generateUniqueSpecialCode();
            $flight->save();
        }
        $this->info('Special codes generated for all flights');
    }
}
