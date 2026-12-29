<?php

namespace App\Domains\Administration\Services;

use App\Domains\Administration\Models\Guru;
use App\Domains\Administration\Models\Jabatan;
use App\Domains\Administration\Models\Kelas;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\TahunAjaran;
use App\Domains\Administration\Models\UserJabatan;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class RombelService
{
    public function __construct(private JenjangAccessService $jenjangAccess) {}

    /**
     * @return Collection<int, Sekolah>
     */
    public function availableSchools(User $user): Collection
    {
        return $this->jenjangAccess->availableSchools($user);
    }

    /**
     * @return Collection<int, Kelas>
     */
    public function availableKelas(User $user): Collection
    {
        return $this->jenjangAccess->scopeQuery(
            Kelas::query()->where('status', 'aktif'),
            $user
        )->orderBy('tingkat')->orderBy('id')->get();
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
     * @param  array{sekolah_id?: int|null, semester_id?: int|null}  $filters
     */
    public function paginate(array $filters, User $user): LengthAwarePaginator
    {
        $query = $this->jenjangAccess->scopeQuery(
            Rombel::query()->with([
                'sekolah',
                'kelas.jenjang',
                'semester.tahunAjaran',
                'userJabatan.user.guru',
            ]),
            $user,
            'sekolah'
        )->orderBy('nama_rombel')->orderBy('id');

        if (filled($filters['sekolah_id'] ?? null)) {
            $schoolId = (int) $filters['sekolah_id'];
            $this->jenjangAccess->assertSchool($user, $schoolId);
            $query->where('sekolah_id', $schoolId);
        }

        if (filled($filters['semester_id'] ?? null)) {
            $semester = $this->accessibleSemester((int) $filters['semester_id'], $user);
            $query->where('semester_id', $semester->getKey());
        }

        return $query->paginate(15)->withQueryString();
    }

    /**
     * @param  array{kelas_id: int, tahun_ajaran_id: int, semester_id: int, wali_kelas_user_id: int, nama_rombel: string, status: string}  $attributes
     */
    public function create(array $attributes, User $user): Rombel
    {
        [$school, $kelas, $semester, $teacher, $position] = $this->resolveAssignmentData($attributes, $user);
        if ($teacher === null || $position === null) {
            throw ValidationException::withMessages([
                'wali_kelas_user_id' => 'Pilih wali kelas untuk rombel baru.',
            ]);
        }

        return DB::transaction(function () use ($attributes, $school, $kelas, $semester, $teacher, $position): Rombel {
            User::query()->whereKey($teacher->user_id)->lockForUpdate()->firstOrFail();
            $this->assertWaliKelasAvailable($teacher, $position, $school, $semester);
            $userJabatan = $this->createWaliKelasAssignment($teacher, $position, $school, $semester, $attributes['status']);

            return Rombel::query()->create([
                'sekolah_id' => $school->getKey(),
                'kelas_id' => $kelas->getKey(),
                'user_jabatan_id' => $userJabatan->getKey(),
                'semester_id' => $semester->getKey(),
                'nama_rombel' => $attributes['nama_rombel'],
                'kapasitas' => 36,
                'status' => $attributes['status'],
            ]);
        });
    }

    /**
     * @param  array{kelas_id: int, tahun_ajaran_id: int, semester_id: int, wali_kelas_user_id?: int|null, nama_rombel: string, status: string}  $attributes
     */
    public function update(Rombel $rombel, array $attributes, User $user): Rombel
    {
        $this->jenjangAccess->assertSchool($user, $rombel->sekolah_id);
        [$school, $kelas, $semester, $teacher, $position] = $this->resolveAssignmentData($attributes, $user);
        $currentAssignment = $rombel->userJabatan;

        if (
            $teacher === null
            && $currentAssignment !== null
            && (
                (int) $currentAssignment->sekolah_id !== (int) $school->getKey()
                || (int) $currentAssignment->semester_id !== (int) $semester->getKey()
            )
        ) {
            throw ValidationException::withMessages([
                'wali_kelas_user_id' => 'Pilih wali kelas saat memindahkan rombel ke sekolah atau semester lain.',
            ]);
        }

        if (
            $this->hasAcademicHistory($rombel)
            && (
                (int) $school->getKey() !== (int) $rombel->sekolah_id
                || (int) $kelas->getKey() !== (int) $rombel->kelas_id
                || (int) $semester->getKey() !== (int) $rombel->semester_id
                || $attributes['nama_rombel'] !== $rombel->nama_rombel
            )
        ) {
            throw ValidationException::withMessages([
                'nama_rombel' => 'Konteks rombel tidak dapat diubah selama masih memiliki penugasan mata pelajaran.',
            ]);
        }

        return DB::transaction(function () use ($rombel, $attributes, $school, $kelas, $semester, $teacher, $position): Rombel {
            if ($teacher !== null && $position !== null) {
                User::query()->whereKey($teacher->user_id)->lockForUpdate()->firstOrFail();
                $this->assertWaliKelasAvailable($teacher, $position, $school, $semester, $rombel);
            }

            $currentAssignment = $rombel->userJabatan;
            $isSameAssignment = $teacher === null
                || $position === null
                || ($currentAssignment !== null
                && (int) $currentAssignment->user_id === (int) $teacher->user_id
                && (int) $currentAssignment->jabatan_id === (int) $position->getKey()
                && (int) $currentAssignment->sekolah_id === (int) $school->getKey()
                && (int) $currentAssignment->semester_id === (int) $semester->getKey());

            if ($isSameAssignment) {
                $userJabatan = $currentAssignment;
                $userJabatan?->update(['status' => $attributes['status']]);
            } else {
                $this->archiveAssignment($currentAssignment, $rombel->getKey());
                $userJabatan = $this->createWaliKelasAssignment(
                    $teacher,
                    $position,
                    $school,
                    $semester,
                    $attributes['status']
                );
            }

            $rombel->update([
                'sekolah_id' => $school->getKey(),
                'kelas_id' => $kelas->getKey(),
                'user_jabatan_id' => $userJabatan?->getKey(),
                'semester_id' => $semester->getKey(),
                'nama_rombel' => $attributes['nama_rombel'],
                'status' => $attributes['status'],
            ]);

            return $rombel->refresh();
        });
    }

    public function delete(Rombel $rombel, User $user): bool
    {
        $this->jenjangAccess->assertSchool($user, $rombel->sekolah_id);

        if ($this->hasAcademicHistory($rombel)) {
            return false;
        }

        return DB::transaction(function () use ($rombel): bool {
            $this->archiveAssignment($rombel->userJabatan, $rombel->getKey());

            return $rombel->delete() ?? false;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{Sekolah, Kelas, Semester, Guru|null, Jabatan|null}
     */
    private function resolveAssignmentData(array $attributes, User $user): array
    {
        $tahunAjaran = $this->accessibleTahunAjaran((int) $attributes['tahun_ajaran_id'], $user);
        $semester = $this->accessibleSemester((int) $attributes['semester_id'], $user);
        $kelas = $this->accessibleKelas((int) $attributes['kelas_id'], $user);
        $school = $tahunAjaran->sekolah;

        if ($semester->tahun_ajaran_id !== $tahunAjaran->getKey()) {
            throw ValidationException::withMessages([
                'semester_id' => 'Semester harus berasal dari tahun ajaran yang dipilih.',
            ]);
        }

        if ($kelas->jenjang_id !== $school->jenjang_id) {
            throw ValidationException::withMessages([
                'kelas_id' => 'Kelas harus sesuai dengan jenjang sekolah.',
            ]);
        }

        if (! filled($attributes['wali_kelas_user_id'] ?? null)) {
            return [$school, $kelas, $semester, null, null];
        }

        $teacher = Guru::query()
            ->where('user_id', $attributes['wali_kelas_user_id'])
            ->where('sekolah_id', $school->getKey())
            ->whereHas('user', function (Builder $query): void {
                $query->where('status', 'aktif')
                    ->whereHas('roles', fn (Builder $roles) => $roles->where('name', 'Wali Kelas'));
            })
            ->first();

        if ($teacher === null) {
            throw ValidationException::withMessages([
                'wali_kelas_user_id' => 'Pilih wali kelas aktif yang terdaftar pada sekolah tersebut.',
            ]);
        }

        $position = Jabatan::query()
            ->where('jenjang_id', $school->jenjang_id)
            ->where('nama_jabatan', 'Wali Kelas')
            ->first();

        if ($position === null) {
            throw ValidationException::withMessages([
                'wali_kelas_user_id' => 'Master jabatan Wali Kelas belum tersedia untuk jenjang sekolah ini.',
            ]);
        }

        return [$school, $kelas, $semester, $teacher, $position];
    }

    private function assertWaliKelasAvailable(
        Guru $teacher,
        Jabatan $position,
        Sekolah $school,
        Semester $semester,
        ?Rombel $exceptRombel = null
    ): void {
        $query = Rombel::query()
            ->where('sekolah_id', $school->getKey())
            ->where('semester_id', $semester->getKey())
            ->where('status', 'aktif')
            ->whereHas('userJabatan', function (Builder $assignment) use ($teacher, $position): void {
                $assignment->where('user_id', $teacher->user_id)
                    ->where('jabatan_id', $position->getKey())
                    ->where('status', 'aktif');
            });

        if ($exceptRombel !== null) {
            $query->whereKeyNot($exceptRombel->getKey());
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'wali_kelas_user_id' => 'Guru tersebut sudah menjadi wali kelas pada rombel aktif lain di semester ini.',
            ]);
        }
    }

    private function createWaliKelasAssignment(
        Guru $teacher,
        Jabatan $position,
        Sekolah $school,
        Semester $semester,
        string $status
    ): UserJabatan {
        return UserJabatan::query()->create([
            'user_id' => $teacher->user_id,
            'jabatan_id' => $position->getKey(),
            'sekolah_id' => $school->getKey(),
            'semester_id' => $semester->getKey(),
            'tanggal_mulai' => $semester->tanggal_mulai,
            'tanggal_selesai' => $semester->tanggal_selesai,
            'status' => $status,
        ]);
    }

    private function archiveAssignment(?UserJabatan $assignment, int $exceptRombelId): void
    {
        if ($assignment === null) {
            return;
        }

        $isAssignedElsewhere = Rombel::query()
            ->where('user_jabatan_id', $assignment->getKey())
            ->whereKeyNot($exceptRombelId)
            ->exists();

        if (! $isAssignedElsewhere) {
            $assignment->update(['status' => 'nonaktif']);
        }
    }

    private function hasAcademicHistory(Rombel $rombel): bool
    {
        return (Schema::hasTable('mapel_rombel')
                && DB::table('mapel_rombel')->where('rombel_id', $rombel->getKey())->exists())
            || (Schema::hasTable('anggota_rombel')
                && DB::table('anggota_rombel')->where('rombel_id', $rombel->getKey())->exists());
    }

    private function accessibleKelas(int $kelasId, User $user): Kelas
    {
        return $this->jenjangAccess->scopeQuery(Kelas::query(), $user)
            ->where('status', 'aktif')
            ->whereKey($kelasId)
            ->firstOrFail();
    }

    private function accessibleTahunAjaran(int $tahunAjaranId, User $user): TahunAjaran
    {
        return $this->jenjangAccess->scopeQuery(
            TahunAjaran::query()->with('sekolah'),
            $user,
            'sekolah'
        )->whereKey($tahunAjaranId)->firstOrFail();
    }

    private function accessibleSemester(int $semesterId, User $user): Semester
    {
        return $this->jenjangAccess->scopeQuery(
            Semester::query()->with('tahunAjaran'),
            $user,
            'tahunAjaran.sekolah'
        )->whereKey($semesterId)->firstOrFail();
    }
}
