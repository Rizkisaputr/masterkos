<?php

namespace Database\Seeders;

use App\Models\Bill;
use App\Models\Building;
use App\Models\Company;
use App\Models\CompanyFeatureOverride;
use App\Models\CompanyPlanAssignment;
use App\Models\CompanyUser;
use App\Models\Feature;
use App\Models\Floor;
use App\Models\Inventory;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Plan;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Tenant;
use App\Models\User;
use App\Support\CompanyPermissionTeamResolver;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class SaasAcceptanceDemoSeeder extends Seeder
{
    public function run(): void
    {
        $basic = Plan::where('key', 'basic')->first();
        $premium = Plan::where('key', 'premium')->first();
        $platformAdmin = User::where('email', 'superadmin@kosmanager.test')->first();
        if (! $basic || ! $premium || ! $platformAdmin) {
            throw new RuntimeException('Jalankan RolePermissionSeeder, UserSeeder, dan SaasFeaturePlanSeeder terlebih dahulu.');
        }

        DB::transaction(function () use ($basic, $premium, $platformAdmin): void {
            $jumono = Company::where('code', 'JUMONO')->firstOrFail();
            $jumono->update(['status' => 'active']);
            $budi = Company::updateOrCreate(['code' => 'BUDI'], [
                'name' => 'Budi', 'slug' => 'budi', 'status' => 'active', 'owner_name' => 'Owner Demo Budi',
                'email' => 'budi@kosmanager.test', 'phone' => '080000000002', 'address' => 'Alamat demo Company Budi',
            ]);

            $jumonoOwner = $this->demoUser('jumono@kosmanager.test', 'Owner Demo Jumono');
            $budiOwner = $this->demoUser('budi@kosmanager.test', 'Owner Demo Budi');
            $operator = $this->demoUser('operator@kosmanager.test', 'Operator MasterKos');
            $switcher = $this->demoUser('switcher@kosmanager.test', 'Owner Multi Company Demo');

            $this->membership($jumono, $jumonoOwner, 'customer', true, $platformAdmin);
            $this->membership($budi, $budiOwner, 'customer', true, $platformAdmin);
            $this->membership($jumono, $operator, 'operator', true, $platformAdmin);
            $this->membership($jumono, $switcher, 'customer', true, $platformAdmin);
            $this->membership($budi, $switcher, 'customer', false, $platformAdmin);

            $this->companyRole($jumono, $jumonoOwner, 'owner');
            $this->companyRole($budi, $budiOwner, 'owner');
            $this->companyRole($jumono, $operator, 'admin');
            $this->companyRole($jumono, $switcher, 'owner');
            $this->companyRole($budi, $switcher, 'owner');

            $this->plan($jumono, $basic, $platformAdmin);
            $this->plan($budi, $premium, $platformAdmin);

            $acceptanceFeatures = Feature::whereIn('key', ['inventory', 'rooms'])->pluck('id');
            CompanyFeatureOverride::where('company_id', $jumono->id)->whereIn('feature_id', $acceptanceFeatures)->delete();

            $this->seedBudiDataset($budi, $budiOwner);
            setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
        });
    }

    private function demoUser(string $email, string $name): User
    {
        return User::firstOrCreate(['email' => $email], [
            'name' => $name, 'phone' => '080000'.random_int(100000, 999999),
            'password' => Hash::make('password'), 'is_active' => true, 'email_verified_at' => now(),
        ]);
    }

    private function membership(Company $company, User $user, string $type, bool $default, User $actor): void
    {
        if ($default) {
            CompanyUser::where('user_id', $user->id)->update(['is_default' => false]);
        }
        CompanyUser::updateOrCreate(['company_id' => $company->id, 'user_id' => $user->id], [
            'membership_type' => $type, 'status' => 'active', 'is_default' => $default,
            'assigned_by' => $actor->id, 'joined_at' => now(), 'revoked_at' => null,
        ]);
    }

    private function companyRole(Company $company, User $user, string $role): void
    {
        setPermissionsTeamId($company->id);
        $user->unsetRelation('roles')->syncRoles([$role]);
    }

    private function plan(Company $company, Plan $plan, User $actor): void
    {
        CompanyPlanAssignment::updateOrCreate(['company_id' => $company->id], [
            'plan_id' => $plan->id, 'status' => 'active', 'starts_at' => now(), 'ends_at' => null,
            'assigned_by' => $actor->id, 'notes' => 'Baseline demo acceptance STEP 4.5',
        ]);
    }

    private function seedBudiDataset(Company $company, User $owner): void
    {
        $property = Property::updateOrCreate(['code' => 'KBD-DEMO'], [
            'company_id' => $company->id, 'name' => 'Kos Budi', 'slug' => 'kos-budi-demo',
            'address' => 'Jl. Demo Budi No. 2', 'province' => 'Jawa Barat', 'city' => 'Bandung',
            'manager_name' => 'Owner Demo Budi', 'is_active' => true,
        ]);
        $building = Building::updateOrCreate(['code' => 'KBD-A'], [
            'property_id' => $property->id, 'name' => 'Gedung Budi A', 'total_floors' => 1, 'is_active' => true,
        ]);
        $floor = Floor::updateOrCreate(['building_id' => $building->id, 'floor_number' => 1], ['name' => 'Lantai 1', 'is_active' => true]);
        $roomType = RoomType::updateOrCreate(['company_id' => $company->id, 'code' => 'BUDI-STD'], [
            'name' => 'Standard Budi', 'slug' => 'standard-budi', 'default_capacity' => 1,
            'bathroom_type' => 'private', 'monthly_price' => 1250000, 'default_deposit' => 1250000, 'is_active' => true,
        ]);
        $room = Room::updateOrCreate(['property_id' => $property->id, 'code' => 'B-101'], [
            'building_id' => $building->id, 'floor_id' => $floor->id, 'room_type_id' => $roomType->id,
            'room_number' => 'B-101', 'name' => 'Kamar Budi 101', 'capacity' => 1,
            'current_price' => 1250000, 'deposit_amount' => 1250000, 'status' => 'occupied', 'condition' => 'good', 'is_active' => true,
        ]);
        $tenant = Tenant::updateOrCreate(['company_id' => $company->id, 'tenant_number' => 'TNT-BUDI-001'], [
            'name' => 'Tenant Demo Budi', 'phone' => '080000000201', 'email' => 'tenant.budi@kosmanager.test',
            'gender' => 'male', 'status' => 'active',
        ]);
        $contract = RentalContract::updateOrCreate(['contract_number' => 'CTR-BUDI-001'], [
            'tenant_id' => $tenant->id, 'property_id' => $property->id, 'room_id' => $room->id,
            'start_date' => today()->startOfMonth(), 'end_date' => today()->addYear(), 'rental_cycle' => 'monthly',
            'rental_duration' => 12, 'rental_price' => 1250000, 'deposit_amount' => 1250000,
            'administration_fee' => 0, 'due_day' => 5, 'late_fee_type' => 'fixed', 'late_fee_amount' => 0,
            'status' => 'active', 'created_by' => $owner->id,
        ]);
        $bill = Bill::updateOrCreate(['bill_number' => 'BILL-BUDI-001'], [
            'tenant_id' => $tenant->id, 'rental_contract_id' => $contract->id, 'property_id' => $property->id, 'room_id' => $room->id,
            'billing_period_start' => today()->startOfMonth(), 'billing_period_end' => today()->endOfMonth(),
            'bill_date' => today(), 'due_date' => today()->addDays(7), 'subtotal' => 1250000, 'discount' => 0,
            'late_fee' => 0, 'total_amount' => 1250000, 'paid_amount' => 1250000, 'remaining_amount' => 0,
            'status' => 'paid', 'created_by' => $owner->id,
        ]);
        $method = PaymentMethod::updateOrCreate(['company_id' => $company->id, 'code' => 'BUDI-CASH'], [
            'name' => 'Tunai Budi', 'type' => 'cash', 'is_active' => true,
        ]);
        Payment::updateOrCreate(['payment_number' => 'PAY-BUDI-001'], [
            'bill_id' => $bill->id, 'tenant_id' => $tenant->id, 'payment_method_id' => $method->id,
            'payment_date' => today(), 'amount' => 1250000, 'status' => 'verified',
            'verified_by' => $owner->id, 'verified_at' => now(), 'created_by' => $owner->id,
        ]);
        MaintenanceRequest::updateOrCreate(['request_number' => 'MNT-BUDI-001'], [
            'property_id' => $property->id, 'room_id' => $room->id, 'tenant_id' => $tenant->id,
            'category' => 'general', 'title' => 'Perawatan Demo Budi', 'description' => 'Data acceptance Company Budi',
            'priority' => 'low', 'status' => 'reported', 'reported_at' => now(), 'created_by' => $owner->id,
        ]);
        Inventory::updateOrCreate(['property_id' => $property->id, 'code' => 'INV-BUDI-001'], [
            'room_id' => $room->id, 'name' => 'Inventaris Demo Budi', 'category' => 'furniture',
            'quantity' => 1, 'unit' => 'unit', 'condition' => 'good', 'purchase_price' => 750000, 'status' => 'active',
        ]);
    }
}
