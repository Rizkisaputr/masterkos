<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Services\UserService;
use App\Services\RoleService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Redirect;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function __construct(
        private UserService $userService,
        private RoleService $roleService,
    ) {}

    public function index(Request $request)
    {
        $filters = $request->only(['search', 'role', 'is_active']);
        $users = $this->userService->getAll($filters, $request->input('per_page', 15));

        return Inertia::render('Users/Index', [
            'users' => $users,
            'filters' => $filters,
            'roles' => Role::where('name', '!=', 'superadmin')->orderBy('name')->pluck('name'),
        ]);
    }

    public function create()
    {
        return Inertia::render('Users/Create', [
            'roles' => Role::where('name', '!=', 'superadmin')->orderBy('name')->pluck('name'),
            'properties' => $this->userService->getActiveProperties(),
        ]);
    }

    public function store(StoreUserRequest $request)
    {
        $this->userService->create($request->validated());

        return Redirect::to(route('users.index'))
            ->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function show(int $id)
    {
        $user = $this->userService->findById($id);

        return Inertia::render('Users/Show', [
            'user' => $user,
        ]);
    }

    public function edit(int $id)
    {
        $user = $this->userService->findById($id);

        return Inertia::render('Users/Edit', [
            'user' => $user,
            'roles' => Role::where('name', '!=', 'superadmin')->orderBy('name')->pluck('name'),
            'properties' => $this->userService->getActiveProperties(),
        ]);
    }

    public function update(UpdateUserRequest $request, int $id)
    {
        $this->userService->update($id, $request->validated());

        return Redirect::to(route('users.index'))
            ->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->userService->delete($id);

        return Redirect::back()->with('success', 'Pengguna berhasil dihapus.');
    }
}
