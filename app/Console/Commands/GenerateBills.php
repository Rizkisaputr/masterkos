<?php

namespace App\Console\Commands;

use App\Services\BillService;
use App\Models\Company;
use App\Enums\CompanyStatus;
use Illuminate\Console\Command;

class GenerateBills extends Command
{
    protected $signature = 'bills:generate';
    protected $description = 'Generate scheduled bills for active contracts in each company timezone';

    public function handle(BillService $billService)
    {
        $this->info('Generating bills...');
        $generated = [];
        $unresolved = [];
        Company::query()->where('status', CompanyStatus::Active)->each(function (Company $company) use ($billService, &$generated, &$unresolved) {
            $result = $billService->generateForCompany($company);
            $generated = [...$generated, ...$result['generated']];
            $unresolved = [...$unresolved, ...$result['unresolved']];
        });

        if ($unresolved) {
            $this->warn(count($unresolved).' contract(s) skipped because the billing schedule is incomplete: '.implode(', ', $unresolved));
        }

        if (empty($generated)) {
            $this->info('No new bills to generate.');
            return self::SUCCESS;
        }

        $this->info(count($generated) . ' bill(s) generated successfully.');
        return self::SUCCESS;
    }
}
