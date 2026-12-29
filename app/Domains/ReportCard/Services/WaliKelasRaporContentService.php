<?php

namespace App\Domains\ReportCard\Services;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Assignment\Services\WaliKelasRombelScope;
use App\Domains\ReportCard\Models\Rapor;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WaliKelasRaporContentService
{
    public function __construct(private WaliKelasRombelScope $rombelScope) {}

    /**
     * @return array{
     *     rombels: Collection<int, Rombel>,
     *     selectedRombel: ?Rombel,
     *     members: Collection<int, AnggotaRombel>,
     *     rapors: Collection<int, Rapor>
     * }
     */
    public function formData(User $user, ?int $rombelId = null): array
    {
        $rombels = $this->rombelScope->query($user)
            ->with(['kelas', 'semester'])
            ->orderBy('nama_rombel')
            ->orderBy('id')
            ->get();
        $selectedRombel = $rombelId === null
            ? $rombels->first()
            : $rombels->firstWhere('id', $rombelId);

        if ($rombelId !== null) {
            abort_unless($selectedRombel !== null, 404);
        }

        $members = new Collection;
        $rapors = new Collection;

        if ($selectedRombel !== null) {
            $members = AnggotaRombel::query()
                ->with('siswa')
                ->where('rombel_id', $selectedRombel->getKey())
                ->where('status', 'aktif')
                ->whereHas('siswa', fn (Builder $student) => $student->where('status', 'aktif'))
                ->orderBy('id')
                ->get();
            $rapors = Rapor::query()
                ->where('semester_id', $selectedRombel->semester_id)
                ->whereIn('anggota_rombel_id', $members->modelKeys())
                ->get()
                ->keyBy(fn (Rapor $rapor): int => (int) $rapor->anggota_rombel_id);
        }

        return compact('rombels', 'selectedRombel', 'members', 'rapors');
    }

    /**
     * @param  array{predikat_spiritual: string, deskripsi_spiritual: string, predikat_sosial: string, deskripsi_sosial: string}  $attributes
     */
    public function storeAttitude(User $user, int $memberId, array $attributes): int
    {
        return $this->saveReport($user, $memberId, [
            'predikat_spiritual' => $attributes['predikat_spiritual'],
            'deskripsi_spiritual' => $attributes['deskripsi_spiritual'],
            'predikat_sosial' => $attributes['predikat_sosial'],
            'deskripsi_sosial' => $attributes['deskripsi_sosial'],
        ], true);
    }

    /**
     * @param  array{predikat_spiritual: string, deskripsi_spiritual: string, predikat_sosial: string, deskripsi_sosial: string}  $attributes
     */
    public function updateAttitude(User $user, int $memberId, array $attributes): int
    {
        return $this->saveReport($user, $memberId, [
            'predikat_spiritual' => $attributes['predikat_spiritual'],
            'deskripsi_spiritual' => $attributes['deskripsi_spiritual'],
            'predikat_sosial' => $attributes['predikat_sosial'],
            'deskripsi_sosial' => $attributes['deskripsi_sosial'],
        ], false);
    }

    /** @param array{catatan_wali: string, status_kenaikan?: ?string, kelas_tujuan?: ?string} $attributes */
    public function storeWaliNote(User $user, int $memberId, array $attributes): int
    {
        return $this->saveReport($user, $memberId, [
            'catatan_wali' => $attributes['catatan_wali'],
            'status_kenaikan' => $attributes['status_kenaikan'] ?? null,
            'kelas_tujuan' => $attributes['kelas_tujuan'] ?? null,
        ], true);
    }

    /** @param array{catatan_wali: string, status_kenaikan?: ?string, kelas_tujuan?: ?string} $attributes */
    public function updateWaliNote(User $user, int $memberId, array $attributes): int
    {
        return $this->saveReport($user, $memberId, [
            'catatan_wali' => $attributes['catatan_wali'],
            'status_kenaikan' => $attributes['status_kenaikan'] ?? null,
            'kelas_tujuan' => $attributes['kelas_tujuan'] ?? null,
        ], false);
    }

    /**
     * @param  array<string, string>  $content
     */
    private function saveReport(User $user, int $memberId, array $content, bool $creating): int
    {
        return DB::transaction(function () use ($user, $memberId, $content, $creating): int {
            $member = AnggotaRombel::query()
                ->with('rombel.semester')
                ->whereKey($memberId)
                ->where('status', 'aktif')
                ->whereHas('siswa', fn (Builder $student) => $student->where('status', 'aktif'))
                ->lockForUpdate()
                ->firstOrFail();
            $this->rombelScope->query($user)
                ->whereKey($member->rombel_id)
                ->firstOrFail();

            $semesterId = (int) $member->rombel->semester_id;
            $rapor = Rapor::query()
                ->where('anggota_rombel_id', $member->getKey())
                ->where('semester_id', $semesterId)
                ->lockForUpdate()
                ->first();

            if ($creating && $rapor !== null) {
                throw ValidationException::withMessages([
                    'rapor' => 'Data rapor siswa sudah tersedia. Muat ulang halaman sebelum menyimpan.',
                ]);
            }

            if (! $creating && $rapor === null) {
                throw ValidationException::withMessages([
                    'rapor' => 'Data rapor siswa belum tersedia. Muat ulang halaman sebelum menyimpan.',
                ]);
            }

            abort_unless(
                $user->can($creating ? 'student-records.create' : 'student-records.update'),
                403
            );

            $rapor ??= new Rapor([
                'anggota_rombel_id' => $member->getKey(),
                'semester_id' => $semesterId,
            ]);
            $rapor->fill($content);
            $rapor->save();

            return (int) $member->rombel_id;
        }, attempts: 3);
    }
}
