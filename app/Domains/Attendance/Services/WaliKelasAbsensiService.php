<?php

namespace App\Domains\Attendance\Services;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Assignment\Services\WaliKelasRombelScope;
use App\Domains\Attendance\Models\Absensi;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WaliKelasAbsensiService
{
    public function __construct(private WaliKelasRombelScope $rombelScope) {}

    /**
     * @return array{
     *     rombels: Collection<int, Rombel>,
     *     selectedRombel: ?Rombel,
     *     members: Collection<int, AnggotaRombel>,
     *     absensiByMember: array<int, Absensi|null>
     * }
     */
    public function formData(User $user, ?int $rombelId): array
    {
        $rombels = $this->rombelScope->query($user)
            ->with(['kelas', 'semester.tahunAjaran'])
            ->withCount([
                'anggotaRombels as siswa_aktif_count' => fn (Builder $members) => $members
                    ->where('status', 'aktif'),
            ])
            ->orderBy('kelas_id')
            ->orderBy('nama_rombel')
            ->get();
        $selectedRombel = $rombelId !== null
            ? $this->rombelScope->query($user)
                ->with(['kelas', 'semester.tahunAjaran'])
                ->withCount([
                    'anggotaRombels as siswa_aktif_count' => fn (Builder $members) => $members
                        ->where('status', 'aktif'),
                ])
                ->whereKey($rombelId)
                ->firstOrFail()
            : $rombels->first();
        $members = $selectedRombel
            ? AnggotaRombel::query()
                ->with([
                    'siswa',
                    'absensis' => fn (HasMany $absensis) => $absensis
                        ->where('semester_id', $selectedRombel->semester_id),
                ])
                ->where('rombel_id', $selectedRombel->getKey())
                ->where('status', 'aktif')
                ->orderBy('id')
                ->get()
            : new Collection;
        $absensiByMember = [];

        foreach ($members as $member) {
            $absensiByMember[$member->getKey()] = $member->absensis->first();
        }

        return compact('rombels', 'selectedRombel', 'members', 'absensiByMember');
    }

    /**
     * @param  array<int|string, array{sakit: int|string, izin: int|string, alpa: int|string, total_hadir: int|string}>  $attendance
     */
    public function save(User $user, int $rombelId, array $attendance): void
    {
        DB::transaction(function () use ($user, $rombelId, $attendance): void {
            $rombel = $this->rombelScope->query($user)
                ->whereKey($rombelId)
                ->lockForUpdate()
                ->firstOrFail();
            $memberIds = [];

            foreach (array_keys($attendance) as $memberId) {
                if (! ctype_digit((string) $memberId) || (int) $memberId < 1) {
                    throw ValidationException::withMessages([
                        'absensi' => 'Data anggota rombel tidak valid.',
                    ]);
                }

                $memberIds[] = (int) $memberId;
            }

            if ($memberIds === []) {
                throw ValidationException::withMessages([
                    'absensi' => 'Pilih setidaknya satu siswa untuk menyimpan rekap absensi.',
                ]);
            }

            $members = AnggotaRombel::query()
                ->where('rombel_id', $rombel->getKey())
                ->where('status', 'aktif')
                ->whereKey($memberIds)
                ->lockForUpdate()
                ->get();

            if ($members->count() !== count($memberIds)) {
                throw ValidationException::withMessages([
                    'absensi' => 'Absensi hanya dapat diubah untuk siswa aktif pada rombel yang ditugaskan.',
                ]);
            }

            $records = [];

            foreach ($attendance as $memberId => $counts) {
                $records[] = [
                    'anggota_rombel_id' => (int) $memberId,
                    'semester_id' => $rombel->semester_id,
                    'sakit' => (int) $counts['sakit'],
                    'izin' => (int) $counts['izin'],
                    'alpa' => (int) $counts['alpa'],
                    'total_hadir' => (int) $counts['total_hadir'],
                ];
            }

            Absensi::query()->upsert(
                $records,
                ['anggota_rombel_id', 'semester_id'],
                ['sakit', 'izin', 'alpa', 'total_hadir']
            );
        });
    }
}
