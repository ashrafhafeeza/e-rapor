<?php

namespace App\Domains\ReportCard\Services;

use App\Domains\ReportCard\Models\Rapor;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class KepsekRaporScope
{
    /**
     * @return Builder<Rapor>
     */
    public function query(User $kepalaSekolah): Builder
    {
        abort_unless(
            $kepalaSekolah->hasRole('Kepsek') && $kepalaSekolah->can('report-cards.view'),
            403
        );

        return Rapor::query()
            ->whereHas('anggotaRombel.rombel', function (Builder $rombel) use ($kepalaSekolah): void {
                $rombel
                    ->where('status', 'aktif')
                    ->whereColumn('rapor.semester_id', 'rombel.semester_id')
                    ->whereHas('semester', fn (Builder $semester) => $semester
                        ->where('status', 'aktif')
                        ->whereHas('tahunAjaran', fn (Builder $year) => $year->where('status', 'aktif')))
                    ->whereHas('sekolah.userJabatans', function (Builder $assignment) use ($kepalaSekolah): void {
                        $assignment
                            ->where('user_id', $kepalaSekolah->getKey())
                            ->where('status', 'aktif')
                            ->whereColumn('user_jabatan.sekolah_id', 'rombel.sekolah_id')
                            ->whereColumn('user_jabatan.semester_id', 'rombel.semester_id')
                            ->whereHas(
                                'jabatan',
                                fn (Builder $position) => $position->where('nama_jabatan', 'Kepala Sekolah')
                            );
                    });
            })
            ->whereHas('anggotaRombel', fn (Builder $member) => $member
                ->where('status', 'aktif')
                ->whereHas('siswa', fn (Builder $student) => $student->where('status', 'aktif')));
    }
}
