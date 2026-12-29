<?php

namespace App\Domains\Administration\Services;

use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\UserJabatan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class AcademicPeriodContextService
{
    public function __construct(private JenjangAccessService $jenjangAccess) {}

    /**
     * @return array{tahun_ajaran: string|null, semester: string|null, has_multiple: bool}
     */
    public function resolve(User $user): array
    {
        $query = Semester::query()
            ->select(['id', 'tahun_ajaran_id', 'nama_semester'])
            ->with('tahunAjaran:id,sekolah_id,nama_tahun_ajaran')
            ->where('status', 'aktif')
            ->whereHas('tahunAjaran', fn (Builder $tahunAjaran) => $tahunAjaran->where('status', 'aktif'));

        if ($user->hasAnyRole(['Admin Jenjang', 'Waka Kurikulum'])) {
            $jenjangId = $this->jenjangAccess->assignedJenjangId($user);

            if ($jenjangId === null) {
                return $this->emptyContext();
            }

            $query->whereHas(
                'tahunAjaran.sekolah',
                fn (Builder $sekolah) => $sekolah->where('jenjang_id', $jenjangId)
            );
        } elseif ($user->hasAnyRole(['Guru Mapel', 'Wali Kelas'])) {
            if ($user->hasRole('Wali Kelas') && ! $user->hasRole('Guru Mapel')) {
                $query->whereHas('userJabatans', fn (Builder $assignment) => $assignment
                    ->where('user_id', $user->getKey())
                    ->where('status', 'aktif')
                    ->whereHas('jabatan', fn (Builder $jabatan) => $jabatan
                        ->where('nama_jabatan', 'Wali Kelas')));

                $periods = $query->get();

                return $this->contextFromPeriods($periods);
            }

            $sekolahId = $user->guru()->value('sekolah_id');

            if ($sekolahId === null) {
                return $this->emptyContext();
            }

            $query->whereHas('tahunAjaran.sekolah', fn (Builder $sekolah) => $sekolah->whereKey($sekolahId));
        } elseif ($user->hasRole('Kepsek')) {
            $sekolahIds = UserJabatan::query()
                ->where('user_id', $user->getKey())
                ->where('status', 'aktif')
                ->pluck('sekolah_id')
                ->unique()
                ->values();

            if ($sekolahIds->isEmpty()) {
                return $this->emptyContext();
            }

            $query->whereHas(
                'tahunAjaran.sekolah',
                fn (Builder $sekolah) => $sekolah->whereIn('id', $sekolahIds)
            );
        }

        return $this->contextFromPeriods($query->get());
    }

    /**
     * @param  Collection<int, Semester>  $periods
     * @return array{tahun_ajaran: string|null, semester: string|null, has_multiple: bool}
     */
    private function contextFromPeriods(Collection $periods): array
    {
        $years = $periods
            ->map(fn (Semester $semester): string => $semester->tahunAjaran->nama_tahun_ajaran)
            ->unique()
            ->values();
        $semesterNames = $periods
            ->pluck('nama_semester')
            ->unique()
            ->values();

        return [
            'tahun_ajaran' => $this->displayValue($years),
            'semester' => $this->displayValue($semesterNames),
            'has_multiple' => $years->count() > 1 || $semesterNames->count() > 1,
        ];
    }

    private function displayValue(Collection $values): ?string
    {
        if ($values->isEmpty()) {
            return null;
        }

        return $values->count() === 1 ? (string) $values->first() : 'Beragam';
    }

    /**
     * @return array{tahun_ajaran: null, semester: null, has_multiple: false}
     */
    private function emptyContext(): array
    {
        return [
            'tahun_ajaran' => null,
            'semester' => null,
            'has_multiple' => false,
        ];
    }
}
