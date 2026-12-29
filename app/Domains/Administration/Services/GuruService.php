<?php

namespace App\Domains\Administration\Services;

use App\Domains\Administration\Models\Guru;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class GuruService
{
    private const PROFILE_ELIGIBLE_ROLES = [
        'Guru Mapel',
        'Wali Kelas',
        'Waka Kurikulum',
        'Kepsek',
    ];

    public function __construct(
        private JenjangAccessService $jenjangAccess,
        private PublicImageStorageService $images
    ) {}

    /**
     * @param  array{search?: string|null, sekolah_id?: int|string|null}  $filters
     */
    public function paginate(array $filters, User $user): LengthAwarePaginator
    {
        $query = $this->jenjangAccess->scopeQuery(
            Guru::query()->with(['user', 'sekolah']),
            $user,
            'sekolah'
        )->orderBy('nama')->orderBy('id');

        if (filled($filters['search'] ?? null)) {
            $search = '%'.$filters['search'].'%';
            $query->where(function (Builder $query) use ($search): void {
                $query->where('nama', 'like', $search)
                    ->orWhere('nip', 'like', $search)
                    ->orWhere('nuptk', 'like', $search);
            });
        }

        if (filled($filters['sekolah_id'] ?? null)) {
            $query->where('sekolah_id', $filters['sekolah_id']);
        }

        return $query->paginate(15)->withQueryString();
    }

    /**
     * @return Collection<int, User>
     */
    public function availableUsers(User $requester): Collection
    {
        $jenjangId = $this->jenjangAccess->assignedJenjangId($requester);

        return User::query()
            ->where(function (Builder $query) use ($jenjangId): void {
                $query->where(function (Builder $available): void {
                    $available->where('status', 'aktif')
                        ->whereHas('roles', fn (Builder $roles) => $roles->whereIn(
                            'name',
                            self::PROFILE_ELIGIBLE_ROLES
                        ))
                        ->whereDoesntHave('guru');
                });

                $query->orWhereHas('guru.sekolah', function (Builder $schools) use ($jenjangId): void {
                    if ($jenjangId !== null) {
                        $schools->where('jenjang_id', $jenjangId);
                    }
                });
            })
            ->with('guru')
            ->orderBy('nama')
            ->orderBy('id')
            ->get(['id', 'nama', 'username']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes, User $requester): Guru
    {
        $this->jenjangAccess->assertSchool($requester, (int) $attributes['sekolah_id']);
        $this->assertAssignableUser((int) $attributes['user_id']);
        $photo = $attributes['foto'] ?? null;
        unset($attributes['foto']);
        $attributes['foto'] = $this->images->store(
            $photo instanceof UploadedFile ? $photo : null,
            'guru'
        );

        return Guru::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Guru $guru, array $attributes, User $requester): Guru
    {
        $this->jenjangAccess->assertSchool($requester, $guru->sekolah_id);
        $this->jenjangAccess->assertSchool($requester, (int) $attributes['sekolah_id']);

        $userId = (int) $attributes['user_id'];
        if (
            $this->hasTeacherAssignments($guru)
            && (
                (int) $attributes['sekolah_id'] !== (int) $guru->sekolah_id
                || $userId !== (int) $guru->user_id
            )
        ) {
            throw ValidationException::withMessages([
                'sekolah_id' => 'Sekolah dan akun guru tidak dapat diubah selama masih memiliki riwayat penugasan.',
            ]);
        }

        if ($userId !== $guru->user_id) {
            $this->assertAssignableUser($userId);
        }

        $photo = $attributes['foto'] ?? null;
        unset($attributes['foto']);

        if ($photo instanceof UploadedFile) {
            $newPhoto = $this->images->store($photo, 'guru');
            $oldPhoto = $guru->foto;
            $attributes['foto'] = $newPhoto;
        } else {
            $oldPhoto = null;
        }

        $guru->update($attributes);

        if ($photo instanceof UploadedFile) {
            $this->images->delete($oldPhoto);
        }

        return $guru->refresh();
    }

    public function delete(Guru $guru, User $requester): bool
    {
        $this->jenjangAccess->assertSchool($requester, $guru->sekolah_id);

        if ($this->hasTeacherAssignments($guru)) {
            return false;
        }

        $photo = $guru->foto;
        $deleted = $guru->delete() ?? false;

        if ($deleted) {
            $this->images->delete($photo);
        }

        return $deleted;
    }

    private function hasTeacherAssignments(Guru $guru): bool
    {
        return Schema::hasTable('penugasan_guru')
            && DB::table('penugasan_guru')->where('guru_id', $guru->getKey())->exists();
    }

    private function assertAssignableUser(int $userId): void
    {
        $isAssignable = User::query()
            ->whereKey($userId)
            ->where('status', 'aktif')
            ->whereHas('roles', fn (Builder $roles) => $roles->whereIn(
                'name',
                self::PROFILE_ELIGIBLE_ROLES
            ))
            ->whereDoesntHave('guru')
            ->exists();

        if (! $isAssignable) {
            throw ValidationException::withMessages([
                'user_id' => 'Pilih akun aktif dengan role guru, Waka Kurikulum, atau Kepsek yang belum memiliki profil guru.',
            ]);
        }
    }
}
