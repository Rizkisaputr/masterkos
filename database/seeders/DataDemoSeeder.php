<?php

namespace Database\Seeders;

use App\Models\Property;
use App\Models\Building;
use App\Models\Floor;
use App\Models\RoomType;
use App\Models\Facility;
use App\Models\Room;
use App\Models\ProspectiveTenant;
use App\Models\Reservation;
use App\Models\Tenant;
use App\Models\RentalContract;
use App\Models\CheckIn;
use App\Models\CheckOut;
use App\Models\Bill;
use App\Models\Payment;
use App\Models\Deposit;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\PaymentMethod;
use App\Models\MaintenanceRequest;
use App\Models\Announcement;
use App\Models\Inventory;
use App\Models\User;
use App\Models\BillCategory;
use Illuminate\Database\Seeder;

class DataDemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@kosmanager.test')->first();
        $staff = User::where('email', 'staff@kosmanager.test')->first();
        if (!$admin) return;

        // Payment Methods
        PaymentMethod::create(['code' => 'TRF', 'name' => 'Transfer Bank', 'type' => 'bank_transfer', 'is_active' => true]);
        PaymentMethod::create(['code' => 'TNL', 'name' => 'Tunai', 'type' => 'cash', 'is_active' => true]);
        PaymentMethod::create(['code' => 'QRS', 'name' => 'QRIS', 'type' => 'qris', 'is_active' => true]);

        // Expense Categories
        ExpenseCategory::create(['code' => 'LST', 'name' => 'Listrik', 'is_active' => true]);
        ExpenseCategory::create(['code' => 'AIR', 'name' => 'Air', 'is_active' => true]);
        ExpenseCategory::create(['code' => 'KBR', 'name' => 'Kebersihan', 'is_active' => true]);

        // Bill Categories
        BillCategory::create(['code' => 'SEW', 'name' => 'Sewa Kamar', 'is_active' => true]);
        BillCategory::create(['code' => 'LST', 'name' => 'Listrik', 'is_active' => true]);
        BillCategory::create(['code' => 'AIR', 'name' => 'Air', 'is_active' => true]);

        // Facilities
        $ac = Facility::create(['code' => 'AC', 'name' => 'AC', 'facility_type' => 'room', 'is_active' => true]);
        $kipas = Facility::create(['code' => 'KPS', 'name' => 'Kipas Angin', 'facility_type' => 'room', 'is_active' => true]);
        $kasur = Facility::create(['code' => 'KSR', 'name' => 'Kasur', 'facility_type' => 'room', 'is_active' => true]);
        $lemari = Facility::create(['code' => 'LMR', 'name' => 'Lemari', 'facility_type' => 'room', 'is_active' => true]);
        $meja = Facility::create(['code' => 'MJK', 'name' => 'Meja Belajar', 'facility_type' => 'room', 'is_active' => true]);
        $wifi = Facility::create(['code' => 'WFI', 'name' => 'WiFi', 'facility_type' => 'public', 'is_active' => true]);
        $parkir = Facility::create(['code' => 'PRK', 'name' => 'Parkir Motor', 'facility_type' => 'public', 'is_active' => true]);
        $dapur = Facility::create(['code' => 'DPR', 'name' => 'Dapur Bersama', 'facility_type' => 'public', 'is_active' => true]);
        $laundry = Facility::create(['code' => 'LND', 'name' => 'Laundry', 'facility_type' => 'service', 'is_active' => true]);

        // Properties
        $prop1 = Property::create([
            'code' => 'KOS-A', 'name' => 'Kos Mawar Indah', 'slug' => 'kos-mawar-indah', 'address' => 'Jl. Mawar No. 10', 'city' => 'Malang',
            'province' => 'Jawa Timur', 'phone' => '081234567890', 'email' => 'mawar@kos.test', 'description' => 'Kos nyaman dekat kampus',
            'is_active' => true,
        ]);
        $prop2 = Property::create([
            'code' => 'KOS-B', 'name' => 'Kos Melati Putih', 'slug' => 'kos-melati-putih', 'address' => 'Jl. Melati No. 25', 'city' => 'Malang',
            'province' => 'Jawa Timur', 'phone' => '081234567891', 'email' => 'melati@kos.test', 'description' => 'Kos eksklusif harga terjangkau',
            'is_active' => true,
        ]);

        // Buildings
        $b1 = Building::create(['property_id' => $prop1->id, 'code' => 'A1', 'name' => 'Gedung A', 'total_floors' => 3, 'is_active' => true]);
        $b2 = Building::create(['property_id' => $prop1->id, 'code' => 'A2', 'name' => 'Gedung B', 'total_floors' => 2, 'is_active' => true]);
        $b3 = Building::create(['property_id' => $prop2->id, 'code' => 'B1', 'name' => 'Gedung Utama', 'total_floors' => 2, 'is_active' => true]);

        // Floors for Building 1 (3 floors)
        $f1 = Floor::create(['building_id' => $b1->id, 'floor_number' => 1, 'name' => 'Lantai 1', 'is_active' => true]);
        $f2 = Floor::create(['building_id' => $b1->id, 'floor_number' => 2, 'name' => 'Lantai 2', 'is_active' => true]);
        $f3 = Floor::create(['building_id' => $b1->id, 'floor_number' => 3, 'name' => 'Lantai 3', 'is_active' => true]);
        // Building 2 (2 floors)
        $f4 = Floor::create(['building_id' => $b2->id, 'floor_number' => 1, 'name' => 'Lantai 1', 'is_active' => true]);
        $f5 = Floor::create(['building_id' => $b2->id, 'floor_number' => 2, 'name' => 'Lantai 2', 'is_active' => true]);
        // Building 3 (2 floors)
        $f6 = Floor::create(['building_id' => $b3->id, 'floor_number' => 1, 'name' => 'Lantai 1', 'is_active' => true]);
        $f7 = Floor::create(['building_id' => $b3->id, 'floor_number' => 2, 'name' => 'Lantai 2', 'is_active' => true]);

        // Room Types
        $rt1 = RoomType::create(['code' => 'STD', 'name' => 'Standar', 'slug' => 'standar', 'bathroom_type' => 'shared', 'monthly_price' => 750000, 'default_capacity' => 1, 'is_active' => true]);
        $rt2 = RoomType::create(['code' => 'VIP', 'name' => 'VIP', 'slug' => 'vip', 'bathroom_type' => 'private', 'monthly_price' => 1500000, 'default_capacity' => 2, 'is_active' => true]);
        $rt3 = RoomType::create(['code' => 'ECN', 'name' => 'Ekonomi', 'slug' => 'ekonomi', 'bathroom_type' => 'shared', 'monthly_price' => 500000, 'default_capacity' => 1, 'is_active' => true]);

        // Room Type Facilities
        $rt1->facilities()->sync([$kipas->id => ['quantity' => 1], $lemari->id => ['quantity' => 1], $meja->id => ['quantity' => 1]]);
        $rt2->facilities()->sync([$ac->id => ['quantity' => 1], $kasur->id => ['quantity' => 1], $lemari->id => ['quantity' => 1], $meja->id => ['quantity' => 1]]);
        $rt3->facilities()->sync([$kipas->id => ['quantity' => 1]]);

        // Rooms for Kos Mawar Indah
        // Building A1 Floors 1-3
        $rooms = [];
        $roomNum = 1;
        foreach ([$f1, $f2, $f3] as $floor) {
            for ($i = 1; $i <= 4; $i++) {
                $type = match (true) { $roomNum <= 4 => $rt2, $roomNum <= 8 => $rt1, default => $rt3 };
                $roomCode = $b1->code . '.' . $floor->floor_number . '.' . str_pad($i, 2, '0', STR_PAD_LEFT);
                $rooms[] = Room::create([
                    'property_id' => $prop1->id, 'building_id' => $b1->id, 'floor_id' => $floor->id,
                    'room_type_id' => $type->id, 'code' => $roomCode, 'room_number' => $roomCode,
                    'name' => 'Kamar ' . $roomNum, 'current_price' => $type->monthly_price,
                    'capacity' => $type->default_capacity, 'is_active' => true,
                ]);
                $roomNum++;
            }
        }
        // Building A2 Floors 1-2 (3 rooms each)
        foreach ([$f4, $f5] as $floor) {
            for ($i = 1; $i <= 3; $i++) {
                $roomCode = $b2->code . '.' . $floor->floor_number . '.' . str_pad($i, 2, '0', STR_PAD_LEFT);
                $rooms[] = Room::create([
                    'property_id' => $prop1->id, 'building_id' => $b2->id, 'floor_id' => $floor->id,
                    'room_type_id' => $rt1->id, 'code' => $roomCode, 'room_number' => $roomCode,
                    'name' => 'Kamar ' . $roomNum, 'current_price' => $rt1->monthly_price,
                    'capacity' => $rt1->default_capacity, 'is_active' => true,
                ]);
                $roomNum++;
            }
        }
        // Kos Melati Putih - Building B1 Floors 1-2 (3 rooms each)
        foreach ([$f6, $f7] as $floor) {
            for ($i = 1; $i <= 3; $i++) {
                $roomCode = $b3->code . '.' . $floor->floor_number . '.' . str_pad($i, 2, '0', STR_PAD_LEFT);
                $rooms[] = Room::create([
                    'property_id' => $prop2->id, 'building_id' => $b3->id, 'floor_id' => $floor->id,
                    'room_type_id' => $rt2->id, 'code' => $roomCode, 'room_number' => $roomCode,
                    'name' => 'Kamar ' . $roomNum, 'current_price' => $rt2->monthly_price,
                    'capacity' => $rt2->default_capacity, 'is_active' => true,
                ]);
                $roomNum++;
            }
        }

        // Prospects
        $prospect1 = ProspectiveTenant::create(['property_id' => $prop1->id, 'name' => 'Budi Santoso', 'phone' => '085111222333', 'email' => 'budi@email.com', 'status' => 'new', 'source' => 'walk_in']);
        $prospect2 = ProspectiveTenant::create(['property_id' => $prop1->id, 'name' => 'Siti Nurhaliza', 'phone' => '085444555666', 'email' => 'siti@email.com', 'status' => 'contacted', 'source' => 'referral']);
        $prospect3 = ProspectiveTenant::create(['property_id' => $prop2->id, 'name' => 'Ahmad Rizki', 'phone' => '085777888999', 'email' => 'ahmad@email.com', 'status' => 'converted', 'source' => 'online']);

        // Tenants
        $tenant1 = Tenant::create(['tenant_number' => 'T-2026-001', 'name' => 'Dewi Lestari', 'phone' => '081333444555', 'email' => 'dewi@email.com', 'identity_number' => '3501010101010001', 'status' => 'active']);
        $tenant2 = Tenant::create(['tenant_number' => 'T-2026-002', 'name' => 'Rudi Hermawan', 'phone' => '081666777888', 'email' => 'rudi@email.com', 'identity_number' => '3501010101010002', 'status' => 'active']);
        $tenant3 = Tenant::create(['tenant_number' => 'T-2026-003', 'name' => 'Ani Wijaya', 'phone' => '081999000111', 'email' => 'ani@email.com', 'identity_number' => '3501010101010003', 'status' => 'active']);

        // Rental Contracts
        $contract1 = RentalContract::create([
            'tenant_id' => $tenant1->id, 'property_id' => $prop1->id, 'room_id' => $rooms[0]->id,
            'contract_number' => 'CTR-2026-001', 'start_date' => now()->subMonths(3), 'end_date' => now()->addMonths(9),
            'rental_price' => 1500000, 'rental_duration' => 12, 'rental_cycle' => 'monthly',
            'status' => 'active', 'created_by' => $admin->id,
        ]);
        $contract2 = RentalContract::create([
            'tenant_id' => $tenant2->id, 'property_id' => $prop1->id, 'room_id' => $rooms[1]->id,
            'contract_number' => 'CTR-2026-002', 'start_date' => now()->subMonths(1), 'end_date' => now()->addMonths(11),
            'rental_price' => 1500000, 'rental_duration' => 12, 'rental_cycle' => 'monthly',
            'status' => 'active', 'created_by' => $admin->id,
        ]);
        $contract3 = RentalContract::create([
            'tenant_id' => $tenant3->id, 'property_id' => $prop2->id, 'room_id' => $rooms[18]->id,
            'contract_number' => 'CTR-2026-003', 'start_date' => now()->subMonths(6), 'end_date' => now()->addMonths(6),
            'rental_price' => 1500000, 'rental_duration' => 12, 'rental_cycle' => 'monthly',
            'status' => 'active', 'created_by' => $admin->id,
        ]);

        // Mark rooms as occupied
        $rooms[0]->update(['status' => 'occupied']);
        $rooms[1]->update(['status' => 'occupied']);
        $rooms[18]->update(['status' => 'occupied']);

        // Check-ins
        CheckIn::create(['tenant_id' => $tenant1->id, 'rental_contract_id' => $contract1->id, 'room_id' => $rooms[0]->id, 'check_in_at' => now()->subMonths(3), 'handled_by' => $admin->id]);
        CheckIn::create(['tenant_id' => $tenant2->id, 'rental_contract_id' => $contract2->id, 'room_id' => $rooms[1]->id, 'check_in_at' => now()->subMonths(1), 'handled_by' => $admin->id]);
        CheckIn::create(['tenant_id' => $tenant3->id, 'rental_contract_id' => $contract3->id, 'room_id' => $rooms[18]->id, 'check_in_at' => now()->subMonths(6), 'handled_by' => $admin->id]);

        // Bills (3 months for each active tenant)
        $paymentMethods = PaymentMethod::all();
        foreach ([$contract1, $contract2, $contract3] as $contract) {
            for ($m = 1; $m <= 3; $m++) {
                $billDate = now()->subMonths(3 - $m);
                $bill = Bill::create([
                    'rental_contract_id' => $contract->id, 'tenant_id' => $contract->tenant_id,
                    'property_id' => $contract->property_id, 'room_id' => $contract->room_id,
                    'bill_number' => 'BILL-' . $contract->contract_number . '-' . str_pad($m, 2, '0', STR_PAD_LEFT),
                    'billing_period_start' => $billDate->copy()->startOfMonth(),
                    'billing_period_end' => $billDate->copy()->endOfMonth(),
                    'bill_date' => $billDate,
                    'total_amount' => $contract->rental_price, 'due_date' => $billDate->copy()->addDays(10),
                    'status' => $m === 1 ? 'paid' : 'unpaid', 'created_by' => $admin->id,
                ]);
                if ($m === 1) {
                    Payment::create([
                        'payment_number' => 'PAY-' . $contract->contract_number . '-' . str_pad($m, 2, '0', STR_PAD_LEFT),
                        'bill_id' => $bill->id, 'tenant_id' => $contract->tenant_id,
                        'payment_date' => $billDate, 'amount' => $contract->rental_price,
                        'payment_method_id' => $paymentMethods[0]->id,
                        'status' => 'verified', 'created_by' => $admin->id,
                    ]);
                }
            }
        }

        // Deposits
        Deposit::create(['deposit_number' => 'DEP-2026-001', 'tenant_id' => $tenant1->id, 'rental_contract_id' => $contract1->id, 'room_id' => $rooms[0]->id, 'amount' => 1500000, 'received_date' => now()->subMonths(3), 'payment_method_id' => $paymentMethods[0]->id, 'status' => 'paid', 'created_by' => $admin->id]);
        Deposit::create(['deposit_number' => 'DEP-2026-002', 'tenant_id' => $tenant2->id, 'rental_contract_id' => $contract2->id, 'room_id' => $rooms[1]->id, 'amount' => 1500000, 'received_date' => now()->subMonths(1), 'payment_method_id' => $paymentMethods[1]->id, 'status' => 'paid', 'created_by' => $admin->id]);

        // Expenses
        $expCat = ExpenseCategory::first();
        Expense::create(['property_id' => $prop1->id, 'expense_category_id' => $expCat->id, 'expense_date' => now()->subDays(5), 'description' => 'Bayar listrik bulan ini', 'amount' => 450000, 'payment_method_id' => $paymentMethods[0]->id, 'expense_number' => 'EXP-2026-001', 'created_by' => $admin->id]);
        Expense::create(['property_id' => $prop2->id, 'expense_category_id' => $expCat->id, 'expense_date' => now()->subDays(3), 'description' => 'Bayar listrik', 'amount' => 350000, 'payment_method_id' => $paymentMethods[0]->id, 'expense_number' => 'EXP-2026-002', 'created_by' => $admin->id]);

        // Maintenance
        MaintenanceRequest::create(['request_number' => 'MTN-2026-001', 'property_id' => $prop1->id, 'room_id' => $rooms[2]->id, 'category' => 'plumbing', 'title' => 'Kran bocor', 'description' => 'Kran kamar mandi bocor perlu diperbaiki', 'priority' => 'medium', 'status' => 'reported', 'reported_at' => now()->subDays(2), 'created_by' => $admin->id]);
        MaintenanceRequest::create(['request_number' => 'MTN-2026-002', 'property_id' => $prop1->id, 'room_id' => $rooms[3]->id, 'category' => 'electrical', 'title' => 'Lampu mati', 'description' => 'Lampu kamar mati total', 'priority' => 'low', 'status' => 'completed', 'reported_at' => now()->subDays(10), 'completed_at' => now()->subDays(8), 'resolution' => 'Ganti ballast lampu', 'created_by' => $admin->id]);
        MaintenanceRequest::create(['request_number' => 'MTN-2026-003', 'property_id' => $prop2->id, 'category' => 'furniture', 'title' => 'Meja rusak', 'description' => 'Meja belajar di ruang bersama patah', 'priority' => 'high', 'status' => 'in_progress', 'reported_at' => now()->subDays(1), 'assigned_to' => $staff?->id, 'created_by' => $admin->id]);

        // Announcements
        Announcement::create(['title' => 'Pemberitahuan Kebersihan', 'content' => 'Mohon jaga kebersihan lingkungan kos. Buang sampah pada tempatnya.', 'target_type' => 'all', 'is_active' => true, 'published_at' => now(), 'created_by' => $admin->id]);
        Announcement::create(['title' => 'Jadwal Pembayaran', 'content' => 'Pembayaran kos bulan depan maksimal tanggal 10 setiap bulan.', 'target_type' => 'all', 'is_active' => true, 'published_at' => now(), 'created_by' => $admin->id]);

        // Inventory
        Inventory::create(['property_id' => $prop1->id, 'code' => 'INV-001', 'name' => 'Tabung Pemadam', 'quantity' => 3, 'unit' => 'unit', 'condition' => 'good', 'status' => 'available']);
        Inventory::create(['property_id' => $prop1->id, 'code' => 'INV-002', 'name' => 'Lampu Cadangan', 'quantity' => 10, 'unit' => 'buah', 'condition' => 'good', 'status' => 'available']);
        Inventory::create(['property_id' => $prop2->id, 'code' => 'INV-003', 'name' => 'Kursi Lipat', 'quantity' => 5, 'unit' => 'buah', 'condition' => 'minor_damage', 'status' => 'available']);
    }
}
