<?php

namespace App\Domains\Administration\Services;

use App\Domains\Administration\Models\KategoriMapel;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class KategoriMapelService
{
    public function __construct(private JenjangAccessService $jenjangAccess) {}

    public function paginate(User $user): LengthAwarePaginator
    {
        return $this->jenjangAccess->scopeQuery(
            KategoriMapel::query()->with('jenjang')->withCount('mapels'),
            $user
        )->orderBy('nama_kategori')->orderBy('id')->paginate(15);
    }

    /**
     * @param  array{kode_kategori: string, nama_kategori: string, deskripsi?: string|null, status: string}  $attributes
     */
    public function create(array $attributes, User $user): KategoriMapel
    {
        $jenjangId = $this->assignedJenjangId($user);

        return KategoriMapel::query()->create([
            ...$attributes,
            'jenjang_id' => $jenjangId,
        ]);
    }

    /**
     * @param  array{kode_kategori: string, nama_kategori: string, deskripsi?: string|null, status: string}  $attributes
     */
    public function update(
        KategoriMapel $kategoriMapel,
        array $attributes,
        User $user
    ): KategoriMapel {
        $this->jenjangAccess->assertJenjang($user, $kategoriMapel->jenjang_id);
        $kategoriMapel->update($attributes);

        return $kategoriMapel->refresh();
    }

    public function delete(KategoriMapel $kategoriMapel, User $user): bool
    {
        $this->jenjangAccess->assertJenjang($user, $kategoriMapel->jenjang_id);

        if ($kategoriMapel->mapels()->exists()) {
            return false;
        }

        return $kategoriMapel->delete() ?? false;
    }

    private function assignedJenjangId(User $user): int
    {
        $jenjangId = $this->jenjangAccess->assignedJenjangId($user);
        abort_if($jenjangId === null, 404);

        return $jenjangId;
    }
}
