<?php

namespace App\Domains\Administration\Services;

use App\Domains\Administration\Models\KategoriMapel;
use App\Domains\Administration\Models\Mapel;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MapelService
{
    public function __construct(private JenjangAccessService $jenjangAccess) {}

    /**
     * @return Collection<int, KategoriMapel>
     */
    public function availableCategories(User $user): Collection
    {
        return $this->jenjangAccess->scopeQuery(
            KategoriMapel::query(),
            $user
        )->orderBy('nama_kategori')->get();
    }

    public function paginate(User $user): LengthAwarePaginator
    {
        return $this->jenjangAccess->scopeQuery(
            Mapel::query()->with(['jenjang', 'kategoriMapel']),
            $user
        )->orderBy('nama_mapel')->orderBy('id')->paginate(15);
    }

    /**
     * @param  array{kategori_mapel_id: int, kode_mapel: string, nama_mapel: string, deskripsi?: string|null, status: string}  $attributes
     */
    public function create(array $attributes, User $user): Mapel
    {
        $jenjangId = $this->assignedJenjangId($user);
        $this->assertCategoryBelongsToJenjang((int) $attributes['kategori_mapel_id'], $jenjangId);

        return Mapel::query()->create([
            ...$attributes,
            'jenjang_id' => $jenjangId,
        ]);
    }

    /**
     * @param  array{kategori_mapel_id: int, kode_mapel: string, nama_mapel: string, deskripsi?: string|null, status: string}  $attributes
     */
    public function update(Mapel $mapel, array $attributes, User $user): bool
    {
        $this->jenjangAccess->assertJenjang($user, $mapel->jenjang_id);
        $this->assertCategoryBelongsToJenjang((int) $attributes['kategori_mapel_id'], $mapel->jenjang_id);

        if (
            (int) $attributes['kategori_mapel_id'] !== (int) $mapel->kategori_mapel_id
            && $this->hasAssignments($mapel)
        ) {
            return false;
        }

        $mapel->update($attributes);

        return true;
    }

    public function delete(Mapel $mapel, User $user): bool
    {
        $this->jenjangAccess->assertJenjang($user, $mapel->jenjang_id);

        if ($this->hasAssignments($mapel)) {
            return false;
        }

        return $mapel->delete() ?? false;
    }

    private function assignedJenjangId(User $user): int
    {
        $jenjangId = $this->jenjangAccess->assignedJenjangId($user);
        abort_if($jenjangId === null, 404);

        return $jenjangId;
    }

    private function assertCategoryBelongsToJenjang(int $kategoriMapelId, int $jenjangId): void
    {
        $kategoriJenjangId = KategoriMapel::query()->whereKey($kategoriMapelId)->value('jenjang_id');
        abort_unless((int) $kategoriJenjangId === $jenjangId, 404);
    }

    private function hasAssignments(Mapel $mapel): bool
    {
        return Schema::hasTable('mapel_rombel')
            && DB::table('mapel_rombel')->where('mapel_id', $mapel->getKey())->exists();
    }
}
