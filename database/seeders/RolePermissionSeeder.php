<?php

namespace Database\Seeders;

use App\Support\TenantPortalPermissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // Properties
            'create properties', 'edit properties', 'delete properties', 'view properties',
            // Buildings
            'create buildings', 'edit buildings', 'delete buildings', 'view buildings',
            // Floors
            'create floors', 'edit floors', 'delete floors', 'view floors',
            // Room Types
            'create room types', 'edit room types', 'delete room types', 'view room types',
            // Facilities
            'create facilities', 'edit facilities', 'delete facilities', 'view facilities',
            // Rooms
            'create rooms', 'edit rooms', 'delete rooms', 'view rooms',
            // Prospective Tenants
            'create prospective tenants', 'edit prospective tenants', 'delete prospective tenants', 'view prospective tenants',
            // Reservations
            'create reservations', 'edit reservations', 'delete reservations', 'view reservations',
            // Tenants
            'create tenants', 'edit tenants', 'delete tenants', 'view tenants',
            'create tenant documents', 'edit tenant documents', 'delete tenant documents', 'view tenant documents',
            // Contracts
            'create contracts', 'edit contracts', 'delete contracts', 'view contracts', 'approve contracts',
            // Contract Extensions
            'create contract extensions', 'edit contract extensions', 'delete contract extensions', 'view contract extensions',
            'approve contract extensions', 'reject contract extensions', 'cancel contract extensions',
            // Room Transfers
            'create room transfers', 'edit room transfers', 'delete room transfers', 'view room transfers',
            'approve room transfers', 'cancel room transfers',
            // Check In/Out
            'create check-ins', 'edit check-ins', 'delete check-ins', 'view check-ins',
            'create check-outs', 'edit check-outs', 'delete check-outs', 'view check-outs',
            // Bills
            'create bills', 'edit bills', 'delete bills', 'view bills', 'generate bills',
            // Payments
            'create payments', 'edit payments', 'delete payments', 'view payments', 'verify payments',
            // Deposits
            'create deposits', 'edit deposits', 'delete deposits', 'view deposits', 'refund deposits',
            // Meter Readings
            'create meter readings', 'edit meter readings', 'delete meter readings', 'view meter readings',
            // Expenses
            'create expenses', 'edit expenses', 'delete expenses', 'view expenses', 'approve expenses',
            // Inventories
            'create inventories', 'edit inventories', 'delete inventories', 'view inventories',
            // Maintenance
            'create maintenance', 'edit maintenance', 'delete maintenance', 'view maintenance',
            // Announcements
            'create announcements', 'edit announcements', 'delete announcements', 'view announcements',
            // Boarding Rules
            'create boarding rules', 'edit boarding rules', 'delete boarding rules', 'view boarding rules',
            // Payment Methods
            'create payment methods', 'edit payment methods', 'delete payment methods', 'view payment methods',
            // Expense Categories
            'create expense categories', 'edit expense categories', 'delete expense categories', 'view expense categories',
            // Bill Categories
            'create bill categories', 'edit bill categories', 'delete bill categories', 'view bill categories',
            // Reports
            'view reports', 'export reports',
            // Users & Roles
            'create users', 'edit users', 'delete users', 'view users', 'create roles', 'edit roles', 'delete roles', 'view roles',
            // Notifications
            'view notifications',
            // Settings
            'edit settings', 'view activity logs', 'delete activity logs',
            // Platform administration (never assign to Company roles)
            'manage platform companies',
            // Tenant Portal (separate from Company admin CRUD)
            ...TenantPortalPermissions::ALL,
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Create roles and assign permissions
        $superadmin = Role::firstOrCreate(['company_id' => null, 'name' => 'superadmin', 'guard_name' => 'web']);
        $superadmin->syncPermissions(Permission::all());

        $owner = Role::firstOrCreate(['company_id' => null, 'name' => 'owner', 'guard_name' => 'web']);
        $owner->syncPermissions(Permission::where('name', '!=', 'manage platform companies')->get());

        $admin = Role::firstOrCreate(['company_id' => null, 'name' => 'admin', 'guard_name' => 'web']);
        $admin->givePermissionTo([
            'create properties', 'edit properties', 'view properties',
            'create buildings', 'edit buildings', 'view buildings',
            'create floors', 'edit floors', 'view floors',
            'create room types', 'edit room types', 'view room types',
            'create facilities', 'edit facilities', 'view facilities',
            'create rooms', 'edit rooms', 'view rooms',
            'create prospective tenants', 'edit prospective tenants', 'delete prospective tenants', 'view prospective tenants',
            'create reservations', 'edit reservations', 'delete reservations', 'view reservations',
            'create tenants', 'edit tenants', 'delete tenants', 'view tenants',
            'create tenant documents', 'edit tenant documents', 'delete tenant documents', 'view tenant documents',
            'create contracts', 'edit contracts', 'delete contracts', 'view contracts',
            'create contract extensions', 'edit contract extensions', 'delete contract extensions', 'view contract extensions',
            'approve contract extensions', 'reject contract extensions', 'cancel contract extensions',
            'create room transfers', 'edit room transfers', 'delete room transfers', 'view room transfers',
            'approve room transfers', 'cancel room transfers',
            'create check-ins', 'edit check-ins', 'delete check-ins', 'view check-ins',
            'create check-outs', 'edit check-outs', 'delete check-outs', 'view check-outs',
            'create bills', 'edit bills', 'view bills',
            'create payments', 'edit payments', 'view payments', 'verify payments',
            'create deposits', 'edit deposits', 'view deposits', 'refund deposits',
            'create meter readings', 'edit meter readings', 'delete meter readings', 'view meter readings',
            'create expenses', 'edit expenses', 'delete expenses', 'view expenses',
            'create inventories', 'edit inventories', 'delete inventories', 'view inventories',
            'create maintenance', 'edit maintenance', 'delete maintenance', 'view maintenance',
            'create announcements', 'edit announcements', 'delete announcements', 'view announcements',
            'create boarding rules', 'edit boarding rules', 'delete boarding rules', 'view boarding rules',
            'view payment methods', 'view expense categories', 'view bill categories',
            'view reports', 'export reports',
            'view users', 'create users', 'edit users', 'delete users',
            'view roles', 'create roles', 'edit roles', 'delete roles',
            'view activity logs',
        ]);

        $branchManager = Role::firstOrCreate(['company_id' => null, 'name' => 'branch_manager', 'guard_name' => 'web']);
        $branchManager->givePermissionTo([
            'view properties', 'view buildings', 'view floors',
            'view room types', 'view facilities',
            'create rooms', 'edit rooms', 'view rooms',
            'create prospective tenants', 'edit prospective tenants', 'view prospective tenants',
            'create reservations', 'edit reservations', 'view reservations',
            'create tenants', 'edit tenants', 'view tenants',
            'create contracts', 'edit contracts', 'view contracts',
            'create check-ins', 'edit check-ins', 'view check-ins', 'create check-outs', 'edit check-outs', 'view check-outs',
            'create bills', 'edit bills', 'view bills',
            'create payments', 'edit payments', 'view payments', 'verify payments',
            'create deposits', 'edit deposits', 'view deposits',
            'create meter readings', 'edit meter readings', 'view meter readings',
            'create expenses', 'edit expenses', 'view expenses',
            'create inventories', 'edit inventories', 'view inventories',
            'create maintenance', 'edit maintenance', 'view maintenance',
            'create announcements', 'edit announcements', 'view announcements',
            'view boarding rules',
            'view payment methods', 'view expense categories', 'view bill categories',
            'view reports', 'export reports',
        ]);

        $staff = Role::firstOrCreate(['company_id' => null, 'name' => 'staff', 'guard_name' => 'web']);
        $staff->givePermissionTo([
            'view properties', 'view buildings', 'view floors',
            'view room types', 'view facilities', 'view rooms',
            'view prospective tenants', 'view reservations',
            'view tenants', 'view contracts',
            'view check-ins', 'view check-outs',
            'view bills', 'create payments', 'edit payments', 'view payments',
            'view deposits',
            'view meter readings',
            'create expenses', 'edit expenses', 'view expenses',
            'view inventories',
            'create maintenance', 'edit maintenance', 'view maintenance',
            'view announcements',
            'view boarding rules',
            'view reports',
            'view activity logs',
        ]);

        $tenant = Role::firstOrCreate(['company_id' => null, 'name' => TenantPortalPermissions::ROLE, 'guard_name' => 'web']);
        $tenant->syncPermissions(TenantPortalPermissions::ALL);
    }
}
