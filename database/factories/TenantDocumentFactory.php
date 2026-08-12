<?php

namespace Database\Factories;

use App\Models\Tenant;
use App\Models\TenantDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantDocument>
 */
class TenantDocumentFactory extends Factory
{
    protected $model = TenantDocument::class;

    public function definition(): array
    {
        $types = ['identity_card', 'tax_number', 'family_card', 'employment_letter', 'salary_slip', 'bank_statement', 'rental_contract', 'photo', 'other'];

        return [
            'tenant_id' => Tenant::factory(),
            'document_type' => fake()->randomElement($types),
            'document_number' => fake()->optional()->numerify('##########'),
            'file_path' => 'tenant-documents/' . fake()->unique()->uuid() . '.pdf',
            'expired_at' => fake()->optional()->dateTimeBetween('+1 month', '+1 year'),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}