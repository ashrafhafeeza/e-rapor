<?php

namespace App\Domains\Administration\Services;

use App\Domains\Administration\Models\Siswa;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;

class SiswaService
{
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
            Siswa::query()->with('sekolah'),
            $user,
            'sekolah'
        )->orderBy('nama')->orderBy('id');

        if (filled($filters['search'] ?? null)) {
            $search = '%'.$filters['search'].'%';
            $query->where(function (Builder $query) use ($search): void {
                $query->where('nama', 'like', $search)
                    ->orWhere('nis', 'like', $search)
                    ->orWhere('nisn', 'like', $search);
            });
        }

        if (filled($filters['sekolah_id'] ?? null)) {
            $query->where('sekolah_id', $filters['sekolah_id']);
        }

        return $query->paginate(15)->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes, User $requester): Siswa
    {
        $this->jenjangAccess->assertSchool($requester, (int) $attributes['sekolah_id']);
        $photo = $attributes['foto'] ?? null;
        unset($attributes['foto']);
        $attributes['foto'] = $this->images->store(
            $photo instanceof UploadedFile ? $photo : null,
            'siswa'
        );

        return Siswa::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Siswa $siswa, array $attributes, User $requester): Siswa
    {
        $this->jenjangAccess->assertSchool($requester, $siswa->sekolah_id);
        $this->jenjangAccess->assertSchool($requester, (int) $attributes['sekolah_id']);

        $photo = $attributes['foto'] ?? null;
        unset($attributes['foto']);

        if ($photo instanceof UploadedFile) {
            $newPhoto = $this->images->store($photo, 'siswa');
            $oldPhoto = $siswa->foto;
            $attributes['foto'] = $newPhoto;
        } else {
            $oldPhoto = null;
        }

        $siswa->update($attributes);

        if ($photo instanceof UploadedFile) {
            $this->images->delete($oldPhoto);
        }

        return $siswa->refresh();
    }

    public function delete(Siswa $siswa, User $requester): bool
    {
        $this->jenjangAccess->assertSchool($requester, $siswa->sekolah_id);

        if ($siswa->anggotaRombels()->exists()) {
            return false;
        }

        $photo = $siswa->foto;
        $deleted = $siswa->delete() ?? false;

        if ($deleted) {
            $this->images->delete($photo);
        }

        return $deleted;
    }
}
