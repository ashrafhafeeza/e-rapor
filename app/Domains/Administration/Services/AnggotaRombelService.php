<?php

namespace App\Domains\Administration\Services;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AnggotaRombelService
{
    public function __construct(private JenjangAccessService $jenjangAccess) {}

    /**
     * @return array{rombel: Rombel, students: Collection<int, Siswa>, currentStudentIds: array<int, int>}
     */
    public function rosterData(Rombel $rombel, User $user): array
    {
        $this->jenjangAccess->assertSchool($user, $rombel->sekolah_id);

        $rombel->load(['sekolah', 'kelas', 'semester.tahunAjaran']);
        $students = Siswa::query()
            ->where('sekolah_id', $rombel->sekolah_id)
            ->where(function (Builder $query) use ($rombel): void {
                $query->where('status', 'aktif')
                    ->orWhereHas('anggotaRombels', fn (Builder $members) => $members
                        ->where('rombel_id', $rombel->getKey())
                        ->where('status', 'aktif'));
            })
            ->with([
                'anggotaRombels' => fn (HasMany $members) => $members
                    ->where('status', 'aktif')
                    ->whereHas('rombel', fn (Builder $classes) => $classes
                        ->where('semester_id', $rombel->semester_id)),
                'anggotaRombels.rombel',
            ])
            ->orderBy('nama')
            ->orderBy('id')
            ->get();

        $currentStudentIds = AnggotaRombel::query()
            ->where('rombel_id', $rombel->getKey())
            ->where('status', 'aktif')
            ->pluck('siswa_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        return compact('rombel', 'students', 'currentStudentIds');
    }

    /**
     * @param  array<int, int|string>  $studentIds
     */
    public function sync(Rombel $rombel, array $studentIds, User $user): void
    {
        $this->jenjangAccess->assertSchool($user, $rombel->sekolah_id);
        $studentIds = array_values(array_unique(array_map('intval', $studentIds)));

        DB::transaction(function () use ($rombel, $studentIds): void {
            $lockedRombel = Rombel::query()->whereKey($rombel->getKey())->lockForUpdate()->firstOrFail();

            if ($lockedRombel->status !== 'aktif') {
                throw ValidationException::withMessages([
                    'siswa_ids' => 'Anggota hanya dapat dikelola pada rombel aktif.',
                ]);
            }

            if (count($studentIds) > $lockedRombel->kapasitas) {
                throw ValidationException::withMessages([
                    'siswa_ids' => 'Jumlah siswa melebihi kapasitas rombel.',
                ]);
            }

            $students = Siswa::query()
                ->whereKey($studentIds)
                ->where('sekolah_id', $lockedRombel->sekolah_id)
                ->lockForUpdate()
                ->get();
            $currentMemberStudentIds = AnggotaRombel::query()
                ->where('rombel_id', $lockedRombel->getKey())
                ->where('status', 'aktif')
                ->pluck('siswa_id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            if (
                $students->count() !== count($studentIds)
                || $students->contains(fn (Siswa $siswa): bool => $siswa->status !== 'aktif'
                    && ! in_array((int) $siswa->getKey(), $currentMemberStudentIds, true))
            ) {
                throw ValidationException::withMessages([
                    'siswa_ids' => 'Pilih siswa dari sekolah yang sama. Siswa nonaktif tidak dapat ditambahkan ke rombel.',
                ]);
            }

            $alreadyAssigned = AnggotaRombel::query()
                ->where('status', 'aktif')
                ->whereIn('siswa_id', $studentIds)
                ->where('rombel_id', '!=', $lockedRombel->getKey())
                ->whereHas('rombel', fn (Builder $classes) => $classes
                    ->where('semester_id', $lockedRombel->semester_id))
                ->exists();

            if ($alreadyAssigned) {
                throw ValidationException::withMessages([
                    'siswa_ids' => 'Siswa yang dipilih sudah terdaftar pada rombel lain di semester ini.',
                ]);
            }

            $existingMembers = AnggotaRombel::query()
                ->where('rombel_id', $lockedRombel->getKey())
                ->lockForUpdate()
                ->get()
                ->keyBy('siswa_id');
            $selectedIds = collect($studentIds)->map(fn (int $id): string => (string) $id);

            foreach ($existingMembers as $member) {
                if ($member->status === 'aktif' && ! $selectedIds->contains((string) $member->siswa_id)) {
                    $member->update(['status' => 'nonaktif']);
                }
            }

            foreach ($studentIds as $studentId) {
                $member = $existingMembers->get($studentId);

                if ($member !== null) {
                    $member->update(['status' => 'aktif']);

                    continue;
                }

                AnggotaRombel::query()->create([
                    'rombel_id' => $lockedRombel->getKey(),
                    'siswa_id' => $studentId,
                    'status' => 'aktif',
                ]);
            }
        });
    }
}
