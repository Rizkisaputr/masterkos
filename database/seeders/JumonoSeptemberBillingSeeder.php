<?php

namespace Database\Seeders;

use App\Models\Bill;
use App\Models\Company;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use App\Support\CompanyPermissionTeamResolver;
use App\Support\TenantPortalPermissions;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Role;

class JumonoSeptemberBillingSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::where('code', 'JUMONO')->first();
        $property = Property::where('company_id', $company?->id)
            ->where('code', 'KML-JKS')
            ->first();
        $admin = User::where('email', 'admin@kosmanager.test')->first();

        if (! $company || ! $property || ! $admin) {
            throw new RuntimeException('Perusahaan Jumono, properti KML-JKS, atau admin demo tidak ditemukan.');
        }

        $tenantRole = Role::query()
            ->where('company_id', $company->id)
            ->where('name', TenantPortalPermissions::ROLE)
            ->first();

        if (! $tenantRole) {
            throw new RuntimeException('Role tenant perusahaan Jumono tidak ditemukan. Jalankan TenantPortalRoleSeeder.');
        }

        $rooms = Room::query()
            ->where('property_id', $property->id)
            ->whereIn('code', ['102', '104', '105', '201', '205'])
            ->with('roomType')
            ->orderByRaw("FIELD(code, '102', '105', '104', '201', '205')")
            ->get();

        if ($rooms->count() !== 5) {
            throw new RuntimeException('Lima kamar pengujian Kos Jumono tidak tersedia.');
        }

        DB::transaction(function () use ($admin, $company, $property, $rooms, $tenantRole): void {
            $oldTenantIds = Tenant::withTrashed()
                ->where('company_id', $company->id)
                ->pluck('id');

            if ($oldTenantIds->isNotEmpty()) {
                DB::table('bill_reminder_events')->whereIn('tenant_id', $oldTenantIds)->delete();
                DB::table('tenants')->whereIn('id', $oldTenantIds)->delete();
            }

            Room::where('property_id', $property->id)
                ->whereIn('status', ['occupied', 'will_be_available'])
                ->update(['status' => 'available']);

            $dueDate = CarbonImmutable::create(2026, 9, 1);
            $tenantRows = [
                ['TNT-JMN-001', 'Agus Setiawan', '081290010001', 'agus.jumono@example.test', 'monthly', 1],
                ['TNT-JMN-002', 'Dewi Anggraini', '081290010002', 'dewi.jumono@example.test', 'monthly', 1],
                ['TNT-JMN-003', 'Fajar Nugroho', '081290010003', 'fajar.jumono@example.test', 'quarterly', 3],
                ['TNT-JMN-004', 'Nadia Permata', '081290010004', 'nadia.jumono@example.test', 'quarterly', 3],
                ['TNT-JMN-005', 'Rizal Maulana', '081290010005', 'rizal.jumono@example.test', 'annual', 12],
            ];

            foreach ($tenantRows as $index => [$number, $name, $phone, $email, $cycle, $interval]) {
                $room = $rooms[$index];
                $priceColumn = match ($cycle) {
                    'quarterly' => 'quarterly_price',
                    'annual' => 'annual_price',
                    default => 'monthly_price',
                };
                $price = (float) ($room->roomType->{$priceColumn} ?: $room->current_price * $interval);

                $tenant = Tenant::create([
                    'company_id' => $company->id,
                    'tenant_number' => $number,
                    'name' => $name,
                    'phone' => $phone,
                    'email' => $email,
                    'birth_place' => 'Malang',
                    'birth_date' => CarbonImmutable::create(1993 + $index, 2 + $index, 10 + $index),
                    'gender' => in_array($index, [1, 3], true) ? 'female' : 'male',
                    'origin_address' => 'Alamat data pengujian Kos Jumono.',
                    'occupation' => 'Karyawan Swasta',
                    'emergency_contact_name' => 'Kontak Darurat '.$name,
                    'emergency_contact_phone' => '08129999000'.($index + 1),
                    'status' => 'active',
                    'portal_access_status' => 'active',
                    'portal_activated_at' => now(),
                    'notes' => 'Data pengujian tagihan jatuh tempo 1 September 2026.',
                ]);

                $user = User::withTrashed()->firstOrNew(['email' => $email]);
                $user->fill([
                    'name' => $name,
                    'phone' => $phone,
                    'password' => Hash::make('password'),
                    'is_active' => true,
                ]);
                $user->email_verified_at = now();
                $user->deleted_at = null;
                $user->save();

                $tenant->update(['user_id' => $user->id]);

                setPermissionsTeamId($company->id);
                $user->syncRoles([$tenantRole]);

                $contract = RentalContract::create([
                    'contract_number' => 'CTR-JMN-SEP-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                    'tenant_id' => $tenant->id,
                    'property_id' => $property->id,
                    'room_id' => $room->id,
                    'start_date' => $dueDate,
                    'end_date' => $dueDate->addYear()->subDay(),
                    'rental_cycle' => $cycle,
                    'rental_duration' => 12 / $interval,
                    'rental_price' => $price,
                    'deposit_amount' => $room->deposit_amount,
                    'administration_fee' => 0,
                    'due_day' => 1,
                    'billing_anchor_date' => $dueDate,
                    'billing_interval_months' => $interval,
                    'next_due_date' => $dueDate->addMonthsNoOverflow($interval),
                    'late_fee_type' => 'none',
                    'late_fee_amount' => 0,
                    'status' => 'active',
                    'notes' => 'Kontrak pengujian siklus '.$cycle.'.',
                    'created_by' => $admin->id,
                    'approved_by' => $admin->id,
                    'approved_at' => now(),
                ]);

                Bill::create([
                    'bill_number' => 'INV-JMN-SEP-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                    'tenant_id' => $tenant->id,
                    'rental_contract_id' => $contract->id,
                    'property_id' => $property->id,
                    'room_id' => $room->id,
                    'billing_period_start' => $dueDate,
                    'billing_period_end' => $dueDate->addMonthsNoOverflow($interval)->subDay(),
                    'bill_date' => $dueDate,
                    'due_date' => $dueDate,
                    'subtotal' => $price,
                    'discount' => 0,
                    'late_fee' => 0,
                    'total_amount' => $price,
                    'paid_amount' => 0,
                    'remaining_amount' => $price,
                    'status' => 'unpaid',
                    'notes' => 'Tagihan pengujian '.($cycle === 'quarterly' ? '3 bulanan' : $cycle).'.',
                    'created_by' => $admin->id,
                ]);

                $room->update(['status' => 'occupied']);
            }

            setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
        });
    }
}
