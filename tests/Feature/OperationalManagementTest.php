<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Inventory;
use App\Models\MaintenanceRequest;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperationalManagementTest extends TestCase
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

    public function test_maintenance_request_can_be_created(): void
    {
        $property = Property::factory()->create();
        $response = $this->post(route('maintenance-requests.store'), [
            'property_id' => $property->id,
            'title' => 'Test Maintenance',
            'description' => 'Need repair',
            'priority' => 'medium',
            'created_by' => auth()->id(),
        ]);
        $response->assertRedirect(route('maintenance-requests.index'));
        $this->assertDatabaseCount('maintenance_requests', 1);
    }

    public function test_maintenance_request_can_be_updated(): void
    {
        $request = MaintenanceRequest::factory()->create();
        $response = $this->put(route('maintenance-requests.update', $request->id), [
            'property_id' => $request->property_id,
            'title' => 'Updated Title',
            'description' => 'Updated description',
            'priority' => 'high',
            'status' => 'in_progress',
        ]);
        $response->assertRedirect(route('maintenance-requests.index'));
        $this->assertDatabaseHas('maintenance_requests', ['title' => 'Updated Title']);
    }

    public function test_maintenance_request_can_be_deleted(): void
    {
        $request = MaintenanceRequest::factory()->create();
        $response = $this->delete(route('maintenance-requests.destroy', $request->id));
        $response->assertRedirect();
        $this->assertSoftDeleted($request);
    }

    public function test_announcement_can_be_created(): void
    {
        $response = $this->post(route('announcements.store'), [
            'title' => 'Test Announcement',
            'content' => 'This is a test announcement',
            'target_type' => 'all',
            'created_by' => auth()->id(),
        ]);
        $response->assertRedirect(route('announcements.index'));
        $this->assertDatabaseCount('announcements', 1);
    }

    public function test_announcement_can_be_updated(): void
    {
        $announcement = Announcement::factory()->create();
        $response = $this->put(route('announcements.update', $announcement->id), [
            'title' => 'Updated Announcement',
            'content' => 'Updated content',
            'target_type' => 'all',
        ]);
        $response->assertRedirect(route('announcements.index'));
        $this->assertDatabaseHas('announcements', ['title' => 'Updated Announcement']);
    }

    public function test_inventory_can_be_created(): void
    {
        $property = Property::factory()->create();
        $response = $this->post(route('inventories.store'), [
            'property_id' => $property->id,
            'code' => 'INV-' . uniqid(),
            'name' => 'Test Item',
            'quantity' => 5,
            'unit' => 'pcs',
        ]);
        $response->assertRedirect(route('inventories.index'));
        $this->assertDatabaseCount('inventories', 1);
    }

    public function test_inventory_can_be_updated(): void
    {
        $item = Inventory::factory()->create();
        $response = $this->put(route('inventories.update', $item->id), [
            'property_id' => $item->property_id,
            'code' => $item->code,
            'name' => 'Updated Item Name',
            'quantity' => 10,
        ]);
        $response->assertRedirect(route('inventories.index'));
        $this->assertDatabaseHas('inventories', ['name' => 'Updated Item Name']);
    }

    public function test_report_occupancy_page_loads(): void
    {
        $response = $this->get(route('reports.occupancy'));
        $response->assertOk();
    }

    public function test_report_financial_page_loads(): void
    {
        $response = $this->get(route('reports.financial'));
        $response->assertOk();
    }
}
