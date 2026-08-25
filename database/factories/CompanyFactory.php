<?php

namespace Database\Factories;

use App\Enums\CompanyStatus;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Company> */
class CompanyFactory extends Factory
{
    protected $model = Company::class;

    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'code' => fake()->unique()->regexify('CMP-[A-Z0-9]{6}'),
            'name' => $name,
            'slug' => fake()->unique()->slug(),
            'status' => CompanyStatus::Active,
            'timezone' => 'Asia/Jakarta',
            'owner_name' => fake()->name(),
            'email' => fake()->companyEmail(),
            'phone' => fake()->phoneNumber(),
            'address' => fake()->address(),
        ];
    }
}
