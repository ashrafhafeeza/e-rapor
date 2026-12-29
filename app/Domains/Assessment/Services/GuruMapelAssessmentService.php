<?php

namespace App\Domains\Assessment\Services;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Assessment\Models\KomponenPenilaian;
use App\Domains\Assessment\Models\Nilai;
use App\Domains\Assignment\Models\MapelRombel;
use App\Domains\Assignment\Models\Mengajar;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GuruMapelAssessmentService
{
    public function __construct(private GradeCalculator $gradeCalculator) {}

    /**
     * @return Collection<int, Mengajar>
     */
    public function assignments(User $user): Collection
    {
        return $this->assignmentsQuery($user)
            ->get()
            ->filter(fn (Mengajar $assignment): bool => $this->hasConsistentAssignmentContext($assignment))
            ->values();
    }

    public function students(User $user, ?string $search = null): LengthAwarePaginator
    {
        $rombelIds = $this->assignments($user)
            ->pluck('mapelRombel.rombel_id')
            ->filter()
            ->unique()
            ->values();

        return AnggotaRombel::query()
            ->with(['siswa', 'rombel.kelas', 'rombel.semester.tahunAjaran'])
            ->whereIn('rombel_id', $rombelIds)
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

    public function assignment(int $assignmentId, User $user): Mengajar
    {
        $assignment = $this->assignmentsQuery($user)
            ->whereKey($assignmentId)
            ->firstOrFail();

        return $this->assertAssignmentContext($assignment);
    }

    /**
     * @return array{
     *     mengajar: Mengajar,
     *     components: Collection<int, KomponenPenilaian>,
     *     members: Collection<int, AnggotaRombel>,
     *     gradeRows: array<int, array{scores: array<int, string|null>, final: float|null, predicate: string|null, status: string, complete: bool}>,
     *     weightsTotal: float,
     *     weightsValid: bool
     * }
     */
    public function gradebook(Mengajar $mengajar, User $user, ?string $search = null): array
    {
        $assignment = $this->accessibleAssignment($mengajar, $user);
        $components = $this->componentsFor($assignment);
        $members = AnggotaRombel::query()
            ->with([
                'siswa',
                'nilais' => fn (HasMany $query) => $query
                    ->where('mengajar_id', $assignment->getKey())
                    ->with('detailNilai.komponenPenilaian'),
            ])
            ->where('rombel_id', $assignment->mapelRombel->rombel_id)
            ->where(function (Builder $query) use ($assignment): void {
                $query->where('status', 'aktif')
                    ->orWhereHas('nilais', fn (Builder $grades) => $grades
                        ->where('mengajar_id', $assignment->getKey()));
            })
            ->when(filled($search), function (Builder $query) use ($search): void {
                $term = trim((string) $search);
                $query->whereHas('siswa', fn (Builder $students) => $students
                    ->where('nama', 'like', '%'.$term.'%')
                    ->orWhere('nis', 'like', '%'.$term.'%')
                    ->orWhere('nisn', 'like', '%'.$term.'%'));
            })
            ->orderBy('id')
            ->get()
            ->sortBy(fn (AnggotaRombel $member): string => mb_strtolower($member->siswa->nama))
            ->values();

        $gradeRows = [];

        foreach ($members as $member) {
            $grade = $member->nilais->first();
            $gradeRows[$member->getKey()] = $this->gradeCalculator->calculate(
                $components,
                $grade?->detailNilai ?? collect(),
                $assignment->mapelRombel->nilai_kkm,
                $assignment->mapelRombel->status_kkm
            );
        }

        $weightsInHundredths = $this->gradeCalculator->weightsInHundredths($components);

        return [
            'mengajar' => $assignment,
            'components' => $components,
            'members' => $members,
            'gradeRows' => $gradeRows,
            'weightsTotal' => $weightsInHundredths / 100,
            'weightsValid' => $components->isNotEmpty() && $weightsInHundredths === 10000,
        ];
    }

    /**
     * @return array{
     *     mengajar: Mengajar,
     *     components: Collection<int, KomponenPenilaian>,
     *     members: Collection<int, AnggotaRombel>,
     *     gradeRows: array<int, array{scores: array<int, string|null>, final: float|null, predicate: string|null, status: string}>,
     *     weightsTotal: float,
     *     weightsValid: bool
     * }
     */
    public function gradeResults(Mengajar $mengajar, User $user, ?string $search = null): array
    {
        $gradebook = $this->gradebook($mengajar, $user, $search);
        $gradebook['members'] = $gradebook['members']
            ->filter(fn (AnggotaRombel $member): bool => collect(
                $gradebook['gradeRows'][$member->getKey()]['scores']
            )->contains(fn (?string $score): bool => $score !== null))
            ->values();

        return $gradebook;
    }

    /**
     * @param  array<int|string, array<int|string, int|float|string|null>>  $grades
     */
    public function saveGrades(Mengajar $mengajar, array $grades, User $user): void
    {
        DB::transaction(function () use ($mengajar, $grades, $user): void {
            $assignment = $this->accessibleAssignment($mengajar, $user, true);
            $components = $this->componentsFor($assignment);
            $componentIds = $components->modelKeys();
            $memberIds = array_map('intval', array_keys($grades));
            $members = AnggotaRombel::query()
                ->where('rombel_id', $assignment->mapelRombel->rombel_id)
                ->where('status', 'aktif')
                ->whereKey($memberIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($members->count() !== count($memberIds)) {
                throw ValidationException::withMessages([
                    'nilai' => 'Nilai hanya dapat diubah untuk siswa aktif pada rombel yang ditugaskan.',
                ]);
            }

            $hasAnyScore = collect($grades)
                ->flatten()
                ->contains(fn ($value): bool => $value !== null && $value !== '');

            if ($hasAnyScore && ($components->isEmpty() || $this->gradeCalculator->weightsInHundredths($components) !== 10000)) {
                throw ValidationException::withMessages([
                    'komponen_penilaian' => 'Total bobot komponen penilaian harus tepat 100% sebelum nilai disimpan.',
                ]);
            }

            $existingGrades = Nilai::query()
                ->where('mengajar_id', $assignment->getKey())
                ->whereIn('anggota_rombel_id', $memberIds)
                ->with('detailNilai')
                ->get()
                ->keyBy('anggota_rombel_id');

            foreach ($grades as $memberId => $componentScores) {
                $memberId = (int) $memberId;
                $scoreDetails = [];

                foreach ($componentScores as $componentId => $score) {
                    $componentId = (int) $componentId;

                    if (! in_array($componentId, $componentIds, true)) {
                        throw ValidationException::withMessages([
                            'nilai' => 'Komponen nilai tidak sesuai dengan jenjang mata pelajaran ini.',
                        ]);
                    }

                    if ($score !== null && $score !== '') {
                        $scoreDetails[$componentId] = $score;
                    }
                }

                $grade = $existingGrades->get($memberId);

                if ($scoreDetails === []) {
                    $grade?->delete();

                    continue;
                }

                $grade ??= Nilai::query()->create([
                    'mengajar_id' => $assignment->getKey(),
                    'anggota_rombel_id' => $memberId,
                ]);

                $currentScores = $grade->detailNilai
                    ->mapWithKeys(fn ($detail): array => [
                        (int) $detail->komponen_penilaian_id => (string) $detail->nilai,
                    ])
                    ->sortKeys()
                    ->all();
                $nextScores = collect($scoreDetails)
                    ->map(fn ($score): string => number_format((float) $score, 2, '.', ''))
                    ->sortKeys()
                    ->all();

                if ($currentScores === $nextScores) {
                    continue;
                }

                $grade->detailNilai()->delete();

                foreach ($scoreDetails as $componentId => $score) {
                    $grade->detailNilai()->create([
                        'komponen_penilaian_id' => $componentId,
                        'nilai' => $score,
                    ]);
                }
            }
        });
    }

    public function updateKkm(Mengajar $mengajar, string|int|float $nilaiKkm, User $user): void
    {
        DB::transaction(function () use ($mengajar, $nilaiKkm, $user): void {
            $assignment = $this->accessibleAssignment($mengajar, $user, true);
            $mapelRombel = MapelRombel::query()
                ->whereKey($assignment->mapelRombel->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $mapelRombel->update([
                'nilai_kkm' => $nilaiKkm,
                'status_kkm' => 'aktif',
            ]);
        });
    }

    public function createKkm(Mengajar $mengajar, string|int|float $nilaiKkm, User $user): void
    {
        DB::transaction(function () use ($mengajar, $nilaiKkm, $user): void {
            $assignment = $this->accessibleAssignment($mengajar, $user, true);
            $mapelRombel = MapelRombel::query()
                ->whereKey($assignment->mapelRombel->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($mapelRombel->nilai_kkm !== null) {
                throw ValidationException::withMessages([
                    'penugasan' => 'KKM untuk penugasan ini sudah tersedia. Ubah nilainya pada daftar KKM.',
                ]);
            }

            $mapelRombel->update([
                'nilai_kkm' => $nilaiKkm,
                'status_kkm' => 'aktif',
            ]);
        });
    }

    public function updateKkmStatus(Mengajar $mengajar, string $status, User $user): void
    {
        DB::transaction(function () use ($mengajar, $status, $user): void {
            $assignment = $this->accessibleAssignment($mengajar, $user, true);
            $mapelRombel = MapelRombel::query()
                ->whereKey($assignment->mapelRombel->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($mapelRombel->nilai_kkm === null && $status === 'aktif') {
                throw ValidationException::withMessages([
                    'status_kkm' => 'Atur nilai KKM terlebih dahulu sebelum mengaktifkannya.',
                ]);
            }

            $mapelRombel->update(['status_kkm' => $status]);
        });
    }

    /**
     * @return Builder<Mengajar>
     */
    private function assignmentsQuery(User $user): Builder
    {
        $teacherId = $user->guru()->value('id');
        abort_if($teacherId === null, 404);

        return Mengajar::query()
            ->with([
                'penugasanGuru.semester.tahunAjaran',
                'mapelRombel.mapel',
                'mapelRombel.rombel.kelas',
                'mapelRombel.semester.tahunAjaran',
            ])
            ->where('status', 'aktif')
            ->whereHas('penugasanGuru', fn (Builder $query) => $query
                ->where('guru_id', $teacherId)
                ->where('status', 'aktif'))
            ->whereHas('mapelRombel', fn (Builder $query) => $query->where('status', 'aktif'))
            ->whereHas('mapelRombel.rombel', fn (Builder $query) => $query->where('status', 'aktif'))
            ->orderBy('id');
    }

    private function accessibleAssignment(Mengajar $mengajar, User $user, bool $lockForUpdate = false): Mengajar
    {
        $query = $this->assignmentsQuery($user)->whereKey($mengajar->getKey());

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $this->assertAssignmentContext($query->firstOrFail());
    }

    private function assertAssignmentContext(Mengajar $assignment): Mengajar
    {
        abort_unless($this->hasConsistentAssignmentContext($assignment), 404);

        return $assignment;
    }

    private function hasConsistentAssignmentContext(Mengajar $assignment): bool
    {
        $mapelRombel = $assignment->mapelRombel;
        $rombel = $mapelRombel->rombel;
        $penugasanGuru = $assignment->penugasanGuru;

        return (int) $mapelRombel->semester_id === (int) $rombel->semester_id
            && (int) $penugasanGuru->semester_id === (int) $mapelRombel->semester_id
            && (int) $penugasanGuru->sekolah_id === (int) $rombel->sekolah_id;
    }

    /**
     * @return Collection<int, KomponenPenilaian>
     */
    private function componentsFor(Mengajar $mengajar): Collection
    {
        return KomponenPenilaian::query()
            ->where('jenjang_id', $mengajar->mapelRombel->mapel->jenjang_id)
            ->orderBy('id')
            ->get();
    }
}
