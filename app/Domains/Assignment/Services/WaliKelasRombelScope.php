<?php

namespace App\Domains\Assignment\Services;

use App\Domains\Administration\Models\Rombel;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class WaliKelasRombelScope
{
    /**
     * @return Builder<Rombel>
     */
    public function query(User $user): Builder
    {
        return Rombel::query()
            ->where('status', 'aktif')
            ->whereHas('semester', function (Builder $semester): void {
                $semester->where('status', 'aktif')
                    ->whereHas('tahunAjaran', fn (Builder $tahunAjaran) => $tahunAjaran->where('status', 'aktif'));
            })
            ->whereHas('userJabatan', function (Builder $assignment) use ($user): void {
                $assignment->where('user_id', $user->getKey())
                    ->where('status', 'aktif')
                    ->whereColumn('user_jabatan.sekolah_id', 'rombel.sekolah_id')
                    ->whereColumn('user_jabatan.semester_id', 'rombel.semester_id')
                    ->whereHas('jabatan', fn (Builder $jabatan) => $jabatan->where('nama_jabatan', 'Wali Kelas'));
            });
    }
}
