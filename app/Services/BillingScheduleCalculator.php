<?php

namespace App\Services;

use App\Enums\RentalCycle;
use App\Models\RentalContract;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class BillingScheduleCalculator
{
    public function intervalMonths(RentalContract $contract): ?int
    {
        if (($contract->billing_interval_months ?? 0) >= 1) {
            return (int) $contract->billing_interval_months;
        }

        $cycle = $contract->rental_cycle instanceof RentalCycle
            ? $contract->rental_cycle
            : RentalCycle::tryFrom((string) $contract->rental_cycle);

        return match ($cycle) {
            RentalCycle::Monthly => 1,
            RentalCycle::Quarterly => 3,
            RentalCycle::Semiannual => 6,
            RentalCycle::Annual => 12,
            default => null,
        };
    }

    public function isComplete(RentalContract $contract): bool
    {
        return $contract->billing_anchor_date !== null
            && $contract->next_due_date !== null
            && ($contract->billing_interval_months ?? 0) >= 1;
    }

    public function advance(CarbonInterface|string $anchor, CarbonInterface|string $currentDueDate, int $intervalMonths): CarbonImmutable
    {
        $anchorDate = CarbonImmutable::parse($anchor)->startOfDay();
        $current = CarbonImmutable::parse($currentDueDate)->startOfDay();
        $targetMonth = $current->startOfMonth()->addMonthsNoOverflow($intervalMonths);
        $day = min($anchorDate->day, $targetMonth->daysInMonth);

        return $targetMonth->day($day);
    }

    public function periodEnd(CarbonInterface|string $anchor, CarbonInterface|string $dueDate, int $intervalMonths): CarbonImmutable
    {
        return $this->advance($anchor, $dueDate, $intervalMonths)->subDay();
    }
}
