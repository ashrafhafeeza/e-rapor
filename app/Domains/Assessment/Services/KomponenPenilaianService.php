<?php

namespace App\Domains\Assessment\Services;

use App\Domains\Administration\Services\JenjangAccessService;
use App\Domains\Assessment\Models\KomponenPenilaian;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class KomponenPenilaianService
{
    public function __construct(private JenjangAccessService $jenjangAccess) {}

    public function paginate(User $user): LengthAwarePaginator
    {
        return $this->jenjangAccess->scopeQuery(
            KomponenPenilaian::query()->with('jenjang'),
            $user
        )->orderBy('nama_komponen')->orderBy('id')->paginate(15);
    }

    /**
     * @param  array{nama_komponen: string, bobot: numeric-string|int|float, keterangan?: string|null}  $attributes
     */
    public function create(array $attributes, User $user): KomponenPenilaian
    {
        $jenjangId = $this->jenjangAccess->assignedJenjangId($user);
        abort_if($jenjangId === null, 404);

        return KomponenPenilaian::query()->create([
            ...$attributes,
            'jenjang_id' => $jenjangId,
        ]);
    }

    /**
     * @param  array{nama_komponen: string, bobot: numeric-string|int|float, keterangan?: string|null}  $attributes
     */
    public function update(
        KomponenPenilaian $komponenPenilaian,
        array $attributes,
        User $user
    ): KomponenPenilaian {
        $this->jenjangAccess->assertJenjang($user, $komponenPenilaian->jenjang_id);

        if ($this->hasSavedScores($komponenPenilaian)) {
            throw ValidationException::withMessages([
                'komponen_penilaian' => 'Komponen tidak dapat diubah karena sudah digunakan pada nilai siswa.',
            ]);
        }

        $komponenPenilaian->update($attributes);

        return $komponenPenilaian->refresh();
    }

    public function delete(KomponenPenilaian $komponenPenilaian, User $user): bool
    {
        $this->jenjangAccess->assertJenjang($user, $komponenPenilaian->jenjang_id);

        if ($this->hasSavedScores($komponenPenilaian)) {
            return false;
        }

        return $komponenPenilaian->delete() ?? false;
    }

    private function hasSavedScores(KomponenPenilaian $komponenPenilaian): bool
    {
        return Schema::hasTable('detail_nilai') && $komponenPenilaian->detailNilai()->exists();
    }
}
