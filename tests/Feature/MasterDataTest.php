<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Company;
use App\Models\CompanyPlanAssignment;
use App\Models\CompanyUser;
use App\Models\Facility;
use App\Models\Floor;
use App\Models\Property;
use App\Models\Plan;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SaasFeaturePlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(SaasFeaturePlanSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('superadmin');
        $this->company = Company::factory()->create();
        CompanyPlanAssignment::create([
            'company_id' => $this->company->id,
            'plan_id' => Plan::query()->where('key', 'premium')->value('id'),
            'status' => 'active',
            'starts_at' => now(),
        ]);
        CompanyUser::create([
            'company_id' => $this->company->id,
            'user_id' => $user->id,
            'membership_type' => 'customer',
            'status' => 'active',
            'is_default' => true,
        ]);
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
        $data = Property::factory()->for($this->company)->make()->toArray();
        $response = $this->post(route('properties.store'), $data);
        $response->assertRedirect(route('properties.index'));
        $this->assertDatabaseCount('properties', 1);
    }

    public function test_property_can_be_updated(): void
    {
        $property = Property::factory()->for($this->company)->create();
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
        $property = Property::factory()->for($this->company)->create();
        $response = $this->delete(route('properties.destroy', $property->id));
        $response->assertRedirect();
        $this->assertSoftDeleted($property);
    }

    public function test_building_can_be_created(): void
    {
        $property = Property::factory()->for($this->company)->create();
        $data = Building::factory()->make(['property_id' => $property->id])->toArray();
        $response = $this->post(route('buildings.store'), $data);
        $response->assertRedirect(route('buildings.index'));
        $this->assertDatabaseCount('buildings', 1);
    }

    public function test_building_can_be_updated(): void
    {
        $property = Property::factory()->for($this->company)->create();
        $building = Building::factory()->for($property)->create();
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
        $property = Property::factory()->for($this->company)->create();
        $building = Building::factory()->for($property)->create();
        $data = Floor::factory()->make(['building_id' => $building->id])->toArray();
        $response = $this->post(route('floors.store'), $data);
        $response->assertRedirect(route('floors.index'));
        $this->assertDatabaseCount('floors', 1);
    }

    public function test_room_type_can_be_created(): void
    {
        $data = RoomType::factory()->make(['company_id' => $this->company->id])->toArray();
        $response = $this->post(route('room-types.store'), $data);
        $response->assertRedirect(route('room-types.index'));
        $this->assertDatabaseCount('room_types', 1);
    }

    public function test_room_can_be_created(): void
    {
        [, , , , $data] = $this->roomHierarchy();
        $response = $this->post(route('rooms.store'), $data);
        $response->assertRedirect(route('rooms.index'));
        $this->assertDatabaseCount('rooms', 1);
    }

    public function test_room_can_be_updated(): void
    {
        [$property, $building, $floor, $roomType] = $this->roomHierarchy();
        $room = Room::factory()->create([
            'property_id' => $property->id,
            'building_id' => $building->id,
            'floor_id' => $floor->id,
            'room_type_id' => $roomType->id,
        ]);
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
        $data = Facility::factory()->make(['company_id' => $this->company->id])->toArray();
        $response = $this->post(route('facilities.store'), $data);
        $response->assertRedirect(route('facilities.index'));
        $this->assertDatabaseCount('facilities', 1);
    }

    public function test_dashboard_page_loads(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    private function roomHierarchy(): array
    {
        $property = Property::factory()->for($this->company)->create();
        $building = Building::factory()->for($property)->create();
        $floor = Floor::factory()->for($building)->create();
        $roomType = RoomType::factory()->for($this->company)->create();
        $data = Room::factory()->make([
            'property_id' => $property->id,
            'building_id' => $building->id,
            'floor_id' => $floor->id,
            'room_type_id' => $roomType->id,
        ])->toArray();

        return [$property, $building, $floor, $roomType, $data];
    }
}
