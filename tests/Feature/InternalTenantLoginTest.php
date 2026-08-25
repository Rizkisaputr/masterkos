<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Company;
use App\Models\CompanyPlanAssignment;
use App\Models\CompanyUser;
use App\Models\Floor;
use App\Models\Plan;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CompanyContext;
use App\Support\CompanyPermissionTeamResolver;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SaasFeaturePlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InternalTenantLoginTest extends TestCase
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

    public function test_duplicate_names_and_cross_company_sequences_are_unique_and_scoped(): void
    {
        $wk = $this->context('WK');
        foreach (['Annisa Putri', 'Annisa Maharani', 'Annisa Sari'] as $name) {
            $tenant = $this->readyTenant($wk, $name);
            $this->post(route('tenants.portal.activate', $tenant), ['email' => 'chosen@example.test'])->assertSessionHasNoErrors();
        }
        $this->assertEqualsCanonicalizing([
            'annisa.wk001@tenant.masterkos', 'annisa.wk002@tenant.masterkos', 'annisa.wk003@tenant.masterkos',
        ], User::where('email', 'like', 'annisa.wk%@tenant.masterkos')->pluck('email')->all());

        auth()->logout();
        $kb = $this->context('KB');
        $tenant = $this->readyTenant($kb, 'Annisa');
        $this->post(route('tenants.portal.activate', $tenant))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'annisa.kb001@tenant.masterkos']);
        $this->assertDatabaseHas('tenant_login_sequences', ['company_id' => $wk['company']->id, 'username_base' => 'annisa', 'next_sequence' => 4]);
    }

    public function test_normalization_contact_email_immutability_and_hashed_password(): void
    {
        $data = $this->context('W-K!');
        $tenant = $this->readyTenant($data, 'Élise, Putri', 'contact@example.test');
        $this->post(route('tenants.portal.activate', $tenant), ['email' => 'attacker@example.test'])->assertSessionHasNoErrors();
        $tenant->refresh();
        $this->assertSame('elise.wk001@tenant.masterkos', $tenant->user->email);
        $this->assertSame('contact@example.test', $tenant->email);
        $this->assertNotSame('password', $tenant->user->password);
        $this->assertTrue(Hash::needsRehash($tenant->user->password) === false);

        $tenant->update(['name' => 'Nama Berubah']);
        $data['company']->update(['code' => 'NEW']);
        $this->assertSame('elise.wk001@tenant.masterkos', $tenant->fresh()->user->email);
    }

    public function test_activation_generates_one_time_initial_password_that_logs_in_and_is_only_hashed(): void
    {
        $data = $this->context('WK');
        $tenant = $this->readyTenant($data, 'Budi Santoso');
        $this->post(route('tenants.portal.activate', $tenant))->assertSessionHasNoErrors();
        $access = session('portal_access');
        $this->assertMatchesRegularExpression('/^WK-[A-HJ-NP-Z2-9]{8}$/', $access['initial_password']);
        $user = $tenant->fresh()->user;
        $this->assertTrue(Hash::check($access['initial_password'], $user->password));
        $this->assertNotSame($access['initial_password'], $user->password);
        $this->assertDatabaseMissing('users', ['password' => $access['initial_password']]);
        $this->assertStringNotContainsString($access['initial_password'], \App\Models\ActivityLog::where('record_id', $tenant->id)->get()->toJson());

        auth()->logout();
        $this->post(route('login'), ['email' => $user->email, 'password' => $access['initial_password']])
            ->assertRedirect(route('tenant-portal.dashboard'));
        $this->get(route('tenant-portal.dashboard'))->assertOk();
    }

    public function test_internal_tenant_can_set_password_login_to_saya_and_cannot_open_admin(): void
    {
        $data = $this->context('WK');
        $tenant = $this->readyTenant($data, 'Siti Nur Aisyah');
        $this->post(route('tenants.portal.activate', $tenant))->assertSessionHasNoErrors();
        $access = session('portal_access');
        $email = $tenant->fresh()->user->email;
        auth()->logout();
        $this->post(route('login'), ['email' => $email, 'password' => $access['initial_password']])->assertRedirect(route('tenant-portal.dashboard'));
        $this->get(route('tenant-portal.dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('tenant.id', $tenant->id));
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_reset_password_invalidates_old_password_and_returns_new_password_once(): void
    {
        $data = $this->context('WK');
        $tenant = $this->readyTenant($data, 'Rizki Saputra');

        $this->post(route('tenants.portal.activate', $tenant))->assertSessionHasNoErrors();
        $first = session('portal_access');
        $this->post(route('tenants.portal.reset-password', $tenant))->assertSessionHasNoErrors();
        $second = session('portal_access');
        $this->assertNotSame($first['initial_password'], $second['initial_password']);
        $this->assertFalse(Hash::check($first['initial_password'], $tenant->fresh()->user->password));
        $this->assertTrue(Hash::check($second['initial_password'], $tenant->fresh()->user->password));

        auth()->logout();
        $this->post(route('login'), ['email' => $second['login'], 'password' => $first['initial_password']])->assertSessionHasErrors('email');
        $this->post(route('login'), ['email' => $second['login'], 'password' => $second['initial_password']])->assertRedirect(route('tenant-portal.dashboard'));
    }

    public function test_print_access_uses_one_time_credential_and_is_company_scoped(): void
    {
        $data = $this->context('WK');
        $tenant = $this->readyTenant($data, 'Rizki Saputra');
        $this->post(route('tenants.portal.activate', $tenant))->assertSessionHasNoErrors();
        $access = session('portal_access');
        $this->post(route('tenants.portal.print-access', $tenant), [
            'login' => $access['login'], 'initial_password' => $access['initial_password'],
        ])
            ->assertOk()
            ->assertSee('KosManager')
            ->assertSee('Rizki Saputra')
            ->assertSee($data['property']->name)
            ->assertSee($tenant->fresh()->user->email)
            ->assertSee('Password Awal')
            ->assertSee($access['initial_password']);

        $this->post(route('tenants.portal.print-access', $tenant), [
            'login' => $access['login'], 'initial_password' => $access['initial_password'],
        ])->assertForbidden();

        $foreignCompany = Company::factory()->create(['code' => 'KB']);
        $foreignTenant = Tenant::factory()->create(['company_id' => $foreignCompany->id]);
        $this->post(route('tenants.portal.print-access', $foreignTenant), [
            'login' => $access['login'], 'initial_password' => $access['initial_password'],
        ])->assertNotFound();
    }

    public function test_refresh_does_not_reveal_initial_password_again_and_cross_company_reset_is_denied(): void
    {
        $data = $this->context('WK');
        $tenant = $this->readyTenant($data, 'Credential Tenant');
        $this->post(route('tenants.portal.activate', $tenant))->assertSessionHasNoErrors();
        $access = session('portal_access');
        $this->get(route('tenants.show', $tenant))->assertOk();
        $this->get(route('tenants.show', $tenant))->assertInertia(fn (Assert $page) => $page->where('flash.portal_access', null));
        $this->post(route('tenants.portal.print-access', $tenant), [
            'login' => $access['login'], 'initial_password' => $access['initial_password'],
        ])->assertForbidden();

        $foreignCompany = Company::factory()->create(['code' => 'KB']);
        $foreignTenant = Tenant::factory()->create(['company_id' => $foreignCompany->id]);
        $this->post(route('tenants.portal.reset-password', $foreignTenant))->assertNotFound();
    }

    public function test_portal_access_ui_only_renders_reactivate_for_deactivated_status(): void
    {
        $source = file_get_contents(resource_path('js/Pages/Tenants/Show.vue'));

        $this->assertStringContainsString("v-else-if=\"tenant.portal_access_status === 'active'\"", $source);
        $this->assertStringContainsString("v-else-if=\"tenant.portal_access_status === 'deactivated'\"", $source);
        $this->assertSame(1, substr_count($source, 'Aktifkan Kembali'));
        $this->assertStringNotContainsString('Preview Portal', $source);
        $this->assertStringNotContainsString('Salin Link Reset', $source);
        $this->assertStringNotContainsString('qr_data_uri', $source);
        $this->assertStringContainsString('Reset Password', $source);
        $this->assertStringContainsString('Cetak Akses', $source);
    }

    public function test_tenant_can_change_own_password_with_standard_current_password_validation(): void
    {
        $data = $this->context('WK');
        $tenant = $this->readyTenant($data, 'Ubah Password Tenant');
        $this->post(route('tenants.portal.activate', $tenant))->assertSessionHasNoErrors();
        $access = session('portal_access');

        $this->actingAs($tenant->fresh()->user)->put(route('password.update'), [
            'current_password' => $access['initial_password'],
            'password' => 'PasswordBaru!2026',
            'password_confirmation' => 'PasswordBaru!2026',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('PasswordBaru!2026', $tenant->fresh()->user->password));
        $profileSource = file_get_contents(resource_path('js/Pages/TenantPortal/Profile.vue'));
        $this->assertStringContainsString('UpdatePasswordForm', $profileSource);
    }

    private function context(string $code): array
    {
        $company = Company::factory()->create(['code' => $code]);
        CompanyPlanAssignment::create(['company_id' => $company->id, 'plan_id' => Plan::where('key', 'premium')->value('id'), 'status' => 'active', 'starts_at' => now()]);
        $admin = User::factory()->create();
        CompanyUser::create(['company_id' => $company->id, 'user_id' => $admin->id, 'membership_type' => 'customer', 'status' => 'active', 'is_default' => true]);
        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID); $admin->assignRole('superadmin');
        $property = Property::factory()->create(['company_id' => $company->id]);
        $building = Building::factory()->create(['property_id' => $property->id]);
        $floor = Floor::factory()->create(['building_id' => $building->id]);
        $roomType = RoomType::factory()->create(['company_id' => $company->id]);
        $room = Room::factory()->create(['property_id' => $property->id, 'building_id' => $building->id, 'floor_id' => $floor->id, 'room_type_id' => $roomType->id]);
        $this->actingAs($admin)->withSession([CompanyContext::SESSION_KEY => $company->id]);
        return compact('company', 'admin', 'property', 'room');
    }

    private function readyTenant(array $data, string $name, ?string $contactEmail = null): Tenant
    {
        $tenant = Tenant::factory()->create(['company_id' => $data['company']->id, 'name' => $name, 'phone' => '08123456789', 'email' => $contactEmail]);
        RentalContract::factory()->create([
            'tenant_id' => $tenant->id, 'property_id' => $data['property']->id, 'room_id' => $data['room']->id,
            'status' => 'active', 'rental_price' => 1000000, 'rental_cycle' => 'monthly',
            'billing_anchor_date' => '2026-09-05', 'billing_interval_months' => 1, 'next_due_date' => '2026-09-05',
        ]);
        return $tenant;
    }
}
