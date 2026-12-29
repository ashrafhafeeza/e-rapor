<?php

namespace App\Domains\Authentication\Services;

use App\Domains\Authentication\Models\Role;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

class RoleService
{
    /**
     * @param  array{search?: string|null}  $filters
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = Role::query()
            ->where('guard_name', 'web')
            ->with('permissions:id,name')
            ->withCount(['users', 'permissions'])
            ->orderBy('nama_role')
            ->orderBy('id');

        if (filled($filters['search'] ?? null)) {
            $search = '%'.$filters['search'].'%';

            $query->where(function (Builder $query) use ($search): void {
                $query->where('nama_role', 'like', $search)
                    ->orWhere('deskripsi', 'like', $search);
            });
        }

        return $query->paginate(15)->withQueryString();
    }

    /**
     * @return array<int, array{
     *     key: string,
     *     label: string,
     *     description: string,
     *     status: string,
     *     permissions: array<int, array{id: int, name: string, label: string}>
     * }>
     */
    public function permissionGroups(): array
    {
        $registry = config('domain_registry');
        $registeredPermissions = Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->keyBy('name');
        $mappedPermissionNames = [];
        $hiddenFinancePermissionNames = $registry['domains']['finance']['permissions'] ?? [];
        $groups = [];

        foreach ($registry['domains'] as $key => $domain) {
            if ($key === 'finance') {
                continue;
            }

            $groups[] = $this->makePermissionGroup(
                $key,
                $domain['label'],
                $domain['description'],
                $domain['status'],
                $domain['permissions'],
                $registeredPermissions,
                $mappedPermissionNames,
                $registry['permission_labels']
            );
        }

        $groups[] = $this->makePermissionGroup(
            'cross-domain',
            'Lintas domain',
            'Permission yang berlaku lintas domain.',
            'active',
            $registry['cross_domain_permissions'],
            $registeredPermissions,
            $mappedPermissionNames,
            $registry['permission_labels']
        );

        $unmappedPermissionNames = $registeredPermissions
            ->keys()
            ->reject(fn (string $name): bool => in_array($name, $mappedPermissionNames, true)
                || in_array($name, $hiddenFinancePermissionNames, true)
                || str_starts_with($name, 'finance.'))
            ->all();

        if ($unmappedPermissionNames !== []) {
            $groups[] = $this->makePermissionGroup(
                'unmapped',
                'Belum dipetakan',
                'Permission terdaftar yang belum dicantumkan dalam registry domain.',
                'maintenance',
                $unmappedPermissionNames,
                $registeredPermissions,
                $mappedPermissionNames,
                $registry['permission_labels']
            );
        }

        return $groups;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, int>|null  $permissionIds
     */
    public function create(array $attributes, ?array $permissionIds): Role
    {
        return DB::transaction(function () use ($attributes, $permissionIds): Role {
            $role = Role::query()->create([
                'name' => $attributes['nama_role'],
                'guard_name' => 'web',
                'nama_role' => $attributes['nama_role'],
                'deskripsi' => $attributes['deskripsi'] ?? null,
                'status' => true,
            ]);

            if ($permissionIds !== null) {
                $role->syncPermissions($this->permissionsForIds($permissionIds));
            }

            return $role;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, int>|null  $permissionIds
     */
    public function update(Role $role, array $attributes, ?array $permissionIds): Role
    {
        return DB::transaction(function () use ($role, $attributes, $permissionIds): Role {
            $role->update([
                'name' => $attributes['nama_role'],
                'nama_role' => $attributes['nama_role'],
                'deskripsi' => $attributes['deskripsi'] ?? null,
            ]);

            if ($permissionIds !== null) {
                $role->syncPermissions($this->permissionsForIds($permissionIds));
            }

            return $role->refresh()->load('permissions:id,name');
        });
    }

    public function canDelete(Role $role): bool
    {
        if ($role->isSystemRole()) {
            return false;
        }

        if (array_key_exists('users_count', $role->getAttributes())) {
            return (int) $role->users_count === 0;
        }

        return ! $role->users()->exists();
    }

    public function delete(Role $role): bool
    {
        return DB::transaction(function () use ($role): bool {
            $lockedRole = Role::query()
                ->whereKey($role->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $this->canDelete($lockedRole)) {
                return false;
            }

            return (bool) $lockedRole->delete();
        });
    }

    /**
     * @param  array<int, string>  $permissionNames
     * @param  Collection<string, Permission>  $registeredPermissions
     * @param  array<int, string>  $mappedPermissionNames
     * @param  array<string, string>  $permissionLabels
     * @return array{
     *     key: string,
     *     label: string,
     *     description: string,
     *     status: string,
     *     permissions: array<int, array{id: int, name: string, label: string}>
     * }
     */
    private function makePermissionGroup(
        string $key,
        string $label,
        string $description,
        string $status,
        array $permissionNames,
        Collection $registeredPermissions,
        array &$mappedPermissionNames,
        array $permissionLabels
    ): array {
        $permissions = [];

        foreach ($permissionNames as $permissionName) {
            $permission = $registeredPermissions->get($permissionName);

            if ($permission === null) {
                continue;
            }

            $mappedPermissionNames[] = $permissionName;
            $permissions[] = [
                'id' => (int) $permission->id,
                'name' => $permissionName,
                'label' => $permissionLabels[$permissionName] ?? $permissionName,
            ];
        }

        return [
            'key' => $key,
            'label' => $label,
            'description' => $description,
            'status' => $status,
            'permissions' => $permissions,
        ];
    }

    /**
     * @param  array<int, int>  $permissionIds
     * @return \Illuminate\Database\Eloquent\Collection<int, Permission>
     */
    private function permissionsForIds(array $permissionIds): \Illuminate\Database\Eloquent\Collection
    {
        return Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('id', $permissionIds)
            ->get();
    }
}
