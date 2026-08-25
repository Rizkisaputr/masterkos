<?php

declare(strict_types=1);

namespace App\Services;

use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\DB;

class RoleService
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    private function query()
    {
        return Role::query()->where('company_id', $this->companyContext->current()?->id ?? abort(403));
    }

    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = $this->query()->with('permissions')->withCount('users');

        if (!empty($filters['search'])) {
            $query->where('name', 'like', "%{$filters['search']}%");
        }

        return $query->latest()->paginate($perPage);
    }

    public function findById(int $id): Role
    {
        return $this->query()->with('permissions')->findOrFail($id);
    }

    public function create(array $data): Role
    {
        return DB::transaction(function () use ($data) {
            $role = Role::create(['company_id' => $this->companyContext->current()?->id ?? abort(403), 'name' => $data['name'], 'guard_name' => 'web']);

            if (!empty($data['permissions'])) {
                $role->syncPermissions($data['permissions']);
            }

            return $role->fresh()->load('permissions');
        });
    }

    public function update(int $id, array $data): Role
    {
        return DB::transaction(function () use ($id, $data) {
            $role = $this->query()->findOrFail($id);

            $role->update(['name' => $data['name']]);

            if (isset($data['permissions'])) {
                $role->syncPermissions($data['permissions']);
            }

            return $role->fresh()->load('permissions');
        });
    }

    public function delete(int $id): void
    {
        $role = $this->query()->findOrFail($id);

        if ($role->name === 'superadmin') {
            throw new \RuntimeException('Role superadmin tidak dapat dihapus.');
        }

        $role->delete();
    }

    public function getAllPermissions(): array
    {
        return Permission::orderBy('name')->pluck('name')->toArray();
    }

    public function getPermissionGroups(): array
    {
        $permissions = Permission::orderBy('name')->get();

        $groups = [];
        foreach ($permissions as $perm) {
            $parts = explode(' ', $perm->name, 2);
            $action = $parts[0];
            $module = $parts[1] ?? 'general';

            $groupNames = [
                'properties' => 'Properti',
                'buildings' => 'Bangunan',
                'floors' => 'Lantai',
                'room types' => 'Tipe Kamar',
                'facilities' => 'Fasilitas',
                'rooms' => 'Kamar',
                'prospective tenants' => 'Calon Penghuni',
                'reservations' => 'Reservasi',
                'tenants' => 'Penghuni',
                'contracts' => 'Kontrak',
                'check-ins' => 'Check-In',
                'check-outs' => 'Check-Out',
                'bills' => 'Tagihan',
                'payments' => 'Pembayaran',
                'deposits' => 'Deposit',
                'meter readings' => 'Meter Listrik & Air',
                'expenses' => 'Pengeluaran',
                'expense categories' => 'Kategori Pengeluaran',
                'payment methods' => 'Metode Pembayaran',
                'bill categories' => 'Kategori Tagihan',
                'inventories' => 'Inventaris',
                'maintenance' => 'Perawatan',
                'announcements' => 'Pengumuman',
                'boarding rules' => 'Peraturan Kos',
                'users' => 'Pengguna',
                'roles' => 'Role & Permission',
                'reports' => 'Laporan',
                'activity logs' => 'Activity Log',
                'settings' => 'Pengaturan',
            ];

            $groupLabel = $groupNames[$module] ?? ucfirst($module);
            $groups[$groupLabel][] = $perm->name;
        }

        return $groups;
    }
}
