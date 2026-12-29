<?php

namespace App\Domains\Assessment\Services;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Assessment\Models\KomponenPenilaian;
use App\Domains\Assignment\Models\Mengajar;
use App\Domains\Assignment\Services\WaliKelasRombelScope;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WaliKelasAssessmentService
{
    public function __construct(
        private WaliKelasRombelScope $rombelScope,
        private GradeCalculator $gradeCalculator
    ) {}

    /**
     * @return EloquentCollection<int, Rombel>
     */
    public function rombels(User $user): EloquentCollection
    {
        return $this->rombelScope->query($user)
            ->with(['kelas', 'semester.tahunAjaran'])
            ->withCount([
                'anggotaRombels as siswa_aktif_count' => fn (Builder $members) => $members
                    ->where('status', 'aktif'),
            ])
            ->orderBy('kelas_id')
            ->orderBy('nama_rombel')
            ->get();
    }

    /**
     * @return array{
     *     rombels: EloquentCollection<int, Rombel>,
     *     selectedRombel: ?Rombel,
     *     assignments: EloquentCollection<int, Mengajar>,
     *     members: ?LengthAwarePaginator,
     *     componentsByJenjang: EloquentCollection<int, EloquentCollection<int, KomponenPenilaian>>,
     *     gradeRows: array<int, array<int, array{scores: array<int, string|null>, final: float|null, predicate: string|null, status: string, complete: bool}>>,
     *     verificationRows: array<int, array{complete: int, total: int, percentage: int, status: string, missingSubjects: list<string>}>
     * }
     */
    public function classroomResults(User $user, ?int $rombelId, ?string $search = null): array
    {
        $rombels = $this->rombels($user);
        $selectedRombel = filled($rombelId)
            ? $this->rombelScope->query($user)
                ->with(['kelas', 'semester.tahunAjaran'])
                ->withCount([
                    'anggotaRombels as siswa_aktif_count' => fn (Builder $members) => $members
                        ->where('status', 'aktif'),
                ])
                ->whereKey($rombelId)
                ->firstOrFail()
            : $rombels->first();

        $assignments = $selectedRombel
            ? $this->assignmentsFor($selectedRombel)
            : new EloquentCollection;
        $componentsByJenjang = $assignments->isNotEmpty()
            ? KomponenPenilaian::query()
                ->whereIn(
                    'jenjang_id',
                    $assignments->map(fn (Mengajar $assignment) => $assignment->mapelRombel->mapel->jenjang_id)->unique()
                )
                ->orderBy('id')
                ->get()
                ->groupBy('jenjang_id')
            : new EloquentCollection;
        $members = $selectedRombel
            ? $this->membersFor($selectedRombel, $assignments, $search)
            : null;
        $gradeRows = $members
            ? $this->gradeRowsFor($members, $assignments, $componentsByJenjang)
            : [];
        $verificationRows = $members
            ? $this->verificationRowsFor($members, $assignments, $gradeRows)
            : [];

        return compact(
            'rombels',
            'selectedRombel',
            'assignments',
            'members',
            'componentsByJenjang',
            'gradeRows',
            'verificationRows'
        );
    }

    /**
     * @return EloquentCollection<int, Mengajar>
     */
    private function assignmentsFor(Rombel $rombel): EloquentCollection
    {
        return Mengajar::query()
            ->with('mapelRombel.mapel')
            ->where('status', 'aktif')
            ->whereHas('penugasanGuru', fn (Builder $assignment) => $assignment
                ->where('status', 'aktif')
                ->where('sekolah_id', $rombel->sekolah_id)
                ->where('semester_id', $rombel->semester_id))
            ->whereHas('mapelRombel', fn (Builder $mapelRombel) => $mapelRombel
                ->where('rombel_id', $rombel->getKey())
                ->where('semester_id', $rombel->semester_id)
                ->where('status', 'aktif')
                ->whereHas('mapel', fn (Builder $mapel) => $mapel
                    ->where('status', 'aktif')
                    ->where('jenjang_id', $rombel->kelas->jenjang_id)))
            ->orderBy('mapel_rombel_id')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  EloquentCollection<int, Mengajar>  $assignments
     */
    private function membersFor(Rombel $rombel, EloquentCollection $assignments, ?string $search): LengthAwarePaginator
    {
        $assignmentIds = $assignments->modelKeys();

        return AnggotaRombel::query()
            ->with([
                'siswa',
                'nilais' => fn (HasMany $grades) => $grades
                    ->whereIn('mengajar_id', $assignmentIds)
                    ->with('detailNilai'),
            ])
            ->where('rombel_id', $rombel->getKey())
            ->where('status', 'aktif')
            ->when(filled($search), function (Builder $query) use ($search): void {
                $term = trim((string) $search);
                $query->whereHas('siswa', fn (Builder $students) => $students
                    ->where('nama', 'like', '%'.$term.'%')
                    ->orWhere('nis', 'like', '%'.$term.'%')
                    ->orWhere('nisn', 'like', '%'.$term.'%'));
            })
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();
    }

    /**
     * @param  LengthAwarePaginator<int, AnggotaRombel>  $members
     * @param  EloquentCollection<int, Mengajar>  $assignments
     * @param  EloquentCollection<int, EloquentCollection<int, KomponenPenilaian>>  $componentsByJenjang
     * @return array<int, array<int, array{scores: array<int, string|null>, final: float|null, predicate: string|null, status: string, complete: bool}>>
     */
    private function gradeRowsFor(
        LengthAwarePaginator $members,
        EloquentCollection $assignments,
        EloquentCollection $componentsByJenjang
    ): array {
        $gradeRows = [];

        foreach ($members as $member) {
            $gradesByAssignment = $member->nilais->keyBy('mengajar_id');

            foreach ($assignments as $assignment) {
                $jenjangId = $assignment->mapelRombel->mapel->jenjang_id;
                $components = $componentsByJenjang->get($jenjangId, new EloquentCollection);
                $grade = $gradesByAssignment->get($assignment->getKey());

                $gradeRows[$member->getKey()][$assignment->getKey()] = $this->gradeCalculator->calculate(
                    $components,
                    $grade?->detailNilai ?? collect(),
                    $assignment->mapelRombel->nilai_kkm,
                    $assignment->mapelRombel->status_kkm
                );
            }
        }

        return $gradeRows;
    }

    /**
     * @param  LengthAwarePaginator<int, AnggotaRombel>  $members
     * @param  EloquentCollection<int, Mengajar>  $assignments
     * @param  array<int, array<int, array{scores: array<int, string|null>, final: float|null, predicate: string|null, status: string, complete: bool}>>  $gradeRows
     * @return array<int, array{complete: int, total: int, percentage: int, status: string, missingSubjects: list<string>}>
     */
    private function verificationRowsFor(
        LengthAwarePaginator $members,
        EloquentCollection $assignments,
        array $gradeRows
    ): array {
        $verificationRows = [];

        foreach ($members as $member) {
            $completeCount = 0;
            $missingSubjects = [];

            foreach ($assignments as $assignment) {
                $result = $gradeRows[$member->getKey()][$assignment->getKey()];

                if ($result['complete']) {
                    $completeCount++;

                    continue;
                }

                $missingSubjects[] = $assignment->mapelRombel->mapel->nama_mapel;
            }

            $total = $assignments->count();
            $verificationRows[$member->getKey()] = [
                'complete' => $completeCount,
                'total' => $total,
                'percentage' => $total === 0 ? 0 : (int) round($completeCount / $total * 100),
                'status' => match (true) {
                    $total === 0 => 'Belum ada mapel',
                    $completeCount === $total => 'Lengkap',
                    default => 'Belum lengkap',
                },
                'missingSubjects' => $missingSubjects,
            ];
        }

        return $verificationRows;
    }
}
