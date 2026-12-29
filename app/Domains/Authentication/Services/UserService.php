<?php

namespace App\Domains\Authentication\Services;

use App\Domains\Administration\Services\UserJenjangAssignmentService;
use App\Domains\Authentication\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class UserService
{
    public function __construct(
        private UserJenjangAssignmentService $userJenjangAssignmentService
    ) {}

    /**
     * @param  array{search?: string|null, status?: string|null, role?: int|null}  $filters
     */
    public function paginate(array $filters, ?int $jenjangId = null): LengthAwarePaginator
    {
        $query = User::query()
            ->with('roles:id,name,nama_role')
            ->orderBy('nama')
            ->orderBy('id');

        if ($jenjangId !== null) {
            $query->whereHas('jenjangs', function (Builder $query) use ($jenjangId): void {
                $query->where('jenjang.id', $jenjangId)
                    ->where('user_jenjang.status', 'aktif');
            })->whereDoesntHave('roles', function (Builder $query): void {
                $query->whereNotIn('name', Role::JENJANG_ASSIGNABLE_ROLE_NAMES);
            });
        }

        if (filled($filters['search'] ?? null)) {
            $search = '%'.$filters['search'].'%';

            $query->where(function (Builder $query) use ($search): void {
                $query->where('nama', 'like', $search)
                    ->orWhere('username', 'like', $search)
                    ->orWhere('email', 'like', $search);
            });
        }

        if (filled($filters['status'] ?? null)) {
            $query->where('status', $filters['status']);
        }

        if (filled($filters['role'] ?? null)) {
            $query->whereHas('roles', function (Builder $query) use ($filters): void {
                $query->whereKey($filters['role']);
            });
        }

        return $query->paginate(15)->withQueryString();
    }

    /**
     * @return Collection<int, Role>
     */
    public function assignableRoles(bool $forJenjangAdmin = false): Collection
    {
        $query = Role::query()
            ->where('guard_name', 'web')
            ->where('status', true)
            ->orderBy('nama_role')
            ->orderBy('id');

        if ($forJenjangAdmin) {
            $query->whereIn('name', Role::JENJANG_ASSIGNABLE_ROLE_NAMES);
        }

        return $query->get(['id', 'name', 'nama_role']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, int>  $roleIds
     */
    public function create(
        array $attributes,
        array $roleIds,
        ?int $jenjangId,
        ?UploadedFile $profilePhoto,
        bool $assignRegardlessOfRole = false
    ): User {
        $profilePhotoPath = $this->storeProfilePhoto($profilePhoto);

        return DB::transaction(function () use (
            $attributes,
            $roleIds,
            $jenjangId,
            $profilePhotoPath,
            $assignRegardlessOfRole
        ): User {
            $managedUser = User::query()->create([
                ...$attributes,
                'foto_profil' => $profilePhotoPath,
                'must_change_password' => true,
            ]);

            $managedUser->syncRoles($roleIds);
            $this->userJenjangAssignmentService->synchronize(
                $managedUser,
                $jenjangId,
                $assignRegardlessOfRole
            );

            return $managedUser;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, int>  $roleIds
     */
    public function update(
        User $managedUser,
        array $attributes,
        array $roleIds,
        ?int $jenjangId,
        ?UploadedFile $profilePhoto,
        bool $assignRegardlessOfRole = false
    ): User {
        $profilePhotoPath = $this->storeProfilePhoto($profilePhoto);
        $previousProfilePhotoPath = $managedUser->foto_profil;

        if (! filled($attributes['password'] ?? null)) {
            unset($attributes['password']);
        }

        DB::transaction(function () use (
            $managedUser,
            $attributes,
            $roleIds,
            $jenjangId,
            $profilePhotoPath,
            $assignRegardlessOfRole
        ): void {
            if ($profilePhotoPath !== null) {
                $attributes['foto_profil'] = $profilePhotoPath;
            }

            $managedUser->update($attributes);
            $managedRoleIds = $roleIds;

            if ($assignRegardlessOfRole) {
                $manageableRoleIds = Role::query()
                    ->where('guard_name', 'web')
                    ->whereIn('name', Role::JENJANG_ASSIGNABLE_ROLE_NAMES)
                    ->pluck('id');
                $managedRoleIds = $managedUser->roles()
                    ->whereNotIn('roles.id', $manageableRoleIds)
                    ->pluck('roles.id')
                    ->merge($roleIds)
                    ->unique()
                    ->all();
            }

            $managedUser->syncRoles($managedRoleIds);
            $this->userJenjangAssignmentService->synchronize(
                $managedUser,
                $jenjangId,
                $assignRegardlessOfRole
            );
        });

        if ($profilePhotoPath !== null && $previousProfilePhotoPath !== null) {
            $this->deleteProfilePhoto($previousProfilePhotoPath);
        }

        return $managedUser->refresh()->load('roles');
    }

    public function delete(User $managedUser): void
    {
        $profilePhotoPath = $managedUser->foto_profil;

        DB::transaction(function () use ($managedUser): void {
            $managedUser->syncRoles([]);
            $managedUser->delete();
        });

        $this->deleteProfilePhoto($profilePhotoPath);
    }

    public function canDelete(User $managedUser): bool
    {
        return ! $managedUser->guru()->exists();
    }

    public function assertAssignedToJenjang(User $managedUser, int $jenjangId): void
    {
        $isAssigned = $managedUser->activeJenjangs()->whereKey($jenjangId)->exists();
        $hasUnmanageableRole = $managedUser->roles()
            ->whereNotIn('name', Role::JENJANG_ASSIGNABLE_ROLE_NAMES)
            ->exists();

        abort_unless($isAssigned && ! $hasUnmanageableRole, 404);
    }

    /**
     * @param  array<int, int>  $roleIds
     */
    public function syncAssignableRoles(User $managedUser, array $roleIds): void
    {
        DB::transaction(function () use ($managedUser, $roleIds): void {
            $manageableRoleIds = Role::query()
                ->where('guard_name', 'web')
                ->whereIn('name', Role::JENJANG_ASSIGNABLE_ROLE_NAMES)
                ->pluck('id');
            $preservedRoleIds = $managedUser->roles()
                ->whereNotIn('roles.id', $manageableRoleIds)
                ->pluck('roles.id');

            $managedUser->syncRoles($preservedRoleIds->merge($roleIds)->unique()->all());
        });
    }

    private function storeProfilePhoto(?UploadedFile $profilePhoto): ?string
    {
        if ($profilePhoto === null) {
            return null;
        }

        $path = $profilePhoto->store('user-profiles', 'public');

        if (! is_string($path)) {
            throw new RuntimeException('Foto profil gagal disimpan.');
        }

        return $path;
    }

    private function deleteProfilePhoto(?string $path): void
    {
        if ($path === null) {
            return;
        }

        $disk = Storage::disk('public');

        if ($disk->exists($path) && ! $disk->delete($path)) {
            throw new RuntimeException('Foto profil lama gagal dihapus.');
        }
    }
}
