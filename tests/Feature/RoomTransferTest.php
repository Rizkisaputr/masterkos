<?php

namespace Tests\Feature;

use App\Models\RoomTransfer;
use App\Models\RentalContract;
use App\Models\Tenant;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomTransferTest extends TestCase
{
    use RefreshDatabase, \Tests\Concerns\SetsCompanyContext;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $this->actingAsCompanySuperAdmin();
    }

    public function test_room_transfer_can_be_created(): void
    {
        $contract = RentalContract::factory()->create();
        $tenant = $contract->tenant;
        $fromRoom = $contract->room;
        $fromRoom->update(['status' => 'occupied']);
        $toRoom = Room::factory()->create(['property_id' => $contract->property_id, 'status' => 'available']);

        $response = $this->post(route('room-transfers.store'), [
            'tenant_id' => $tenant->id,
            'rental_contract_id' => $contract->id,
            'previous_room_id' => $fromRoom->id,
            'new_room_id' => $toRoom->id,
            'transfer_date' => '2025-01-01',
            'reason' => 'Perlu pindah',
        ]);

        $response->assertRedirect(route('room-transfers.index'));
        $this->assertDatabaseCount('room_transfers', 1);
        $this->assertDatabaseHas('room_transfers', [
            'rental_contract_id' => $contract->id,
            'previous_room_id' => $fromRoom->id,
            'new_room_id' => $toRoom->id,
            'status' => 'draft',
        ]);
    }

    public function test_room_transfer_list_is_displayed(): void
    {
        RoomTransfer::factory()->count(3)->create();

        $response = $this->get(route('room-transfers.index'));

        $response->assertSuccessful();
        $response->assertInertia(function ($page) {
            $page->component('RoomTransfers/Index')
                ->has('transfers.data', 3);
        });
    }

    public function test_room_transfer_detail_is_displayed(): void
    {
        $transfer = RoomTransfer::factory()->create();

        $response = $this->get(route('room-transfers.show', $transfer->id));

        $response->assertSuccessful();
        $response->assertInertia(function ($page) {
            $page->component('RoomTransfers/Show')
                ->has('transfer');
        });
    }

    public function test_room_transfer_can_be_updated(): void
    {
        $transfer = RoomTransfer::factory()->create();

        $response = $this->put(route('room-transfers.update', $transfer->id), [
            'transfer_date' => '2025-02-01',
            'reason' => 'Updated reason',
            'notes' => 'Updated notes',
        ]);

        $response->assertRedirect(route('room-transfers.index'));
        $this->assertDatabaseHas('room_transfers', [
            'id' => $transfer->id,
            'reason' => 'Updated reason',
        ]);
    }

    public function test_room_transfer_can_be_deleted(): void
    {
        $transfer = RoomTransfer::factory()->create();

        $response = $this->delete(route('room-transfers.destroy', $transfer->id));

        $response->assertRedirect();
        $this->assertSoftDeleted('room_transfers', ['id' => $transfer->id]);
    }

    public function test_room_transfer_can_be_cancelled(): void
    {
        $transfer = RoomTransfer::factory()->create(['status' => 'draft']);

        $response = $this->post(route('room-transfers.cancel', $transfer->id));

        $response->assertRedirect();
        $this->assertDatabaseHas('room_transfers', [
            'id' => $transfer->id,
            'status' => 'cancelled',
        ]);
    }

    public function test_room_transfer_can_be_approved(): void
    {
        $tenant = Tenant::factory()->create();
        $contract = RentalContract::factory()->create();
        $fromRoom = Room::factory()->create();
        $toRoom = Room::factory()->create();
        $transfer = RoomTransfer::factory()->create([
            'status' => 'pending',
            'tenant_id' => $tenant->id,
            'rental_contract_id' => $contract->id,
            'previous_room_id' => $fromRoom->id,
            'new_room_id' => $toRoom->id,
        ]);

        $response = $this->post(route('room-transfers.approve', $transfer->id));

        $response->assertRedirect();
        $this->assertDatabaseHas('room_transfers', [
            'id' => $transfer->id,
            'status' => 'completed',
        ]);
    }
}
