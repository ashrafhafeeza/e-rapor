<?php

namespace App\Domains\Assignment\Services;

use App\Domains\Administration\Models\Guru;
use App\Domains\Administration\Models\Mapel;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\TahunAjaran;
use App\Domains\Administration\Services\JenjangAccessService;
use App\Domains\Assignment\Models\MapelRombel;
use App\Domains\Assignment\Models\Mengajar;
use App\Domains\Assignment\Models\PenugasanGuru;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class PenugasanGuruService
{
    public function __construct(private JenjangAccessService $jenjangAccess) {}

    /**
     * @return Collection<int, Guru>
     */
    public function availableGurus(User $user): Collection
    {
        return $this->jenjangAccess->scopeQuery(
            Guru::query()->with(['sekolah', 'user.roles'])
                ->whereHas('user', function (Builder $query): void {
                    $query->where('status', 'aktif')
                        ->whereHas('roles', fn (Builder $roles) => $roles->where('name', 'Guru Mapel'));
                }),
            $user,
            'sekolah'
        )->orderBy('nama')->orderBy('id')->get();
    }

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
     * @return Collection<int, Rombel>
     */
    public function availableRombels(User $user): Collection
    {
        return $this->jenjangAccess->scopeQuery(
            Rombel::query()->with(['sekolah', 'semester']),
            $user,
            'sekolah'
        )->where('status', 'aktif')->orderBy('nama_rombel')->orderBy('id')->get();
    }

    /**
     * @return Collection<int, Mapel>
     */
    public function availableMapels(User $user): Collection
    {
        return $this->jenjangAccess->scopeQuery(
            Mapel::query()->where('status', 'aktif'),
            $user
        )->orderBy('nama_mapel')->orderBy('id')->get();
    }

    /**
     * @param  array{tahun_ajaran_id?: int|null, semester_id?: int|null, q?: string|null}  $filters
     */
    public function paginate(array $filters, User $user): LengthAwarePaginator
    {
        $query = $this->jenjangAccess->scopeQuery(
            Mengajar::query()->with([
                'penugasanGuru.guru',
                'penugasanGuru.guru.sekolah',
                'penugasanGuru.guru.user.roles',
                'mapelRombel.mapel',
                'mapelRombel.rombel.sekolah',
                'mapelRombel.semester.tahunAjaran',
            ]),
            $user,
            'mapelRombel.rombel.sekolah'
        );

        if (filled($filters['tahun_ajaran_id'] ?? null)) {
            $query->whereHas(
                'mapelRombel.semester',
                fn (Builder $semester) => $semester->where('tahun_ajaran_id', (int) $filters['tahun_ajaran_id'])
            );
        }

        if (filled($filters['semester_id'] ?? null)) {
            $query->whereHas(
                'mapelRombel.semester',
                fn (Builder $semester) => $semester->whereKey((int) $filters['semester_id'])
            );
        }

        if (filled($filters['q'] ?? null)) {
            $search = trim((string) $filters['q']);
            $query->where(function (Builder $assignments) use ($search): void {
                $assignments->whereHas(
                    'penugasanGuru.guru',
                    fn (Builder $guru) => $guru->where('nama', 'like', '%'.$search.'%')
                )->orWhereHas(
                    'mapelRombel.mapel',
                    fn (Builder $mapel) => $mapel->where('nama_mapel', 'like', '%'.$search.'%')
                )->orWhereHas(
                    'mapelRombel.rombel',
                    fn (Builder $rombel) => $rombel->where('nama_rombel', 'like', '%'.$search.'%')
                );
            });
        }

        return $query->orderByDesc('id')->paginate(15)->withQueryString();
    }

    /**
     * @param  array{guru_id: int, tahun_ajaran_id: int, semester_id: int, rombel_id: int, mapel_id: int, status: string}  $attributes
     */
    public function create(array $attributes, User $user): Mengajar
    {
        $context = $this->resolveAssignmentContext($attributes, $user);

        return DB::transaction(function () use ($attributes, $context): Mengajar {
            $this->lockTeacherAccount($context['guru']);
            [$penugasanGuru, $mapelRombel] = $this->firstOrCreateParents($context);

            $mengajar = Mengajar::query()->firstOrNew([
                'penugasan_guru_id' => $penugasanGuru->getKey(),
                'mapel_rombel_id' => $mapelRombel->getKey(),
            ]);

            if ($mengajar->exists && $mengajar->status === 'aktif') {
                throw ValidationException::withMessages([
                    'mapel_id' => 'Guru tersebut sudah ditugaskan pada mata pelajaran dan rombel ini.',
                ]);
            }

            $mengajar->status = $attributes['status'];
            $mengajar->save();

            $this->syncParentStatuses($penugasanGuru, $mapelRombel);

            return $mengajar;
        });
    }

    /**
     * @param  array{guru_id: int, tahun_ajaran_id: int, semester_id: int, rombel_id: int, mapel_id: int, status: string}  $attributes
     */
    public function update(Mengajar $mengajar, array $attributes, User $user): void
    {
        $assignment = $this->accessibleAssignment($mengajar, $user);
        $contextChanged = $this->assignmentInputChanged($assignment, $attributes);

        if ($contextChanged && $this->hasAcademicHistory($assignment)) {
            throw ValidationException::withMessages([
                'mengajar' => 'Penugasan tidak dapat dipindahkan karena sudah digunakan oleh data akademik.',
            ]);
        }

        $context = $this->resolveAssignmentContext($attributes, $user, $contextChanged ? null : $assignment);

        DB::transaction(function () use ($assignment, $attributes, $context, $user): void {
            $lockedAssignment = $this->accessibleAssignment($assignment, $user, true);
            $oldPenugasanGuru = $lockedAssignment->penugasanGuru;
            $oldMapelRombel = $lockedAssignment->mapelRombel;

            if ($this->assignmentInputChanged($lockedAssignment, $attributes) && $this->hasAcademicHistory($lockedAssignment)) {
                throw ValidationException::withMessages([
                    'mengajar' => 'Penugasan tidak dapat dipindahkan karena sudah digunakan oleh data akademik.',
                ]);
            }

            $this->lockTeacherAccount($context['guru']);
            [$penugasanGuru, $mapelRombel] = $this->firstOrCreateParents($context);

            $alreadyAssigned = Mengajar::query()
                ->where('penugasan_guru_id', $penugasanGuru->getKey())
                ->where('mapel_rombel_id', $mapelRombel->getKey())
                ->where($lockedAssignment->getKeyName(), '!=', $lockedAssignment->getKey())
                ->exists();

            if ($alreadyAssigned) {
                throw ValidationException::withMessages([
                    'mapel_id' => 'Guru tersebut sudah memiliki penugasan pada mata pelajaran dan rombel ini.',
                ]);
            }

            $lockedAssignment->update([
                'penugasan_guru_id' => $penugasanGuru->getKey(),
                'mapel_rombel_id' => $mapelRombel->getKey(),
                'status' => $attributes['status'],
            ]);

            $this->syncParentStatuses($oldPenugasanGuru, $oldMapelRombel);
            $this->syncParentStatuses($penugasanGuru, $mapelRombel);
        });
    }

    public function updateStatus(Mengajar $mengajar, string $status, User $user): void
    {
        DB::transaction(function () use ($mengajar, $status, $user): void {
            $assignment = $this->accessibleAssignment($mengajar, $user, true);
            $assignment->update(['status' => $status]);
            $this->syncParentStatuses($assignment->penugasanGuru, $assignment->mapelRombel);
        });
    }

    public function delete(Mengajar $mengajar, User $user): bool
    {
        $assignment = $this->accessibleAssignment($mengajar, $user);

        if ($this->hasAcademicHistory($assignment)) {
            return false;
        }

        try {
            return DB::transaction(function () use ($assignment, $user): bool {
                $lockedAssignment = $this->accessibleAssignment($assignment, $user, true);

                if ($this->hasAcademicHistory($lockedAssignment)) {
                    return false;
                }

                $penugasanGuru = $lockedAssignment->penugasanGuru;
                $mapelRombel = $lockedAssignment->mapelRombel;
                $deleted = $lockedAssignment->delete();

                if ($deleted) {
                    $this->syncParentStatuses($penugasanGuru, $mapelRombel);
                }

                return $deleted;
            });
        } catch (QueryException $exception) {
            if (($exception->errorInfo[0] ?? $exception->getCode()) !== '23000') {
                throw $exception;
            }

            return false;
        }
    }

    /**
     * @param  array{guru_id: int, tahun_ajaran_id: int, semester_id: int, rombel_id: int, mapel_id: int, status: string}  $attributes
     * @return array{guru: Guru, semester: Semester, rombel: Rombel, mapel: Mapel}
     */
    private function resolveAssignmentContext(array $attributes, User $user, ?Mengajar $currentAssignment = null): array
    {
        $guru = $this->jenjangAccess->scopeQuery(
            Guru::query()->with(['user.roles', 'sekolah']),
            $user,
            'sekolah'
        )->whereKey($attributes['guru_id'])
            ->firstOrFail();

        $isEligibleGuru = $guru->user->status === 'aktif'
            && $guru->user->roles->contains('name', 'Guru Mapel');
        $isCurrentGuru = $currentAssignment !== null
            && (int) $currentAssignment->penugasanGuru->guru_id === (int) $guru->getKey();

        if (! $isEligibleGuru && ! $isCurrentGuru) {
            throw ValidationException::withMessages([
                'guru_id' => 'Guru harus aktif dan memiliki role Guru Mapel untuk penugasan baru.',
            ]);
        }

        $tahunAjaran = $this->jenjangAccess->scopeQuery(
            TahunAjaran::query()->with('sekolah'),
            $user,
            'sekolah'
        )->whereKey($attributes['tahun_ajaran_id'])->firstOrFail();

        if ((int) $tahunAjaran->sekolah_id !== (int) $guru->sekolah_id) {
            throw ValidationException::withMessages([
                'tahun_ajaran_id' => 'Tahun ajaran harus berasal dari sekolah guru yang dipilih.',
            ]);
        }

        $semester = $this->jenjangAccess->scopeQuery(
            Semester::query()->with('tahunAjaran'),
            $user,
            'tahunAjaran.sekolah'
        )->whereKey($attributes['semester_id'])->firstOrFail();

        if ((int) $semester->tahun_ajaran_id !== (int) $tahunAjaran->getKey()) {
            throw ValidationException::withMessages([
                'semester_id' => 'Semester harus berasal dari tahun ajaran yang dipilih.',
            ]);
        }

        $rombel = $this->jenjangAccess->scopeQuery(
            Rombel::query()->with('sekolah'),
            $user,
            'sekolah'
        )->whereKey($attributes['rombel_id'])->firstOrFail();

        $isCurrentRombel = $currentAssignment !== null
            && (int) $currentAssignment->mapelRombel->rombel_id === (int) $rombel->getKey();

        if ($rombel->status !== 'aktif' && ! $isCurrentRombel) {
            throw ValidationException::withMessages([
                'rombel_id' => 'Rombel nonaktif tidak dapat dipilih untuk penugasan baru.',
            ]);
        }

        if (
            (int) $rombel->sekolah_id !== (int) $guru->sekolah_id
            || (int) $rombel->semester_id !== (int) $semester->getKey()
        ) {
            throw ValidationException::withMessages([
                'rombel_id' => 'Rombel harus berada pada sekolah dan semester guru yang dipilih.',
            ]);
        }

        $mapel = $this->jenjangAccess->scopeQuery(
            Mapel::query(),
            $user
        )->whereKey($attributes['mapel_id'])->firstOrFail();

        $isCurrentMapel = $currentAssignment !== null
            && (int) $currentAssignment->mapelRombel->mapel_id === (int) $mapel->getKey();

        if ($mapel->status !== 'aktif' && ! $isCurrentMapel) {
            throw ValidationException::withMessages([
                'mapel_id' => 'Mata pelajaran nonaktif tidak dapat dipilih untuk penugasan baru.',
            ]);
        }

        if ((int) $mapel->jenjang_id !== (int) $rombel->sekolah->jenjang_id) {
            throw ValidationException::withMessages([
                'mapel_id' => 'Mata pelajaran harus sesuai dengan jenjang sekolah rombel.',
            ]);
        }

        return compact('guru', 'semester', 'rombel', 'mapel');
    }

    /**
     * @param  array{guru: Guru, semester: Semester, rombel: Rombel, mapel: Mapel}  $context
     * @return array{0: PenugasanGuru, 1: MapelRombel}
     */
    private function firstOrCreateParents(array $context): array
    {
        $penugasanGuru = PenugasanGuru::query()->firstOrCreate(
            [
                'guru_id' => $context['guru']->getKey(),
                'sekolah_id' => $context['guru']->sekolah_id,
                'semester_id' => $context['semester']->getKey(),
            ],
            [
                'tanggal_mulai' => $context['semester']->tanggal_mulai,
                'tanggal_selesai' => $context['semester']->tanggal_selesai,
                'status' => 'aktif',
            ]
        );

        $mapelRombel = MapelRombel::query()->firstOrCreate(
            [
                'mapel_id' => $context['mapel']->getKey(),
                'rombel_id' => $context['rombel']->getKey(),
                'semester_id' => $context['semester']->getKey(),
            ],
            [
                'nilai_kkm' => null,
                'status_kkm' => 'nonaktif',
                'status' => 'aktif',
            ]
        );

        return [$penugasanGuru, $mapelRombel];
    }

    private function lockTeacherAccount(Guru $guru): void
    {
        User::query()->whereKey($guru->user_id)->lockForUpdate()->firstOrFail();
    }

    private function accessibleAssignment(Mengajar $mengajar, User $user, bool $lockForUpdate = false): Mengajar
    {
        $query = $this->jenjangAccess->scopeQuery(
            Mengajar::query()->with(['penugasanGuru', 'mapelRombel']),
            $user,
            'mapelRombel.rombel.sekolah'
        )->whereKey($mengajar->getKey());

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->firstOrFail();
    }

    /**
     * @param  array{guru_id: int, tahun_ajaran_id: int, semester_id: int, rombel_id: int, mapel_id: int, status: string}  $attributes
     */
    private function assignmentInputChanged(Mengajar $mengajar, array $attributes): bool
    {
        return (int) $mengajar->penugasanGuru->guru_id !== (int) $attributes['guru_id']
            || (int) $mengajar->penugasanGuru->semester_id !== (int) $attributes['semester_id']
            || (int) $mengajar->mapelRombel->mapel_id !== (int) $attributes['mapel_id']
            || (int) $mengajar->mapelRombel->rombel_id !== (int) $attributes['rombel_id']
            || (int) $mengajar->mapelRombel->semester_id !== (int) $attributes['semester_id'];
    }

    private function hasAcademicHistory(Mengajar $mengajar): bool
    {
        foreach (['nilai', 'catatan_nilai'] as $table) {
            if (
                Schema::hasTable($table)
                && Schema::hasColumn($table, 'mengajar_id')
                && DB::table($table)->where('mengajar_id', $mengajar->getKey())->exists()
            ) {
                return true;
            }
        }

        return false;
    }

    private function syncParentStatuses(PenugasanGuru $penugasanGuru, MapelRombel $mapelRombel): void
    {
        $penugasanGuru->update([
            'status' => $penugasanGuru->mengajars()->where('status', 'aktif')->exists() ? 'aktif' : 'nonaktif',
        ]);
        $mapelRombel->update([
            'status' => $mapelRombel->mengajars()->where('status', 'aktif')->exists() ? 'aktif' : 'nonaktif',
        ]);
    }
}
