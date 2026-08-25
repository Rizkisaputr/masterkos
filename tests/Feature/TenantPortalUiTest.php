<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Bill;
use App\Models\Building;
use App\Models\Company;
use App\Models\CompanyFeatureOverride;
use App\Models\CompanyPlanAssignment;
use App\Models\Feature;
use App\Models\Floor;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Tenant;
use App\Models\TenantDocument;
use App\Models\User;
use App\Support\CompanyPermissionTeamResolver;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SaasFeaturePlanSeeder;
use Database\Seeders\TenantPortalRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TenantPortalUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, SaasFeaturePlanSeeder::class]);
    }

    protected function tearDown(): void
    {
        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
        parent::tearDown();
    }

    public function test_tenant_http_lifecycle_renders_dashboard_and_all_menu_pages(): void
    {
        $data = $this->portalData();
        $user = $data['user'];
        $user->update(['email' => 'ui.tenant@example.test', 'password' => 'password']);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('tenant-portal.dashboard'));

        $pages = [
            'tenant-portal.dashboard' => 'TenantPortal/Dashboard',
            'tenant-portal.profile' => 'TenantPortal/Profile',
            'tenant-portal.room' => 'TenantPortal/Room',
            'tenant-portal.contracts.index' => 'TenantPortal/Contracts/Index',
            'tenant-portal.bills.index' => 'TenantPortal/Bills/Index',
            'tenant-portal.payments.index' => 'TenantPortal/Payments/Index',
            'tenant-portal.announcements.index' => 'TenantPortal/Announcements/Index',
            'tenant-portal.maintenance.index' => 'TenantPortal/Maintenance/Index',
            'tenant-portal.documents.index' => 'TenantPortal/Documents/Index',
            'tenant-portal.notifications.index' => 'TenantPortal/Notifications/Index',
        ];
        foreach ($pages as $routeName => $component) {
            $this->get(route($routeName))->assertOk()->assertInertia(fn (Assert $page) => $page->component($component));
        }

        $this->get(route('tenant-portal.dashboard'))->assertOk();
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get(route('login'))->assertOk();
    }

    public function test_dashboard_is_personal_and_does_not_expose_tenant_b(): void
    {
        $a = $this->portalData();
        $b = $this->portalData();

        $this->actingAs($a['user'])->get(route('tenant-portal.dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('tenant.id', $a['tenant']->id)
                ->where('room.id', $a['room']->id)
                ->where('nextBill.id', $a['bill']->id)
                ->where('nextBill.remaining_amount', $a['bill']->remaining_amount)
                ->where('tenant.name', $a['tenant']->name)
                ->where('tenant.name', fn ($name) => $name !== $b['tenant']->name));
    }

    public function test_tenant_a_cannot_open_bill_or_payment_b(): void
    {
        $a = $this->portalData();
        $b = $this->portalData();

        $this->actingAs($a['user'])->get(route('tenant-portal.bills.show', $b['bill']->id))->assertNotFound();
        $this->actingAs($a['user'])->get(route('tenant-portal.payments.show', $b['payment']->id))->assertNotFound();
    }

    public function test_tenant_a_cannot_download_document_b(): void
    {
        Storage::fake('local');
        $a = $this->portalData();
        $b = $this->portalData();
        $document = TenantDocument::factory()->create(['tenant_id' => $b['tenant']->id, 'file_path' => 'tenant-documents/b.pdf']);
        Storage::disk('local')->put('tenant-documents/b.pdf', 'private');

        $this->actingAs($a['user'])->get(route('tenant-portal.documents.download', $document->id))->assertNotFound();
    }

    public function test_tenant_cannot_mark_another_users_notification_as_read(): void
    {
        $a = $this->portalData();
        $b = $this->portalData();
        $notification = $b['user']->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'TenantPortalTestNotification',
            'data' => [
                'company_id' => $b['company']->id,
                'tenant_id' => $b['tenant']->id,
                'title' => 'Notifikasi B',
                'message' => 'Hanya untuk B',
            ],
        ]);

        $this->actingAs($a['user'])->post(route('tenant-portal.notifications.read', $notification->id))->assertNotFound();
        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_tenant_cannot_see_other_company_announcement(): void
    {
        $a = $this->portalData();
        $b = $this->portalData();
        $announcement = Announcement::factory()->create([
            'company_id' => $b['company']->id, 'target_type' => 'all', 'is_active' => true,
            'published_at' => now()->subMinute(), 'expired_at' => now()->addDay(),
        ]);

        $this->actingAs($a['user'])->get(route('tenant-portal.announcements.show', $announcement->id))->assertNotFound();
        $this->actingAs($a['user'])->get(route('tenant-portal.announcements.index'))
            ->assertInertia(fn (Assert $page) => $page->where('announcements.data', []));
    }

    public function test_maintenance_ownership_is_server_derived_and_malicious_fields_are_ignored(): void
    {
        $a = $this->portalData();
        $b = $this->portalData();

        $this->actingAs($a['user'])->post(route('tenant-portal.maintenance.store'), [
            'category' => 'water', 'title' => 'Keran bocor', 'description' => 'Keran kamar terus menetes.',
            'tenant_id' => $b['tenant']->id, 'company_id' => $b['company']->id,
            'property_id' => $b['property']->id, 'room_id' => $b['room']->id,
            'status' => 'completed', 'priority' => 'urgent', 'assigned_to' => $b['user']->id,
            'actual_cost' => 999999,
        ])->assertRedirect();

        $this->assertDatabaseHas('maintenance_requests', [
            'tenant_id' => $a['tenant']->id, 'property_id' => $a['property']->id,
            'room_id' => $a['room']->id, 'created_by' => $a['user']->id,
            'status' => 'reported', 'priority' => 'medium', 'actual_cost' => 0,
        ]);
        $this->assertDatabaseMissing('maintenance_requests', ['tenant_id' => $b['tenant']->id, 'title' => 'Keran bocor']);
    }

    public function test_portal_gate_states_still_deny_ui(): void
    {
        $off = $this->portalData();
        CompanyFeatureOverride::create([
            'company_id' => $off['company']->id,
            'feature_id' => Feature::where('key', 'tenant_portal')->value('id'),
            'enabled' => false,
        ]);
        $this->actingAs($off['user'])->get(route('tenant-portal.dashboard'))->assertForbidden();

        $deactivated = $this->portalData();
        $deactivated['tenant']->update(['portal_access_status' => 'deactivated']);
        $this->actingAs($deactivated['user'])->get(route('tenant-portal.dashboard'))->assertForbidden();

        $suspended = $this->portalData();
        $suspended['company']->update(['status' => 'suspended']);
        $this->actingAs($suspended['user'])->get(route('tenant-portal.dashboard'))->assertForbidden();
    }

    public function test_tenant_still_cannot_open_admin_dashboard(): void
    {
        $data = $this->portalData();
        $this->actingAs($data['user'])->get(route('dashboard'))->assertRedirect(route('login'));
    }

    private function portalData(): array
    {
        $company = Company::factory()->create();
        CompanyPlanAssignment::create([
            'company_id' => $company->id, 'plan_id' => Plan::where('key', 'premium')->value('id'),
            'status' => 'active', 'starts_at' => now(),
        ]);
        $property = Property::factory()->create(['company_id' => $company->id]);
        $building = Building::factory()->create(['property_id' => $property->id]);
        $floor = Floor::factory()->create(['building_id' => $building->id]);
        $roomType = RoomType::factory()->create(['company_id' => $company->id]);
        $room = Room::factory()->create([
            'property_id' => $property->id, 'building_id' => $building->id,
            'floor_id' => $floor->id, 'room_type_id' => $roomType->id,
        ]);
        $user = User::factory()->create(['is_active' => true]);
        $tenant = Tenant::factory()->create([
            'company_id' => $company->id, 'user_id' => $user->id,
            'portal_access_status' => 'active', 'portal_activated_at' => now(),
        ]);
        $contract = RentalContract::factory()->create([
            'tenant_id' => $tenant->id, 'property_id' => $property->id, 'room_id' => $room->id,
            'billing_anchor_date' => now()->startOfMonth(), 'billing_interval_months' => 1,
            'next_due_date' => now()->addMonth()->toDateString(), 'status' => 'active',
        ]);
        $bill = Bill::factory()->create([
            'tenant_id' => $tenant->id, 'rental_contract_id' => $contract->id,
            'property_id' => $property->id, 'room_id' => $room->id,
            'status' => 'unpaid', 'remaining_amount' => 750000, 'due_date' => now()->addDays(7),
        ]);
        $payment = Payment::factory()->create(['tenant_id' => $tenant->id, 'bill_id' => $bill->id, 'status' => 'verified']);

        $this->seed(TenantPortalRoleSeeder::class);
        setPermissionsTeamId($company->id);
        $user->assignRole(Role::where('company_id', $company->id)->where('name', 'tenant')->firstOrFail());
        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);

        return compact('company', 'property', 'building', 'floor', 'roomType', 'room', 'user', 'tenant', 'contract', 'bill', 'payment');
    }
}
