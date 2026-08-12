<?php

namespace Tests\Feature;

use App\Models\ContractExtension;
use App\Models\RentalContract;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContractExtensionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('superadmin');
        $this->actingAs($user);
    }

    public function test_contract_extension_can_be_created(): void
    {
        $contract = RentalContract::factory()->create(['status' => 'active']);

        $response = $this->post(route('contract-extensions.store'), [
            'rental_contract_id' => $contract->id,
            'previous_end_date' => '2025-01-01',
            'new_end_date' => '2026-01-01',
            'previous_price' => 1000000,
            'new_price' => 1200000,
            'extension_duration' => 12,
            'notes' => 'Perpanjang 1 tahun',
        ]);

        $response->assertRedirect(route('contract-extensions.index'));
        $this->assertDatabaseCount('contract_extensions', 1);
        $this->assertDatabaseHas('contract_extensions', [
            'rental_contract_id' => $contract->id,
            'status' => 'pending',
            'extension_duration' => 12,
        ]);
    }

    public function test_contract_extension_list_is_displayed(): void
    {
        ContractExtension::factory()->count(3)->create();

        $response = $this->get(route('contract-extensions.index'));

        $response->assertSuccessful();
        $response->assertInertia(function ($page) {
            $page->component('ContractExtensions/Index')
                ->has('extensions.data', 3);
        });
    }

    public function test_contract_extension_detail_is_displayed(): void
    {
        $extension = ContractExtension::factory()->create();

        $response = $this->get(route('contract-extensions.show', $extension->id));

        $response->assertSuccessful();
        $response->assertInertia(function ($page) {
            $page->component('ContractExtensions/Show')
                ->has('extension');
        });
    }

    public function test_contract_extension_can_be_updated(): void
    {
        $extension = ContractExtension::factory()->create();

        $response = $this->put(route('contract-extensions.update', $extension->id), [
            'previous_end_date' => '2025-01-01',
            'new_end_date' => '2026-01-01',
            'previous_price' => 1000000,
            'new_price' => 1200000,
            'extension_duration' => 12,
            'notes' => 'Updated notes',
        ]);

        $response->assertRedirect(route('contract-extensions.index'));
        $this->assertDatabaseHas('contract_extensions', [
            'id' => $extension->id,
            'notes' => 'Updated notes',
        ]);
    }

    public function test_contract_extension_can_be_deleted(): void
    {
        $extension = ContractExtension::factory()->create();

        $response = $this->delete(route('contract-extensions.destroy', $extension->id));

        $response->assertRedirect();
        $this->assertSoftDeleted('contract_extensions', ['id' => $extension->id]);
    }

    public function test_contract_extension_can_be_approved(): void
    {
        $extension = ContractExtension::factory()->create(['status' => 'pending']);

        $response = $this->post(route('contract-extensions.approve', $extension->id));

        $response->assertRedirect();
        $this->assertDatabaseHas('contract_extensions', [
            'id' => $extension->id,
            'status' => 'approved',
        ]);
    }

    public function test_contract_extension_can_be_rejected(): void
    {
        $extension = ContractExtension::factory()->create(['status' => 'pending']);

        $response = $this->post(route('contract-extensions.reject', $extension->id));

        $response->assertRedirect();
        $this->assertDatabaseHas('contract_extensions', [
            'id' => $extension->id,
            'status' => 'rejected',
        ]);
    }

    public function test_contract_extension_can_be_cancelled(): void
    {
        $extension = ContractExtension::factory()->create(['status' => 'pending']);

        $response = $this->post(route('contract-extensions.cancel', $extension->id));

        $response->assertRedirect();
        $this->assertDatabaseHas('contract_extensions', [
            'id' => $extension->id,
            'status' => 'cancelled',
        ]);
    }

    public function test_only_active_contracts_can_be_extended(): void
    {
        $contract = RentalContract::factory()->create(['status' => 'completed']);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Hanya kontrak aktif atau expiring yang dapat diperpanjang.');

        app(\App\Services\ContractExtensionService::class)->create([
            'rental_contract_id' => $contract->id,
            'previous_end_date' => '2025-01-01',
            'new_end_date' => '2026-01-01',
            'previous_price' => 1000000,
            'new_price' => 1200000,
            'extension_duration' => 12,
        ]);
    }

    public function test_new_end_date_must_be_after_previous_end_date(): void
    {
        $contract = RentalContract::factory()->create(['status' => 'active']);

        $response = $this->post(route('contract-extensions.store'), [
            'rental_contract_id' => $contract->id,
            'previous_end_date' => '2026-01-01',
            'new_end_date' => '2025-01-01',
            'previous_price' => 1000000,
            'new_price' => 1200000,
            'extension_duration' => 12,
        ]);

        $response->assertSessionHasErrors('new_end_date');
    }

    public function test_contract_extension_search_works(): void
    {
        $extension1 = ContractExtension::factory()->create();
        $extension2 = ContractExtension::factory()->create();

        $response = $this->get(route('contract-extensions.index', ['search' => $extension1->rentalContract->contract_number]));

        $response->assertSuccessful();
        $response->assertInertia(function ($page) {
            $page->component('ContractExtensions/Index')
                ->has('extensions.data', 1);
        });
    }
}
