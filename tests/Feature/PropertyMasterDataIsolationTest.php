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
use App\Services\CompanyContext;
use App\Support\CompanyPermissionTeamResolver;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SaasFeaturePlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PropertyMasterDataIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Company $companyA;

    private Company $companyB;

    private array $hierarchyA;

    private array $hierarchyB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(SaasFeaturePlanSeeder::class);

        $this->companyA = Company::factory()->create(['name' => 'Company A']);
        $this->companyB = Company::factory()->create(['name' => 'Company B']);
        CompanyPlanAssignment::create([
            'company_id' => $this->companyA->id,
            'plan_id' => Plan::query()->where('key', 'premium')->value('id'),
            'status' => 'active',
            'starts_at' => now(),
        ]);
        $this->user = User::factory()->create();
        CompanyUser::create([
            'company_id' => $this->companyA->id,
            'user_id' => $this->user->id,
            'membership_type' => 'customer',
            'status' => 'active',
            'is_default' => true,
        ]);

        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
        $this->user->assignRole('superadmin');

        $this->hierarchyA = $this->createHierarchy($this->companyA, 'A');
        $this->hierarchyB = $this->createHierarchy($this->companyB, 'B');
        $this->actingAs($this->user)->withSession([CompanyContext::SESSION_KEY => $this->companyA->id]);
    }

    protected function tearDown(): void
    {
        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
        parent::tearDown();
    }

    public function test_property_index_search_show_update_and_delete_are_isolated(): void
    {
        $this->get(route('properties.index', ['search' => 'Property']))
            ->assertOk()
            ->assertSee('Property A')
            ->assertDontSee('Property B');

        $this->get(route('properties.show', $this->hierarchyB['property']->id))->assertNotFound();
        $this->get(route('properties.edit', $this->hierarchyB['property']->id))->assertNotFound();
        $this->put(route('properties.update', $this->hierarchyB['property']->id), $this->propertyPayload('X'))->assertNotFound();
        $this->delete(route('properties.destroy', $this->hierarchyB['property']->id))->assertNotFound();
        $this->assertDatabaseHas('properties', ['id' => $this->hierarchyB['property']->id, 'deleted_at' => null]);
    }

    public function test_building_floor_and_room_record_actions_are_isolated(): void
    {
        $this->get(route('buildings.index'))->assertOk()->assertSee('Building A')->assertDontSee('Building B');
        $this->get(route('buildings.show', $this->hierarchyB['building']->id))->assertNotFound();
        $this->put(route('buildings.update', $this->hierarchyB['building']->id), $this->buildingPayload($this->hierarchyA['property']))->assertNotFound();
        $this->delete(route('buildings.destroy', $this->hierarchyB['building']->id))->assertNotFound();

        $this->get(route('floors.index'))->assertOk()->assertSee('Floor A')->assertDontSee('Floor B');
        $this->get(route('floors.show', $this->hierarchyB['floor']->id))->assertNotFound();
        $this->put(route('floors.update', $this->hierarchyB['floor']->id), $this->floorPayload($this->hierarchyA['building']))->assertNotFound();
        $this->delete(route('floors.destroy', $this->hierarchyB['floor']->id))->assertNotFound();

        $this->get(route('rooms.index'))->assertOk()->assertSee('Room A')->assertDontSee('Room B');
        $this->get(route('rooms.show', $this->hierarchyB['room']->id))->assertNotFound();
        $this->put(route('rooms.update', $this->hierarchyB['room']->id), $this->roomPayload($this->hierarchyA))->assertNotFound();
        $this->delete(route('rooms.destroy', $this->hierarchyB['room']->id))->assertNotFound();
    }

    public function test_foreign_key_tampering_is_rejected(): void
    {
        $this->post(route('buildings.store'), $this->buildingPayload($this->hierarchyB['property']))
            ->assertSessionHasErrors('property_id');

        $this->post(route('floors.store'), $this->floorPayload($this->hierarchyB['building']))
            ->assertSessionHasErrors('building_id');

        foreach (['property_id', 'building_id', 'floor_id', 'room_type_id'] as $field) {
            $payload = $this->roomPayload($this->hierarchyA);
            $payload[$field] = $this->hierarchyB[
                ['property_id' => 'property', 'building_id' => 'building', 'floor_id' => 'floor', 'room_type_id' => 'roomType'][$field]
            ]->id;

            $this->post(route('rooms.store'), $payload)->assertSessionHasErrors($field);
        }

        $this->post(route('room-types.store'), [
            ...$this->roomTypePayload('TAMPER'),
            'facilities' => [['id' => $this->hierarchyB['facility']->id, 'quantity' => 1]],
        ])->assertSessionHasErrors('facilities.0.id');
    }

    public function test_dropdowns_and_lookup_endpoints_are_isolated(): void
    {
        $this->get(route('buildings.create'))->assertOk()->assertSee('Property A')->assertDontSee('Property B');
        $this->get(route('floors.create'))->assertOk()->assertSee('Building A')->assertDontSee('Building B');
        $this->get(route('rooms.create'))->assertOk()->assertSee('Property A')->assertSee('Type A')->assertDontSee('Property B')->assertDontSee('Type B');
        $this->get(route('room-types.create'))->assertOk()->assertSee('Facility A')->assertDontSee('Facility B');

        $this->get(route('api.buildings.by-property', $this->hierarchyA['property']->id))
            ->assertOk()->assertJsonFragment([$this->hierarchyA['building']->id => 'Building A']);
        $this->get(route('api.buildings.by-property', $this->hierarchyB['property']->id))->assertNotFound();
        $this->get(route('api.floors.by-building', $this->hierarchyB['building']->id))->assertNotFound();
    }

    public function test_room_types_and_facilities_are_company_isolated(): void
    {
        $this->get(route('room-types.index'))->assertOk()->assertSee('Type A')->assertDontSee('Type B');
        $this->get(route('room-types.show', $this->hierarchyB['roomType']->id))->assertNotFound();
        $this->delete(route('room-types.destroy', $this->hierarchyB['roomType']->id))->assertNotFound();

        $this->get(route('facilities.index'))->assertOk()->assertSee('Facility A')->assertDontSee('Facility B');
        $this->get(route('facilities.show', $this->hierarchyB['facility']->id))->assertNotFound();
        $this->delete(route('facilities.destroy', $this->hierarchyB['facility']->id))->assertNotFound();
    }

    public function test_policies_enforce_current_company_record_ownership(): void
    {
        $policyUser = User::factory()->create();
        CompanyUser::create([
            'company_id' => $this->companyA->id,
            'user_id' => $policyUser->id,
            'membership_type' => 'customer',
            'status' => 'active',
            'is_default' => true,
        ]);
        $context = app(CompanyContext::class);
        $context->set($policyUser, $this->companyA);
        setPermissionsTeamId($this->companyA->id);

        $this->assertTrue(Gate::forUser($policyUser)->allows('view', $this->hierarchyA['property']));
        $this->assertFalse(Gate::forUser($policyUser)->allows('view', $this->hierarchyB['property']));
        $this->assertTrue(Gate::forUser($policyUser)->allows('view', $this->hierarchyA['building']));
        $this->assertFalse(Gate::forUser($policyUser)->allows('view', $this->hierarchyB['building']));
        $this->assertTrue(Gate::forUser($policyUser)->allows('view', $this->hierarchyA['floor']));
        $this->assertFalse(Gate::forUser($policyUser)->allows('view', $this->hierarchyB['floor']));
        $this->assertTrue(Gate::forUser($policyUser)->allows('view', $this->hierarchyA['room']));
        $this->assertFalse(Gate::forUser($policyUser)->allows('view', $this->hierarchyB['room']));
    }

    public function test_platform_superadmin_can_work_inside_selected_company(): void
    {
        $this->get(route('properties.show', $this->hierarchyA['property']->id))->assertOk();
        $this->get(route('rooms.show', $this->hierarchyA['room']->id))->assertOk();
    }

    private function createHierarchy(Company $company, string $suffix): array
    {
        $property = Property::factory()->for($company)->create(['name' => "Property {$suffix}", 'code' => "PROP-{$suffix}", 'slug' => "property-{$suffix}"]);
        $building = Building::factory()->for($property)->create(['name' => "Building {$suffix}", 'code' => "BLD-{$suffix}"]);
        $floor = Floor::factory()->for($building)->create(['name' => "Floor {$suffix}", 'floor_number' => 1]);
        $roomType = RoomType::factory()->for($company)->create(['name' => "Type {$suffix}", 'code' => "TYPE-{$suffix}", 'slug' => "type-{$suffix}"]);
        $facility = Facility::factory()->for($company)->create(['name' => "Facility {$suffix}", 'code' => "FAC-{$suffix}"]);
        $room = Room::factory()->create([
            'property_id' => $property->id,
            'building_id' => $building->id,
            'floor_id' => $floor->id,
            'room_type_id' => $roomType->id,
            'name' => "Room {$suffix}",
            'code' => "ROOM-{$suffix}",
            'room_number' => '101',
        ]);

        return compact('property', 'building', 'floor', 'roomType', 'facility', 'room');
    }

    private function propertyPayload(string $suffix): array
    {
        return ['code' => "NEW-{$suffix}", 'name' => "New Property {$suffix}", 'is_active' => true];
    }

    private function buildingPayload(Property $property): array
    {
        return ['property_id' => $property->id, 'code' => 'NEW-BLD', 'name' => 'New Building', 'total_floors' => 2, 'is_active' => true];
    }

    private function floorPayload(Building $building): array
    {
        return ['building_id' => $building->id, 'floor_number' => 2, 'name' => 'New Floor', 'is_active' => true];
    }

    private function roomPayload(array $hierarchy): array
    {
        return [
            'property_id' => $hierarchy['property']->id,
            'building_id' => $hierarchy['building']->id,
            'floor_id' => $hierarchy['floor']->id,
            'room_type_id' => $hierarchy['roomType']->id,
            'code' => 'NEW-ROOM-'.fake()->unique()->numerify('###'),
            'room_number' => fake()->unique()->numerify('2##'),
            'current_price' => 1000000,
            'status' => 'available',
            'condition' => 'good',
            'is_active' => true,
        ];
    }

    private function roomTypePayload(string $suffix): array
    {
        return [
            'code' => "RT-{$suffix}",
            'name' => "Room Type {$suffix}",
            'bathroom_type' => 'private',
            'is_active' => true,
        ];
    }
}
