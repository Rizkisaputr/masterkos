<?php

namespace Database\Factories;

use App\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentMethodFactory extends Factory
{
    protected $model = PaymentMethod::class;

    public function definition(): array
    {
        return [
            'company_id' => fn () => app(\App\Services\CompanyContext::class)->current()?->id ?? \App\Models\Company::factory(),
            'code' => 'PM-' . strtoupper(fake()->unique()->lexify('???')),
            'name' => fake()->randomElement(['Transfer Bank', 'Tunai', 'QRIS', 'Kartu Kredit']),
            'type' => fake()->randomElement(['bank_transfer', 'cash', 'qris', 'credit_card']),
            'is_active' => true,
        ];
    }
}
