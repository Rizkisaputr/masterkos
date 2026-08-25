<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Bill;
use App\Models\BillCategory;
use App\Models\Building;
use App\Models\CheckIn;
use App\Models\CheckOut;
use App\Models\Company;
use App\Models\CompanyUser;
use App\Models\Deposit;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Facility;
use App\Models\Floor;
use App\Models\Inventory;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Property;
use App\Models\ProspectiveTenant;
use App\Models\RentalContract;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UserLocation;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@kosmanager.test')->first();
        $owner = User::where('email', 'owner@kosmanager.test')->first();
        $staff = User::where('email', 'staff@kosmanager.test')->first();

        if (! $admin || ! $admin->hasRole('superadmin')) {
            throw new RuntimeException('Akun development admin@kosmanager.test dengan role superadmin harus dibuat sebelum DemoDataSeeder.');
        }

        DB::transaction(function () use ($admin, $owner, $staff): void {
            $company = Company::updateOrCreate(['code' => 'JUMONO'], [
                'name' => 'Jumono',
                'slug' => 'jumono',
                'status' => 'active',
                'owner_name' => 'Jumono',
            ]);

            CompanyUser::updateOrCreate(
                ['company_id' => $company->id, 'user_id' => $admin->id],
                [
                    'membership_type' => 'customer',
                    'status' => 'active',
                    'is_default' => true,
                    'assigned_by' => $admin->id,
                    'joined_at' => now(),
                    'revoked_at' => null,
                ],
            );

            $property = Property::updateOrCreate(['code' => 'KML-JKS'], [
                'company_id' => $company->id,
                'name' => 'Kos Melati',
                'slug' => 'kos-melati-jakarta-selatan',
                'address' => 'Jl. Melati Raya No. 17',
                'province' => 'DKI Jakarta',
                'city' => 'Jakarta Selatan',
                'district' => 'Kebayoran Baru',
                'village' => 'Gandaria Utara',
                'postal_code' => '12140',
                'latitude' => -6.2441100,
                'longitude' => 106.7904200,
                'phone' => '02170001001',
                'email' => 'melati@kosmanager.test',
                'manager_name' => 'Jumono',
                'description' => 'Kos putra dan putri yang nyaman, aman, dan dekat kawasan perkantoran Jakarta Selatan.',
                'is_active' => true,
            ]);

            foreach (array_filter([$admin, $owner, $staff]) as $user) {
                UserLocation::firstOrCreate(['user_id' => $user->id, 'property_id' => $property->id], ['is_primary' => true]);
            }

            $building = Building::updateOrCreate(['code' => 'KML-A'], [
                'property_id' => $property->id,
                'name' => 'Gedung A',
                'description' => 'Bangunan utama Kos Melati dengan dua lantai.',
                'total_floors' => 2,
                'is_active' => true,
            ]);
            $floor1 = Floor::updateOrCreate(['building_id' => $building->id, 'floor_number' => 1], ['name' => 'Lantai 1', 'is_active' => true]);
            $floor2 = Floor::updateOrCreate(['building_id' => $building->id, 'floor_number' => 2], ['name' => 'Lantai 2', 'is_active' => true]);

            $standard = RoomType::updateOrCreate(['company_id' => $company->id, 'code' => 'STD'], [
                'name' => 'Standard', 'slug' => 'standard', 'description' => 'Kamar nyaman untuk satu penghuni.',
                'default_capacity' => 1, 'default_size' => 12, 'bathroom_type' => 'shared',
                'daily_price' => 150000, 'weekly_price' => 600000, 'monthly_price' => 1000000,
                'quarterly_price' => 2850000, 'semiannual_price' => 5500000, 'annual_price' => 10500000,
                'default_deposit' => 1000000, 'administration_fee' => 100000, 'is_active' => true,
            ]);
            $premium = RoomType::updateOrCreate(['company_id' => $company->id, 'code' => 'PRM'], [
                'name' => 'Premium', 'slug' => 'premium', 'description' => 'Kamar ber-AC dengan kamar mandi dalam.',
                'default_capacity' => 1, 'default_size' => 16, 'bathroom_type' => 'private',
                'daily_price' => 225000, 'weekly_price' => 900000, 'monthly_price' => 1500000,
                'quarterly_price' => 4300000, 'semiannual_price' => 8400000, 'annual_price' => 16200000,
                'default_deposit' => 1500000, 'administration_fee' => 150000, 'is_active' => true,
            ]);

            $facilities = collect([
                ['code' => 'WIFI', 'name' => 'WiFi', 'facility_type' => 'public'],
                ['code' => 'AC', 'name' => 'AC', 'facility_type' => 'room'],
                ['code' => 'KMD', 'name' => 'Kamar Mandi Dalam', 'facility_type' => 'room'],
                ['code' => 'PRK', 'name' => 'Parkir', 'facility_type' => 'public'],
                ['code' => 'CCTV', 'name' => 'CCTV', 'facility_type' => 'public'],
            ])->mapWithKeys(function (array $data) use ($company) {
                $facility = Facility::updateOrCreate(
                    ['company_id' => $company->id, 'code' => $data['code']],
                    [...$data, 'additional_cost' => 0, 'is_active' => true],
                );

                return [$data['code'] => $facility];
            });
            $standard->facilities()->sync([
                $facilities['WIFI']->id => ['quantity' => 1],
            ]);
            $premium->facilities()->sync([
                $facilities['WIFI']->id => ['quantity' => 1],
                $facilities['AC']->id => ['quantity' => 1],
                $facilities['KMD']->id => ['quantity' => 1],
            ]);

            $roomStatuses = [
                '101' => 'available', '102' => 'occupied', '103' => 'reserved', '104' => 'available', '105' => 'occupied',
                '201' => 'occupied', '202' => 'available', '203' => 'available', '204' => 'reserved', '205' => 'occupied',
            ];
            $rooms = collect();
            foreach ($roomStatuses as $number => $status) {
                $isPremium = in_array($number, ['102', '105', '201', '204', '205'], true);
                $type = $isPremium ? $premium : $standard;
                $floor = str_starts_with($number, '1') ? $floor1 : $floor2;
                $rooms[$number] = Room::updateOrCreate(
                    ['property_id' => $property->id, 'code' => $number],
                    [
                        'building_id' => $building->id, 'floor_id' => $floor->id, 'room_type_id' => $type->id,
                        'room_number' => $number, 'name' => 'Kamar '.$number, 'size' => $isPremium ? 16 : 12,
                        'capacity' => 1, 'current_price' => $isPremium ? 1500000 : 1000000,
                        'deposit_amount' => $isPremium ? 1500000 : 1000000, 'status' => $status,
                        'condition' => 'good', 'description' => 'Kamar '.$number.' Gedung A', 'is_active' => true,
                    ]
                );
            }

            $paymentMethods = collect([
                ['code' => 'BCA', 'name' => 'Transfer BCA', 'type' => 'bank_transfer', 'account_name' => 'Jumono', 'account_number' => '8880001112', 'bank_name' => 'BCA'],
                ['code' => 'CASH', 'name' => 'Tunai', 'type' => 'cash'],
                ['code' => 'QRIS', 'name' => 'QRIS Kos Melati', 'type' => 'qris', 'account_name' => 'Kos Melati'],
            ])->mapWithKeys(function (array $data) {
                $method = PaymentMethod::updateOrCreate(['code' => $data['code']], [...$data, 'is_active' => true]);

                return [$data['code'] => $method];
            });

            foreach ([
                ['SEWA', 'Sewa Kamar', true], ['LISTRIK', 'Listrik', true], ['AIR', 'Air', true], ['DENDA', 'Denda', false],
            ] as [$code, $name, $recurring]) {
                BillCategory::updateOrCreate(['code' => $code], ['name' => $name, 'is_recurring' => $recurring, 'is_active' => true]);
            }
            $expenseCategories = collect([
                ['LST', 'Listrik'], ['AIR', 'Air'], ['PRB', 'Perbaikan'], ['KBR', 'Kebersihan'], ['INT', 'Internet'],
            ])->mapWithKeys(function (array $data) {
                $category = ExpenseCategory::updateOrCreate(['code' => $data[0]], ['name' => $data[1], 'is_active' => true]);

                return [$data[0] => $category];
            });

            $prospects = collect([
                ['DM-CP-001', 'Andi Pratama', '081200001101', 'andi.pratama@example.test', $premium->id, 'reserved', now()->addDays(10)],
                ['DM-CP-002', 'Siti Rahma', '081200001102', 'siti.rahma@example.test', $premium->id, 'reserved', now()->addDays(20)],
                ['DM-CP-003', 'Rudi Saputra', '081200001103', 'rudi.saputra@example.test', $standard->id, 'cancelled', now()->addDays(5)],
            ])->mapWithKeys(function (array $row) use ($property) {
                $prospect = ProspectiveTenant::updateOrCreate(['email' => $row[3]], [
                    'property_id' => $property->id, 'room_type_id' => $row[4], 'name' => $row[1], 'phone' => $row[2],
                    'source' => 'website', 'gender' => $row[0] === 'DM-CP-002' ? 'female' : 'male',
                    'occupation' => 'Karyawan Swasta', 'origin_city' => 'Jakarta',
                    'planned_check_in_date' => $row[6], 'lead_source' => 'website', 'status' => $row[5],
                    'notes' => 'Data calon penghuni demo.',
                ]);

                return [$row[0] => $prospect];
            });

            Reservation::updateOrCreate(['reservation_number' => 'RSV-DEMO-001'], [
                'prospective_tenant_id' => $prospects['DM-CP-001']->id, 'property_id' => $property->id, 'room_id' => $rooms['103']->id,
                'planned_check_in_date' => now()->addDays(10), 'planned_check_out_date' => now()->addYear()->addDays(10),
                'rental_cycle' => 'monthly', 'rental_duration' => 12, 'rental_price' => 1000000,
                'down_payment' => 500000, 'deposit_amount' => 1000000, 'payment_deadline' => now()->addDays(3),
                'status' => 'confirmed', 'notes' => 'Reservasi aktif kamar 103.', 'created_by' => $admin->id,
            ]);
            Reservation::updateOrCreate(['reservation_number' => 'RSV-DEMO-002'], [
                'prospective_tenant_id' => $prospects['DM-CP-002']->id, 'property_id' => $property->id, 'room_id' => $rooms['204']->id,
                'planned_check_in_date' => now()->addDays(20), 'planned_check_out_date' => now()->addYear()->addDays(20),
                'rental_cycle' => 'monthly', 'rental_duration' => 12, 'rental_price' => 1500000,
                'down_payment' => 750000, 'deposit_amount' => 1500000, 'payment_deadline' => now()->addDays(5),
                'status' => 'paid', 'notes' => 'Menunggu konfirmasi akhir kamar 204.', 'created_by' => $admin->id,
            ]);
            Reservation::updateOrCreate(['reservation_number' => 'RSV-DEMO-003'], [
                'prospective_tenant_id' => $prospects['DM-CP-003']->id, 'property_id' => $property->id, 'room_id' => $rooms['104']->id,
                'planned_check_in_date' => now()->addDays(5), 'rental_cycle' => 'monthly', 'rental_duration' => 6,
                'rental_price' => 1000000, 'down_payment' => 0, 'deposit_amount' => 1000000,
                'status' => 'cancelled', 'notes' => 'Dibatalkan oleh calon penghuni.', 'created_by' => $admin->id,
            ]);

            $tenantRows = [
                '102' => ['TNT-DEMO-001', 'Bima Kurniawan', 'active', '081300001201', 'bima.kurniawan@example.test'],
                '105' => ['TNT-DEMO-002', 'Citra Lestari', 'active', '081300001202', 'citra.lestari@example.test'],
                '201' => ['TNT-DEMO-003', 'Deni Setiawan', 'active', '081300001203', 'deni.setiawan@example.test'],
                '205' => ['TNT-DEMO-004', 'Eka Wulandari', 'active', '081300001204', 'eka.wulandari@example.test'],
                '104' => ['TNT-DEMO-005', 'Farhan Maulana', 'checked_out', '081300001205', 'farhan.maulana@example.test'],
            ];
            $tenants = collect();
            foreach ($tenantRows as $roomNumber => $row) {
                $tenants[$roomNumber] = Tenant::updateOrCreate(['tenant_number' => $row[0]], [
                    'name' => $row[1], 'phone' => $row[3], 'email' => $row[4], 'status' => $row[2],
                    'birth_place' => 'Jakarta', 'birth_date' => Carbon::create(1995, (int) substr($roomNumber, -1) + 1, 12),
                    'gender' => in_array($roomNumber, ['105', '205'], true) ? 'female' : 'male',
                    'origin_address' => 'Alamat dummy untuk pengembangan aplikasi.', 'occupation' => 'Karyawan Swasta',
                    'institution' => 'Perusahaan Demo', 'emergency_contact_name' => 'Kontak Darurat Demo',
                    'emergency_contact_phone' => '081399990000', 'notes' => 'Data penghuni demo, bukan data pribadi nyata.',
                ]);
            }

            $contracts = collect();
            foreach (['102', '105', '201', '205'] as $index => $roomNumber) {
                $price = (float) $rooms[$roomNumber]->current_price;
                $contracts[$roomNumber] = RentalContract::updateOrCreate(['contract_number' => 'CTR-DEMO-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT)], [
                    'tenant_id' => $tenants[$roomNumber]->id, 'property_id' => $property->id, 'room_id' => $rooms[$roomNumber]->id,
                    'start_date' => now()->subMonths($index + 2)->startOfMonth(), 'end_date' => now()->addMonths(10 - $index)->endOfMonth(),
                    'rental_cycle' => 'monthly', 'rental_duration' => 12, 'rental_price' => $price,
                    'deposit_amount' => $price, 'administration_fee' => 100000, 'due_day' => 5,
                    'late_fee_type' => 'fixed', 'late_fee_amount' => 25000, 'status' => 'active',
                    'notes' => 'Kontrak aktif demo kamar '.$roomNumber, 'created_by' => $admin->id,
                    'approved_by' => $admin->id, 'approved_at' => now()->subMonths($index + 2),
                ]);
            }
            $contracts['104'] = RentalContract::updateOrCreate(['contract_number' => 'CTR-DEMO-005'], [
                'tenant_id' => $tenants['104']->id, 'property_id' => $property->id, 'room_id' => $rooms['104']->id,
                'start_date' => now()->subYear()->startOfMonth(), 'end_date' => now()->subMonth()->endOfMonth(),
                'rental_cycle' => 'monthly', 'rental_duration' => 11, 'rental_price' => 1000000,
                'deposit_amount' => 1000000, 'administration_fee' => 100000, 'due_day' => 5,
                'late_fee_type' => 'fixed', 'late_fee_amount' => 25000, 'status' => 'completed',
                'notes' => 'Kontrak selesai dan penghuni sudah checkout.', 'created_by' => $admin->id,
                'approved_by' => $admin->id, 'approved_at' => now()->subYear(),
            ]);

            foreach ($contracts as $roomNumber => $contract) {
                CheckIn::updateOrCreate(['rental_contract_id' => $contract->id], [
                    'tenant_id' => $contract->tenant_id, 'room_id' => $contract->room_id,
                    'check_in_at' => Carbon::parse($contract->start_date)->setTime(9, 0),
                    'room_condition' => 'Kondisi kamar baik dan inventaris lengkap.',
                    'initial_electricity_meter' => 100 + (int) $roomNumber, 'initial_water_meter' => 20,
                    'key_quantity' => 2, 'deposit_received' => $contract->deposit_amount,
                    'inspection_notes' => 'Serah terima kamar demo.', 'handled_by' => $admin->id,
                ]);
            }
            CheckOut::updateOrCreate(['rental_contract_id' => $contracts['104']->id], [
                'tenant_id' => $tenants['104']->id, 'room_id' => $rooms['104']->id,
                'check_out_at' => now()->subMonth()->endOfMonth()->setTime(10, 0),
                'room_condition' => 'Kamar dikembalikan dalam kondisi baik.',
                'final_electricity_meter' => 410, 'final_water_meter' => 55,
                'damage_cost' => 0, 'unpaid_bill_amount' => 0, 'deposit_amount' => 1000000,
                'deposit_deduction' => 0, 'deposit_refund' => 1000000,
                'inspection_notes' => 'Kunci lengkap dan tidak ada kerusakan.', 'handled_by' => $admin->id,
            ]);

            $billDefinitions = [
                ['102', 'PAID', 1500000, 1500000, 'paid'],
                ['105', 'UNPAID', 1500000, 0, 'unpaid'],
                ['201', 'PARTIAL', 1500000, 750000, 'partial'],
                ['205', 'PAID', 1500000, 1500000, 'paid'],
                ['104', 'HISTORY', 1000000, 1000000, 'paid'],
            ];
            foreach ($billDefinitions as $index => [$roomNumber, $suffix, $total, $paid, $status]) {
                $contract = $contracts[$roomNumber];
                $period = $roomNumber === '104' ? now()->subMonths(2) : now()->startOfMonth();
                $bill = Bill::updateOrCreate(['bill_number' => 'INV-DEMO-'.$roomNumber.'-'.$suffix], [
                    'tenant_id' => $contract->tenant_id, 'rental_contract_id' => $contract->id,
                    'property_id' => $property->id, 'room_id' => $contract->room_id,
                    'billing_period_start' => $period->copy()->startOfMonth(), 'billing_period_end' => $period->copy()->endOfMonth(),
                    'bill_date' => $period->copy()->startOfMonth(), 'due_date' => $period->copy()->day(5),
                    'subtotal' => $total, 'discount' => 0, 'late_fee' => 0, 'total_amount' => $total,
                    'paid_amount' => $paid, 'remaining_amount' => $total - $paid, 'status' => $status,
                    'notes' => 'Tagihan sewa demo kamar '.$roomNumber, 'created_by' => $admin->id,
                ]);
                if ($paid > 0) {
                    Payment::updateOrCreate(['payment_number' => 'PAY-DEMO-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT)], [
                        'bill_id' => $bill->id, 'tenant_id' => $contract->tenant_id,
                        'payment_method_id' => $index % 2 === 0 ? $paymentMethods['BCA']->id : $paymentMethods['QRIS']->id,
                        'payment_date' => $period->copy()->day(3), 'amount' => $paid,
                        'reference_number' => 'REF-DEMO-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                        'status' => 'verified', 'verified_by' => $admin->id, 'verified_at' => $period->copy()->day(3)->setTime(10, 0),
                        'notes' => $status === 'partial' ? 'Pembayaran sebagian.' : 'Pembayaran lunas.', 'created_by' => $admin->id,
                    ]);
                }
            }

            foreach ($contracts as $index => $contract) {
                $isCompleted = $contract->status->value === 'completed';
                Deposit::updateOrCreate(['deposit_number' => 'DEP-DEMO-'.str_pad((string) ($contract->id), 3, '0', STR_PAD_LEFT)], [
                    'tenant_id' => $contract->tenant_id, 'rental_contract_id' => $contract->id, 'room_id' => $contract->room_id,
                    'amount' => $contract->deposit_amount, 'received_date' => $contract->start_date,
                    'payment_method_id' => $paymentMethods['BCA']->id,
                    'status' => $isCompleted ? 'fully_refunded' : 'held', 'deduction_amount' => 0,
                    'refund_amount' => $isCompleted ? $contract->deposit_amount : 0,
                    'refund_date' => $isCompleted ? now()->subMonth()->endOfMonth() : null,
                    'notes' => $isCompleted ? 'Deposit telah dikembalikan penuh.' : 'Deposit ditahan selama kontrak aktif.',
                    'created_by' => $admin->id,
                ]);
            }

            $expenses = [
                ['001', 'LST', 'Tagihan listrik area bersama', 850000, 12],
                ['002', 'AIR', 'Tagihan air bulan berjalan', 425000, 10],
                ['003', 'PRB', 'Penggantian komponen AC kamar 102', 375000, 8],
                ['004', 'KBR', 'Jasa kebersihan mingguan', 600000, 5],
                ['005', 'INT', 'Langganan internet bulanan', 550000, 3],
            ];
            foreach ($expenses as [$number, $categoryCode, $description, $amount, $daysAgo]) {
                Expense::updateOrCreate(['expense_number' => 'EXP-DEMO-'.$number], [
                    'property_id' => $property->id, 'expense_category_id' => $expenseCategories[$categoryCode]->id,
                    'expense_date' => now()->subDays($daysAgo), 'description' => $description, 'amount' => $amount,
                    'payment_method_id' => $paymentMethods['BCA']->id, 'recipient' => 'Vendor Demo',
                    'status' => 'paid', 'approved_by' => $admin->id, 'approved_at' => now()->subDays($daysAgo),
                    'notes' => 'Pengeluaran operasional demo.', 'created_by' => $admin->id,
                ]);
            }

            $maintenance = [
                ['001', '102', 'electrical', 'Perbaikan AC kamar 102', 'high', 'completed', 375000],
                ['002', '105', 'plumbing', 'Perbaikan keran kamar 105', 'medium', 'in_progress', 0],
                ['003', null, 'general', 'Perawatan fasilitas umum', 'low', 'scheduled', 0],
            ];
            foreach ($maintenance as $index => [$number, $roomNumber, $category, $title, $priority, $status, $actualCost]) {
                MaintenanceRequest::updateOrCreate(['request_number' => 'MNT-DEMO-'.$number], [
                    'property_id' => $property->id, 'room_id' => $roomNumber ? $rooms[$roomNumber]->id : null,
                    'tenant_id' => $roomNumber && isset($tenants[$roomNumber]) ? $tenants[$roomNumber]->id : null,
                    'category' => $category, 'title' => $title, 'description' => $title.' untuk dataset demo.',
                    'priority' => $priority, 'status' => $status, 'reported_at' => now()->subDays(12 - $index * 3),
                    'scheduled_at' => now()->subDays(10 - $index * 3),
                    'started_at' => in_array($status, ['in_progress', 'completed'], true) ? now()->subDays(9 - $index * 3) : null,
                    'completed_at' => $status === 'completed' ? now()->subDays(8) : null,
                    'assigned_to' => $staff?->id, 'estimated_cost' => $actualCost ?: 250000, 'actual_cost' => $actualCost,
                    'resolution' => $status === 'completed' ? 'Komponen rusak diganti dan unit diuji normal.' : null,
                    'created_by' => $admin->id,
                ]);
            }

            $inventoryRows = [
                ['KSR-001', 'Kasur Single', 'furniture', 10, 'unit', 850000, null],
                ['LMR-001', 'Lemari Dua Pintu', 'furniture', 10, 'unit', 1100000, null],
                ['MJA-001', 'Meja Belajar', 'furniture', 10, 'unit', 450000, null],
                ['KRS-001', 'Kursi Belajar', 'furniture', 10, 'unit', 250000, null],
                ['AC-001', 'AC 1 PK', 'electronic', 5, 'unit', 3500000, '102'],
                ['CCTV-001', 'Kamera CCTV', 'security', 6, 'unit', 900000, null],
            ];
            foreach ($inventoryRows as $index => [$code, $name, $category, $quantity, $unit, $price, $roomNumber]) {
                Inventory::updateOrCreate(['code' => $code], [
                    'property_id' => $property->id, 'room_id' => $roomNumber ? $rooms[$roomNumber]->id : null,
                    'name' => $name, 'category' => $category, 'quantity' => $quantity, 'unit' => $unit,
                    'condition' => 'good', 'purchase_date' => now()->subMonths(18 - $index), 'purchase_price' => $price,
                    'warranty_expired_at' => $category === 'electronic' || $category === 'security' ? now()->addMonths(6 + $index) : null,
                    'status' => 'available', 'notes' => 'Inventaris demo Kos Melati.',
                ]);
            }

            $announcements = [
                ['Jadwal Pembayaran Sewa', 'Pembayaran sewa dilakukan paling lambat tanggal 5 setiap bulan.'],
                ['Jadwal Kebersihan', 'Pembersihan area bersama dilakukan setiap Selasa dan Jumat pukul 09.00 WIB.'],
                ['Peraturan Parkir', 'Parkir kendaraan sesuai nomor kamar dan pastikan kendaraan selalu terkunci.'],
            ];
            foreach ($announcements as $index => [$title, $content]) {
                Announcement::updateOrCreate(['title' => $title], [
                    'content' => $content, 'target_type' => 'property', 'property_id' => $property->id,
                    'published_at' => now()->subDays(7 - $index), 'expired_at' => now()->addMonths(3),
                    'is_active' => true, 'created_by' => $admin->id,
                ]);
            }
        });
    }
}
