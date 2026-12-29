<?php

namespace App\Domains\Administration\Services;

use App\Domains\Administration\Models\Sekolah;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;

class SekolahService
{
    public function __construct(
        private JenjangAccessService $jenjangAccess,
        private PublicImageStorageService $images
    ) {}

    /**
     * @param  array{search?: string|null}  $filters
     */
    public function paginate(array $filters, User $user): LengthAwarePaginator
    {
        $query = $this->jenjangAccess->scopeQuery(
            Sekolah::query()->with('jenjang'),
            $user
        )->orderBy('nama_sekolah')->orderBy('id');

        if (filled($filters['search'] ?? null)) {
            $search = '%'.$filters['search'].'%';
            $query->where(function (Builder $query) use ($search): void {
                $query->where('nama_sekolah', 'like', $search)
                    ->orWhere('npsn', 'like', $search)
                    ->orWhere('kecamatan', 'like', $search);
            });
        }

        return $query->paginate(15)->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes, User $user): Sekolah
    {
        $jenjangId = $this->jenjangAccess->assignedJenjangId($user);
        abort_if($jenjangId === null, 403);

        $logo = $attributes['logo'] ?? null;
        unset($attributes['logo']);

        $attributes['jenjang_id'] = $jenjangId;
        $attributes['logo'] = $this->images->store(
            $logo instanceof UploadedFile ? $logo : null,
            'sekolah'
        );

        return Sekolah::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Sekolah $sekolah, array $attributes, User $user): Sekolah
    {
        $this->jenjangAccess->assertJenjang($user, $sekolah->jenjang_id);

        $logo = $attributes['logo'] ?? null;
        unset($attributes['logo']);

        if ($logo instanceof UploadedFile) {
            $newLogo = $this->images->store($logo, 'sekolah');
            $oldLogo = $sekolah->logo;
            $attributes['logo'] = $newLogo;
        } else {
            $oldLogo = null;
        }

        $sekolah->update($attributes);

        if ($logo instanceof UploadedFile) {
            $this->images->delete($oldLogo);
        }

        return $sekolah->refresh();
    }

    public function delete(Sekolah $sekolah, User $user): bool
    {
        $this->jenjangAccess->assertJenjang($user, $sekolah->jenjang_id);

        if (
            $sekolah->gurus()->exists()
            || $sekolah->siswas()->exists()
            || $sekolah->tahunAjarans()->exists()
            || $sekolah->rombels()->exists()
            || $sekolah->userJabatans()->exists()
        ) {
            return false;
        }

        $logo = $sekolah->logo;
        $deleted = $sekolah->delete() ?? false;

        if ($deleted) {
            $this->images->delete($logo);
        }

        return $deleted;
    }
}
