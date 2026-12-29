<?php

namespace App\Domains\Authentication\Controller;

use App\Domains\Authentication\Models\Role;
use App\Domains\Authentication\Services\RoleService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Authentication\StoreRoleRequest;
use App\Http\Requests\Authentication\UpdateRoleRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(Request $request, RoleService $roleService): View|RedirectResponse
    {
        if ($request->user()?->hasRole('Admin Jenjang')) {
            return to_route('jenjang.roles.index');
        }

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        return view('Authentication.roles.index', [
            'user' => $this->authenticatedUser($request),
            'roles' => $roleService->paginate($filters),
            'permissionGroups' => $roleService->permissionGroups(),
            'filters' => $filters,
        ]);
    }

    public function store(StoreRoleRequest $request, RoleService $roleService): RedirectResponse
    {
        $validated = $request->validated();
        $canAssignPermissions = $request->user()?->can('roles.assign-permissions') ?? false;
        $permissionIds = $canAssignPermissions
            ? array_map('intval', $validated['permissions'] ?? [])
            : null;

        $roleService->create($validated, $permissionIds);

        return to_route('roles.index')
            ->with('status', 'Role berhasil ditambahkan.');
    }

    public function update(
        UpdateRoleRequest $request,
        Role $role,
        RoleService $roleService
    ): RedirectResponse {
        abort_unless($role->guard_name === 'web', 404);

        $validated = $request->validated();
        $canAssignPermissions = $request->user()?->can('roles.assign-permissions') ?? false;
        $permissionIds = $canAssignPermissions
            ? array_map('intval', $validated['permissions'] ?? [])
            : null;

        $roleService->update($role, $validated, $permissionIds);

        return to_route('roles.index')
            ->with('status', 'Data role berhasil diperbarui.');
    }

    public function destroy(Role $role, RoleService $roleService): RedirectResponse
    {
        abort_unless($role->guard_name === 'web', 404);

        if (! $roleService->delete($role)) {
            return to_route('roles.index')
                ->withErrors([
                    'role' => 'Role sistem atau role yang masih digunakan tidak dapat dihapus.',
                ]);
        }

        return to_route('roles.index')
            ->with('status', 'Role berhasil dihapus.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
