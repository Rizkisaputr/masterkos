<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Floor;
use App\Models\Property;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTest extends TestCase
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

    public function test_property_index_page_loads(): void
    {
        Property::factory()->count(3)->create();
        $response = $this->get(route('properties.index'));
        $response->assertOk();
    }

    public function test_property_can_be_created(): void
    {
        $data = Property::factory()->make()->toArray();
        $response = $this->post(route('properties.store'), $data);
        $response->assertRedirect(route('properties.index'));
        $this->assertDatabaseCount('properties', 1);
    }

    public function test_property_can_be_updated(): void
    {
        $property = Property::factory()->create();
        $response = $this->put(route('properties.update', $property->id), [
            'name' => 'Updated Name',
            'code' => $property->code,
            'city' => 'Jakarta',
            'phone' => '08123456789',
            'email' => 'test@test.com',
            'is_active' => true,
        ]);
        $response->assertRedirect(route('properties.index'));
        $this->assertDatabaseHas('properties', ['name' => 'Updated Name']);
    }

    public function test_property_can_be_deleted(): void
    {
        $property = Property::factory()->create();
        $response = $this->delete(route('properties.destroy', $property->id));
        $response->assertRedirect();
        $this->assertSoftDeleted($property);
    }

    public function test_building_can_be_created(): void
    {
        $data = Building::factory()->make()->toArray();
        $response = $this->post(route('buildings.store'), $data);
        $response->assertRedirect(route('buildings.index'));
        $this->assertDatabaseCount('buildings', 1);
    }

    public function test_building_can_be_updated(): void
    {
        $building = Building::factory()->create();
        $property = Property::factory()->create();
        $response = $this->put(route('buildings.update', $building->id), [
            'property_id' => $property->id,
            'code' => $building->code,
            'name' => 'Updated Building',
            'total_floors' => 5,
            'is_active' => true,
        ]);
        $response->assertRedirect(route('buildings.index'));
        $this->assertDatabaseHas('buildings', ['name' => 'Updated Building']);
    }

    public function test_floor_can_be_created(): void
    {
        $data = Floor::factory()->make()->toArray();
        $response = $this->post(route('floors.store'), $data);
        $response->assertRedirect(route('floors.index'));
        $this->assertDatabaseCount('floors', 1);
    }

    public function test_room_type_can_be_created(): void
    {
        $data = RoomType::factory()->make()->toArray();
        $response = $this->post(route('room-types.store'), $data);
        $response->assertRedirect(route('room-types.index'));
        $this->assertDatabaseCount('room_types', 1);
    }

    public function test_room_can_be_created(): void
    {
        $data = Room::factory()->make()->toArray();
        $response = $this->post(route('rooms.store'), $data);
        $response->assertRedirect(route('rooms.index'));
        $this->assertDatabaseCount('rooms', 1);
    }

    public function test_room_can_be_updated(): void
    {
        $room = Room::factory()->create();
        $response = $this->put(route('rooms.update', $room->id), [
            'property_id' => $room->property_id,
            'building_id' => $room->building_id,
            'floor_id' => $room->floor_id,
            'room_type_id' => $room->room_type_id,
            'code' => $room->code,
            'name' => 'Updated Room',
            'price_monthly' => 1500000,
            'status' => 'available',
            'capacity' => 2,
            'bathroom_type' => 'private',
        ]);
        $response->assertRedirect(route('rooms.index'));
        $this->assertDatabaseHas('rooms', ['name' => 'Updated Room']);
    }

    public function test_facility_can_be_created(): void
    {
        $data = \App\Models\Facility::factory()->make()->toArray();
        $response = $this->post(route('facilities.store'), $data);
        $response->assertRedirect(route('facilities.index'));
        $this->assertDatabaseCount('facilities', 1);
    }

    public function test_dashboard_page_loads(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }
}
