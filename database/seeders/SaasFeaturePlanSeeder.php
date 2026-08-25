<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\CompanyPlanAssignment;
use App\Models\Feature;
use App\Models\Plan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SaasFeaturePlanSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $registry = $this->registry();
            foreach ($registry as $index => $definition) {
                Feature::updateOrCreate(['key' => $definition[0]], [
                    'name' => $definition[1],
                    'module' => $definition[2],
                    'description' => $definition[3] ?? null,
                    'status' => 'active',
                    'sort_order' => ($index + 1) * 10,
                ]);
            }

            $features = Feature::whereIn('key', collect($registry)->pluck(0))->get()->keyBy('key');
            foreach ($this->dependencies() as $featureKey => $dependencyKeys) {
                $features[$featureKey]->dependencies()->sync(collect($dependencyKeys)->mapWithKeys(fn ($key) => [$features[$key]->id => []]));
            }

            $basic = Plan::withTrashed()->updateOrCreate(['key' => 'basic'], [
                'name' => 'Basic', 'description' => 'Fitur inti pengelolaan properti, kamar, penghuni, dan sewa.', 'status' => 'active', 'sort_order' => 10, 'deleted_at' => null,
            ]);
            $premium = Plan::withTrashed()->updateOrCreate(['key' => 'premium'], [
                'name' => 'Premium', 'description' => 'Seluruh feature Company yang tersedia pada registry saat ini.', 'status' => 'active', 'sort_order' => 20, 'deleted_at' => null,
            ]);

            $basicKeys = $this->basicFeatures();
            $basic->features()->sync($features->filter(fn (Feature $feature) => in_array($feature->key, $basicKeys, true))->pluck('id'));
            $premium->features()->sync($features->pluck('id'));

            if ($jumono = Company::where('code', 'JUMONO')->first()) {
                CompanyPlanAssignment::updateOrCreate(['company_id' => $jumono->id], [
                    'plan_id' => $basic->id, 'status' => 'active', 'starts_at' => now(), 'ends_at' => null, 'notes' => 'Default demo plan STEP 4.1.',
                ]);
            }
        });
    }

    private function registry(): array
    {
        return [
            ['dashboard', 'Dashboard', 'core'],
            ['properties', 'Properti', 'master'], ['buildings', 'Bangunan', 'master'], ['floors', 'Lantai', 'master'],
            ['room_types', 'Tipe Kamar', 'master'], ['facilities', 'Fasilitas', 'master'], ['rooms', 'Kamar', 'master'],
            ['prospective_tenants', 'Calon Penghuni', 'tenant'], ['reservations', 'Reservasi', 'rental'], ['tenants', 'Data Penghuni', 'tenant'],
            ['tenant_documents', 'Dokumen Penghuni', 'tenant'], ['rental_contracts', 'Kontrak', 'rental'], ['check_ins', 'Check-in', 'rental'],
            ['check_outs', 'Check-out', 'rental'], ['contract_extensions', 'Perpanjangan Sewa', 'rental'], ['room_transfers', 'Pindah Kamar', 'rental'],
            ['payment_methods', 'Metode Pembayaran', 'finance_master'], ['expense_categories', 'Kategori Pengeluaran', 'finance_master'],
            ['billing', 'Tagihan', 'finance'], ['payments', 'Pembayaran', 'finance'], ['deposits', 'Deposit', 'finance'], ['expenses', 'Pengeluaran', 'finance'],
            ['meter_readings', 'Meter Listrik & Air', 'finance'], ['arrears', 'Tunggakan', 'finance'],
            ['maintenance', 'Perawatan', 'operational'], ['inventory', 'Inventaris', 'operational'], ['announcements', 'Pengumuman', 'operational'],
            ['boarding_rules', 'Peraturan Kos', 'operational'], ['occupancy_reports', 'Laporan Tingkat Hunian', 'reports'],
            ['tenant_reports', 'Laporan Penghuni', 'reports'], ['financial_reports', 'Laporan Keuangan dan Laba Rugi', 'reports'],
            ['payment_reports', 'Laporan Pembayaran', 'reports'], ['maintenance_reports', 'Laporan Perawatan', 'reports'],
            ['inventory_reports', 'Laporan Inventaris', 'reports'], ['report_exports', 'Export Laporan', 'reports'],
            ['company_profile', 'Profil Bisnis', 'settings'], ['company_users', 'Pengguna Company', 'settings'],
            ['company_roles', 'Role dan Permission Company', 'settings'], ['payment_accounts', 'Rekening Pembayaran', 'settings'],
            ['contract_templates', 'Template Kontrak', 'settings'], ['late_fee_settings', 'Pengaturan Denda', 'settings'],
            ['notifications', 'Notifikasi', 'settings'],
            ['tenant_portal', 'Portal Penghuni', 'tenant_access', 'Akses mandiri penghuni ke data miliknya.'],
        ];
    }

    private function dependencies(): array
    {
        return [
            'dashboard' => ['properties', 'rooms'], 'properties' => [], 'buildings' => ['properties'], 'floors' => ['buildings'],
            'room_types' => ['properties'], 'facilities' => ['properties'], 'rooms' => ['properties', 'buildings', 'floors', 'room_types'],
            'prospective_tenants' => ['properties'], 'reservations' => ['prospective_tenants', 'rooms'], 'tenants' => ['properties', 'rooms'],
            'tenant_documents' => ['tenants'], 'rental_contracts' => ['tenants', 'rooms'], 'check_ins' => ['rental_contracts'],
            'check_outs' => ['check_ins', 'rental_contracts'], 'contract_extensions' => ['rental_contracts'], 'room_transfers' => ['rental_contracts', 'rooms'],
            'payment_methods' => [], 'expense_categories' => [], 'billing' => ['rental_contracts'], 'payments' => ['billing', 'payment_methods'],
            'deposits' => ['rental_contracts', 'payment_methods'], 'expenses' => ['properties', 'expense_categories', 'payment_methods'],
            'meter_readings' => ['rooms', 'tenants'], 'arrears' => ['billing'], 'maintenance' => ['properties', 'rooms'],
            'inventory' => ['properties', 'rooms'], 'announcements' => ['properties'], 'boarding_rules' => ['properties'],
            'occupancy_reports' => ['rooms'], 'tenant_reports' => ['tenants'], 'financial_reports' => ['billing', 'payments', 'expenses'],
            'payment_reports' => ['payments'], 'maintenance_reports' => ['maintenance'], 'inventory_reports' => ['inventory'],
            'report_exports' => ['occupancy_reports'], 'company_profile' => [], 'company_users' => [], 'company_roles' => ['company_users'],
            'payment_accounts' => ['payments'], 'contract_templates' => ['rental_contracts'], 'late_fee_settings' => ['billing', 'arrears'],
            'notifications' => [],
            'tenant_portal' => ['tenants', 'rental_contracts', 'rooms', 'announcements', 'notifications'],
        ];
    }

    private function basicFeatures(): array
    {
        return [
            'dashboard', 'properties', 'buildings', 'floors', 'room_types', 'facilities', 'rooms', 'prospective_tenants',
            'reservations', 'tenants', 'tenant_documents', 'rental_contracts', 'check_ins', 'check_outs', 'contract_extensions',
            'room_transfers', 'announcements', 'boarding_rules', 'company_profile', 'company_users', 'company_roles',
            'contract_templates', 'notifications',
        ];
    }
}
