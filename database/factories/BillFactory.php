<?php

namespace Database\Factories;

use App\Models\Bill;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bill>
 */
class BillFactory extends Factory
{
    public function configure(): static
    {
        return $this->afterMaking(function (Bill $bill) {
            $contract = \App\Models\RentalContract::find($bill->rental_contract_id);
            if ($contract) { $bill->tenant_id=$contract->tenant_id; $bill->property_id=$contract->property_id; $bill->room_id=$contract->room_id; }
        });
    }
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = fake()->randomFloat(2, 800000, 2000000);
        $discount = fake()->randomFloat(2, 0, 100000);
        $lateFee = fake()->randomFloat(2, 0, 50000);
        $total = $subtotal - $discount + $lateFee;

        return [
            'bill_number' => fake()->unique()->regexify('BILL-[0-9]{5}'),
            'tenant_id' => \App\Models\Tenant::factory(),
            'rental_contract_id' => \App\Models\RentalContract::factory(),
            'property_id' => \App\Models\Property::factory(),
            'room_id' => \App\Models\Room::factory(),
            'billing_period_start' => fake()->date('Y-m-d', '-2 months'),
            'billing_period_end' => fake()->date('Y-m-d', '-1 month'),
            'bill_date' => fake()->date('Y-m-d', '-1 month'),
            'due_date' => fake()->date('Y-m-d', '+2 weeks'),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'late_fee' => $lateFee,
            'total_amount' => $total,
            'paid_amount' => 0,
            'remaining_amount' => $total,
            'status' => fake()->randomElement(['draft', 'unpaid']),
            'notes' => fake()->optional()->sentence(),
            'created_by' => \App\Models\User::factory(),
        ];
    }
}
