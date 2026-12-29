<?php

namespace App\Domains\Assignment\Services;

use App\Domains\Administration\Models\Guru;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\TahunAjaran;
use App\Domains\Administration\Services\JenjangAccessService;
use App\Domains\Administration\Services\RombelService;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class WaliKelasService
{
    public function __construct(
        private JenjangAccessService $jenjangAccess,
        private RombelService $rombelService
    ) {}

    /**
     * @return Collection<int, TahunAjaran>
     */
    public function availableTahunAjarans(User $user): Collection
    {
        return $this->jenjangAccess->scopeQuery(
            TahunAjaran::query()->with('sekolah'),
            $user,
            'sekolah'
        )->orderByDesc('tanggal_mulai')->orderByDesc('id')->get();
    }

    /**
     * @return Collection<int, Semester>
     */
    public function availableSemesters(User $user): Collection
    {
        return $this->jenjangAccess->scopeQuery(
            Semester::query()->with('tahunAjaran.sekolah'),
            $user,
            'tahunAjaran.sekolah'
        )->orderByDesc('tanggal_mulai')->orderByDesc('id')->get();
    }

    /**
     * @return Collection<int, Guru>
     */
    public function availableWaliKelas(User $user): Collection
    {
        return $this->jenjangAccess->scopeQuery(
            Guru::query()->with(['user', 'sekolah'])
                ->whereHas('user', function (Builder $query): void {
                    $query->where('status', 'aktif')
                        ->whereHas('roles', fn (Builder $roles) => $roles->where('name', 'Wali Kelas'));
                }),
            $user,
            'sekolah'
        )->orderBy('nama')->orderBy('id')->get();
    }

    /**
     * @param  array{tahun_ajaran_id?: int|null, semester_id?: int|null, q?: string|null}  $filters
     * @return array{rombels: LengthAwarePaginator, total: int, unassigned: int}
     */
    public function paginate(array $filters, User $user): array
    {
        $query = $this->jenjangAccess->scopeQuery(
            Rombel::query()->with([
                'sekolah',
                'kelas',
                'semester.tahunAjaran',
                'userJabatan.jabatan',
                'userJabatan.user.guru',
            ])->withCount([
                'userJabatan as wali_kelas_aktif_count' => function (Builder $assignment): void {
                    $assignment->where('status', 'aktif')
                        ->whereHas('jabatan', fn (Builder $jabatan) => $jabatan->where('nama_jabatan', 'Wali Kelas'));
                },
            ])->where('status', 'aktif'),
            $user,
            'sekolah'
        );

        if (filled($filters['tahun_ajaran_id'] ?? null)) {
            $tahunAjaran = $this->jenjangAccess->scopeQuery(
                TahunAjaran::query(),
                $user,
                'sekolah'
            )->whereKey((int) $filters['tahun_ajaran_id'])->firstOrFail();
            $query->whereHas(
                'semester',
                fn (Builder $semester) => $semester->where('tahun_ajaran_id', $tahunAjaran->getKey())
            );
        }

        $semester = null;
        if (filled($filters['semester_id'] ?? null)) {
            $semester = $this->jenjangAccess->scopeQuery(
                Semester::query()->with('tahunAjaran'),
                $user,
                'tahunAjaran.sekolah'
            )->whereKey((int) $filters['semester_id'])->firstOrFail();

            if (
                filled($filters['tahun_ajaran_id'] ?? null)
                && (int) $semester->tahun_ajaran_id !== (int) $filters['tahun_ajaran_id']
            ) {
                throw ValidationException::withMessages([
                    'semester_id' => 'Semester harus berasal dari tahun ajaran yang dipilih.',
                ]);
            }

            $query->where('semester_id', $semester->getKey());
        }

        if (filled($filters['q'] ?? null)) {
            $search = trim((string) $filters['q']);
            $query->where(function (Builder $rombels) use ($search): void {
                $rombels->where('nama_rombel', 'like', '%'.$search.'%')
                    ->orWhereHas(
                        'userJabatan.user',
                        fn (Builder $user) => $user->where('nama', 'like', '%'.$search.'%')
                    )
                    ->orWhereHas(
                        'userJabatan.user.guru',
                        fn (Builder $guru) => $guru->where('nama', 'like', '%'.$search.'%')
                    );
            });
        }

        $unassignedQuery = clone $query;
        $unassigned = $unassignedQuery->whereDoesntHave(
            'userJabatan',
            fn (Builder $assignment) => $assignment->where('status', 'aktif')
                ->whereHas('jabatan', fn (Builder $jabatan) => $jabatan->where('nama_jabatan', 'Wali Kelas'))
        )->count();
        $total = (clone $query)->count();
        $rombels = $query->orderBy('nama_rombel')->orderBy('id')->paginate(15)->withQueryString();

        if ($semester !== null && $rombels->isNotEmpty()) {
            $this->attachAssignmentHistory($rombels, $semester);
        }

        return [
            'rombels' => $rombels,
            'total' => $total,
            'unassigned' => $unassigned,
        ];
    }

    public function assign(Rombel $rombel, int $teacherUserId, User $user): Rombel
    {
        $rombel = $this->jenjangAccess->scopeQuery(
            Rombel::query()->with(['kelas', 'semester']),
            $user,
            'sekolah'
        )->whereKey($rombel->getKey())
            ->where('status', 'aktif')
            ->firstOrFail();

        return $this->rombelService->update($rombel, [
            'kelas_id' => (int) $rombel->kelas_id,
            'tahun_ajaran_id' => (int) $rombel->semester->tahun_ajaran_id,
            'semester_id' => (int) $rombel->semester_id,
            'wali_kelas_user_id' => $teacherUserId,
            'nama_rombel' => $rombel->nama_rombel,
            'status' => $rombel->status,
        ], $user);
    }

    private function attachAssignmentHistory(LengthAwarePaginator $rombels, Semester $semester): void
    {
        $currentRombels = $rombels->getCollection();
        $historyQuery = Rombel::query()
            ->with(['semester.tahunAjaran', 'userJabatan.user.guru'])
            ->whereHas('semester', fn (Builder $query) => $query->whereDate('tanggal_mulai', '<', $semester->tanggal_mulai))
            ->where(function (Builder $query) use ($currentRombels): void {
                foreach ($currentRombels as $rombel) {
                    $query->orWhere(function (Builder $matchingRombel) use ($rombel): void {
                        $matchingRombel->where('sekolah_id', $rombel->sekolah_id)
                            ->where('kelas_id', $rombel->kelas_id)
                            ->where('nama_rombel', $rombel->nama_rombel);
                    });
                }
            })
            ->orderByDesc('id')
            ->get();

        $historyQuery = $historyQuery->sortByDesc(
            fn (Rombel $historyRombel): int => $historyRombel->semester->tanggal_mulai->getTimestamp()
        )->values();

        $historyByRombel = [];
        foreach ($historyQuery as $historyRombel) {
            $historyByRombel[$this->rombelKey($historyRombel)][] = $historyRombel;
        }

        foreach ($currentRombels as $rombel) {
            $rombel->setRelation(
                'assignmentHistory',
                collect($historyByRombel[$this->rombelKey($rombel)] ?? [])
            );
        }
    }

    private function rombelKey(Rombel $rombel): string
    {
        return $rombel->sekolah_id.':'.$rombel->kelas_id.':'.$rombel->nama_rombel;
    }
}
