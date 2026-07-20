<?php

namespace App\Console\Commands;

use App\Services\BillService;
use Illuminate\Console\Command;

class GenerateBills extends Command
{
    protected $signature = 'bills:generate';
    protected $description = 'Generate monthly bills for all active rental contracts';

    public function handle(BillService $billService)
    {
        $this->info('Generating bills...');
        $generated = $billService->generateMonthly();

        if (empty($generated)) {
            $this->info('No new bills to generate.');
            return self::SUCCESS;
        }

        $this->info(count($generated) . ' bill(s) generated successfully.');
        return self::SUCCESS;
    }
}
