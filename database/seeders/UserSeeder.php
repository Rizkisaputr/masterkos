<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::firstOrCreate(
            ['email' => 'owner@kosmanager.test'],
            ['name' => 'Jumono (Pemilik)', 'phone' => '081234567890', 'password' => Hash::make('password'), 'is_active' => true]
        );
        $owner->assignRole('owner');

        $superadmin = User::firstOrCreate(
            ['email' => 'superadmin@kosmanager.test'],
            ['name' => 'Super Admin', 'phone' => '081234567891', 'password' => Hash::make('password'), 'is_active' => true]
        );
        $superadmin->assignRole('superadmin');

        $admin1 = User::firstOrCreate(
            ['email' => 'admin@kosmanager.test'],
            ['name' => 'Admin Utama', 'phone' => '081234567892', 'password' => Hash::make('password'), 'is_active' => true]
        );
        $admin1->syncRoles(['superadmin']);

        $admin2 = User::firstOrCreate(
            ['email' => 'finance@kosmanager.test'],
            ['name' => 'Admin Keuangan', 'phone' => '081234567893', 'password' => Hash::make('password'), 'is_active' => true]
        );
        $admin2->assignRole('admin');

        $manager1 = User::firstOrCreate(
            ['email' => 'manager.a@kosmanager.test'],
            ['name' => 'Manager Kos A', 'phone' => '081234567894', 'password' => Hash::make('password'), 'is_active' => true]
        );
        $manager1->assignRole('branch_manager');

        $manager2 = User::firstOrCreate(
            ['email' => 'manager.b@kosmanager.test'],
            ['name' => 'Manager Kos B', 'phone' => '081234567895', 'password' => Hash::make('password'), 'is_active' => true]
        );
        $manager2->assignRole('branch_manager');

        $staff1 = User::firstOrCreate(
            ['email' => 'staff@kosmanager.test'],
            ['name' => 'Staff Operasional', 'phone' => '081234567896', 'password' => Hash::make('password'), 'is_active' => true]
        );
        $staff1->assignRole('staff');

        $tenantUser = User::firstOrCreate(
            ['email' => 'tenant@kosmanager.test'],
            ['name' => 'Penghuni Contoh', 'phone' => '081234567897', 'password' => Hash::make('password'), 'is_active' => true]
        );
        $tenantUser->assignRole('tenant');
    }
}
