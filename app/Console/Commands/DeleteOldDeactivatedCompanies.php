<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Company;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class DeleteOldDeactivatedCompanies extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'companies:delete-old-deactivated';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete companies that have been deactivated for more than a month';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $oneMonthAgo = Carbon::now()->subMonth();
        $companiesToDelete = Company::where('active', 0)
            ->where('updated_at', '<', $oneMonthAgo)
            ->get();

        $count = $companiesToDelete->count();

        foreach ($companiesToDelete as $company) {
            $company->delete();
        }
        Log::info("$count companies that have been deactivated for more than a month have been deleted.");
        $this->info("$count companies that have been deactivated for more than a month have been deleted.");

        return 0;
    }
}
