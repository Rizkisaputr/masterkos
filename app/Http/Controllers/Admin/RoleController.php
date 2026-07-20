<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Role\StoreRoleRequest;
use App\Http\Requests\Role\UpdateRoleRequest;
use App\Services\RoleService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Redirect;

class RoleController extends Controller
{
    public function __construct(private RoleService $roleService) {}

    public function index(Request $request)
    {
        $filters = $request->only(['search']);
        $roles = $this->roleService->getAll($filters, $request->input('per_page', 15));

        return Inertia::render('Roles/Index', [
            'roles' => $roles,
            'filters' => $filters,
        ]);
    }

    public function create()
    {
        return Inertia::render('Roles/Create', [
            'permissionGroups' => $this->roleService->getPermissionGroups(),
        ]);
    }

    public function store(StoreRoleRequest $request)
    {
        $this->roleService->create($request->validated());

        return Redirect::to(route('roles.index'))
            ->with('success', 'Role berhasil ditambahkan.');
    }

    public function show(int $id)
    {
        $role = $this->roleService->findById($id);

        return Inertia::render('Roles/Show', [
            'role' => $role,
        ]);
    }

    public function edit(int $id)
    {
        $role = $this->roleService->findById($id);

        return Inertia::render('Roles/Edit', [
            'role' => $role,
            'permissionGroups' => $this->roleService->getPermissionGroups(),
        ]);
    }

    public function update(UpdateRoleRequest $request, int $id)
    {
        $this->roleService->update($id, $request->validated());

        return Redirect::to(route('roles.index'))
            ->with('success', 'Role berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        try {
            $this->roleService->delete($id);
            return Redirect::back()->with('success', 'Role berhasil dihapus.');
        } catch (\RuntimeException $e) {
            return Redirect::back()->with('error', $e->getMessage());
        }
    }
}
