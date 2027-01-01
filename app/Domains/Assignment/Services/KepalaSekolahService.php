<?php

namespace App\Domains\Assignment\Services;

use App\Domains\Administration\Models\Guru;
use App\Domains\Administration\Models\Jabatan;
use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\TahunAjaran;
use App\Domains\Administration\Models\UserJabatan;
use App\Domains\Administration\Services\JenjangAccessService;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KepalaSekolahService
{
    public function __construct(private JenjangAccessService $jenjangAccess) {}

    /**
     * @return array<int, array{
     *     school: Sekolah,
     *     academicYear: TahunAjaran|null,
     *     semester: Semester|null,
     *     activeAssignment: UserJabatan|null,
     *     candidates: Collection<int, Guru>,
     *     positionAvailable: bool
     * }>
     */
    public function overview(User $user): array
    {
        $schools = $this->jenjangAccess->scopeQuery(
            Sekolah::query()->with([
                'tahunAjarans' => fn (HasMany $query) => $query->orderByDesc('tanggal_mulai')->orderByDesc('id'),
                'tahunAjarans.semesters' => fn (HasMany $query) => $query->orderByDesc('tanggal_mulai')->orderByDesc('id'),
            ]),
            $user
        )->orderBy('nama_sekolah')->orderBy('id')->get();

        if ($schools->isEmpty()) {
            return [];
        }

        $schoolIds = $schools->modelKeys();
        $semesterIds = $schools
            ->flatMap(fn (Sekolah $school) => $school->tahunAjarans->flatMap(
                fn (TahunAjaran $tahunAjaran) => $tahunAjaran->semesters
            ))
            ->pluck('id')
            ->all();
        $positionsByJenjang = Jabatan::query()
            ->whereIn('jenjang_id', $schools->pluck('jenjang_id')->unique())
            ->where('nama_jabatan', 'Kepala Sekolah')
            ->orderBy('id')
            ->get()
            ->groupBy('jenjang_id');
        $activeAssignmentsByPeriod = collect();

        if ($semesterIds !== []) {
            $activeAssignmentsByPeriod = UserJabatan::query()
                ->with(['user.guru', 'jabatan'])
                ->whereIn('sekolah_id', $schoolIds)
                ->whereIn('semester_id', $semesterIds)
                ->where('status', 'aktif')
                ->whereHas('jabatan', fn (Builder $query) => $query->where('nama_jabatan', 'Kepala Sekolah'))
                ->orderByDesc('id')
                ->get()
                ->groupBy(fn (UserJabatan $assignment): string => $assignment->sekolah_id.':'.$assignment->semester_id);
        }

        $candidatesBySchool = Guru::query()
            ->with('user')
            ->whereIn('sekolah_id', $schoolIds)
            ->whereHas('user', fn (Builder $query) => $query
                ->where('status', 'aktif')
                ->whereHas('roles', fn (Builder $roles) => $roles
                    ->where('name', 'Kepsek')
                    ->where('guard_name', 'web')))
            ->orderBy('nama')
            ->orderBy('id')
            ->get()
            ->groupBy('sekolah_id');

        $assignments = [];

        foreach ($schools as $school) {
            $semesters = $school->tahunAjarans->flatMap(
                fn (TahunAjaran $tahunAjaran) => $tahunAjaran->semesters->map(
                    fn (Semester $semester): array => [
                        'academicYear' => $tahunAjaran,
                        'semester' => $semester,
                    ]
                )
            );

            if ($semesters->isEmpty()) {
                $assignments[] = $this->assignmentRow(
                    $school,
                    null,
                    null,
                    $activeAssignmentsByPeriod,
                    $positionsByJenjang,
                    $candidatesBySchool
                );

                continue;
            }

            foreach ($semesters as $period) {
                $assignments[] = $this->assignmentRow(
                    $school,
                    $period['academicYear'],
                    $period['semester'],
                    $activeAssignmentsByPeriod,
                    $positionsByJenjang,
                    $candidatesBySchool
                );
            }
        }

        return $assignments;
    }

    public function assign(int $schoolId, int $semesterId, int $headmasterUserId, User $user): UserJabatan
    {
        return DB::transaction(function () use ($schoolId, $semesterId, $headmasterUserId, $user): UserJabatan {
            $school = $this->jenjangAccess->scopeQuery(Sekolah::query(), $user)
                ->whereKey($schoolId)
                ->lockForUpdate()
                ->firstOrFail();

            $semester = Semester::query()
                ->whereKey($semesterId)
                ->whereHas('tahunAjaran', fn (Builder $query) => $query->where('sekolah_id', $school->getKey()))
                ->lockForUpdate()
                ->first();

            if (! $semester instanceof Semester) {
                throw ValidationException::withMessages([
                    'semester_id' => 'Semester harus berasal dari sekolah yang dipilih.',
                ]);
            }

            $position = Jabatan::query()
                ->where('jenjang_id', $school->jenjang_id)
                ->where('nama_jabatan', 'Kepala Sekolah')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (! $position instanceof Jabatan) {
                throw ValidationException::withMessages([
                    'jabatan_id' => 'Master jabatan "Kepala Sekolah" belum tersedia untuk jenjang sekolah ini. Minta Admin Jenjang membuat jabatan tersebut sebelum penugasan.',
                ]);
            }

            $headmaster = User::query()
                ->whereKey($headmasterUserId)
                ->where('status', 'aktif')
                ->whereHas('roles', fn (Builder $query) => $query
                    ->where('name', 'Kepsek')
                    ->where('guard_name', 'web'))
                ->whereHas('guru', fn (Builder $query) => $query->where('sekolah_id', $school->getKey()))
                ->lockForUpdate()
                ->first();

            if (! $headmaster instanceof User) {
                throw ValidationException::withMessages([
                    'kepala_sekolah_user_id' => 'Pilih akun aktif ber-role Kepsek yang memiliki profil guru pada sekolah tersebut.',
                ]);
            }

            $activeAssignments = UserJabatan::query()
                ->where('sekolah_id', $school->getKey())
                ->where('semester_id', $semester->getKey())
                ->where('status', 'aktif')
                ->whereHas('jabatan', fn (Builder $query) => $query
                    ->where('nama_jabatan', 'Kepala Sekolah')
                    ->where('jenjang_id', $school->jenjang_id))
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $currentAssignment = $activeAssignments->first(
                fn (UserJabatan $assignment): bool => (int) $assignment->user_id === (int) $headmaster->getKey()
            );
            $existingAssignment = $currentAssignment ?? UserJabatan::query()
                ->where('user_id', $headmaster->getKey())
                ->where('sekolah_id', $school->getKey())
                ->where('semester_id', $semester->getKey())
                ->whereHas('jabatan', fn (Builder $query) => $query
                    ->where('nama_jabatan', 'Kepala Sekolah')
                    ->where('jenjang_id', $school->jenjang_id))
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            foreach ($activeAssignments as $activeAssignment) {
                if (! $activeAssignment->is($currentAssignment)) {
                    $activeAssignment->update(['status' => 'nonaktif']);
                }
            }

            $attributes = [
                'tanggal_mulai' => $semester->tanggal_mulai->toDateString(),
                'tanggal_selesai' => $semester->tanggal_selesai?->toDateString(),
                'status' => 'aktif',
            ];

            if ($existingAssignment instanceof UserJabatan) {
                $existingAssignment->update($attributes);

                return $existingAssignment->refresh();
            }

            return UserJabatan::query()->create([
                'user_id' => $headmaster->getKey(),
                'jabatan_id' => $position->getKey(),
                'sekolah_id' => $school->getKey(),
                'semester_id' => $semester->getKey(),
                ...$attributes,
            ]);
        });
    }

    /**
     * @param  \Illuminate\Support\Collection<int|string, \Illuminate\Support\Collection<int, UserJabatan>>  $activeAssignmentsByPeriod
     * @param  \Illuminate\Support\Collection<int|string, \Illuminate\Support\Collection<int, Jabatan>>  $positionsByJenjang
     * @param  \Illuminate\Support\Collection<int|string, Collection<int, Guru>>  $candidatesBySchool
     * @return array{
     *     school: Sekolah,
     *     academicYear: TahunAjaran|null,
     *     semester: Semester|null,
     *     activeAssignment: UserJabatan|null,
     *     candidates: Collection<int, Guru>,
     *     positionAvailable: bool
     * }
     */
    private function assignmentRow(
        Sekolah $school,
        ?TahunAjaran $academicYear,
        ?Semester $semester,
        \Illuminate\Support\Collection $activeAssignmentsByPeriod,
        \Illuminate\Support\Collection $positionsByJenjang,
        \Illuminate\Support\Collection $candidatesBySchool
    ): array {
        $positionAvailable = $positionsByJenjang->get($school->jenjang_id, collect())->isNotEmpty();
        $activeAssignment = $semester === null
            ? null
            : $activeAssignmentsByPeriod
                ->get($school->getKey().':'.$semester->getKey(), collect())
                ->first(fn (UserJabatan $assignment): bool => (
                    (int) $assignment->jabatan->jenjang_id === (int) $school->jenjang_id
                ));

        return [
            'school' => $school,
            'academicYear' => $academicYear,
            'semester' => $semester,
            'activeAssignment' => $activeAssignment,
            'candidates' => $candidatesBySchool->get($school->getKey(), new Collection),
            'positionAvailable' => $positionAvailable,
        ];
    }
}
