<?php

namespace Database\Factories;

use App\Models\ExpenseCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExpenseCategoryFactory extends Factory
{
    protected $model = ExpenseCategory::class;

    public function definition(): array
    {
        return [
            'company_id' => fn () => app(\App\Services\CompanyContext::class)->current()?->id ?? \App\Models\Company::factory(),
            'code' => 'EC-' . strtoupper(fake()->unique()->lexify('???')),
            'name' => fake()->randomElement(['Listrik', 'Air', 'Kebersihan', 'Keamanan', 'Perawatan', 'Gaji Staff']),
            'is_active' => true,
        ];
    }
}
