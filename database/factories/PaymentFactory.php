<?php

namespace Database\Factories;

use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function configure(): static
    {
        return $this->afterMaking(function (Payment $payment) { $bill=\App\Models\Bill::find($payment->bill_id); if($bill) $payment->tenant_id=$bill->tenant_id; });
    }
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payment_number' => fake()->unique()->regexify('PAY-[0-9]{5}'),
            'bill_id' => \App\Models\Bill::factory(),
            'tenant_id' => \App\Models\Tenant::factory(),
            'payment_method_id' => \App\Models\PaymentMethod::factory(),
            'payment_date' => fake()->date('Y-m-d', 'now'),
            'amount' => fake()->randomFloat(2, 500000, 2000000),
            'proof_image' => null,
            'reference_number' => fake()->optional()->regexify('TRX-[0-9]{8}'),
            'status' => 'pending',
            'verified_by' => null,
            'verified_at' => null,
            'rejection_reason' => null,
            'notes' => fake()->optional()->sentence(),
            'created_by' => \App\Models\User::factory(),
        ];
    }
}
