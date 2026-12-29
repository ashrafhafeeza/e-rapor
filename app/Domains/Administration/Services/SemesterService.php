<?php

namespace App\Domains\Administration\Services;

use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SemesterService
{
    public function __construct(private JenjangAccessService $jenjangAccess) {}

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
     * @param  array{tahun_ajaran_id?: int|null}  $filters
     */
    public function paginate(array $filters, User $user): LengthAwarePaginator
    {
        $query = $this->jenjangAccess->scopeQuery(
            Semester::query()->with('tahunAjaran.sekolah')->withCount(['rombels', 'userJabatans']),
            $user,
            'tahunAjaran.sekolah'
        )->orderByDesc('tanggal_mulai')->orderByDesc('id');

        if (filled($filters['tahun_ajaran_id'] ?? null)) {
            $tahunAjaranId = (int) $filters['tahun_ajaran_id'];
            $this->assertTahunAjaran($tahunAjaranId, $user);
            $query->where('tahun_ajaran_id', $tahunAjaranId);
        }

        return $query->paginate(15)->withQueryString();
    }

    /**
     * @param  array{tahun_ajaran_id: int, nama_semester: string, tanggal_mulai: string, tanggal_selesai: string}  $attributes
     */
    public function create(array $attributes, User $user): Semester
    {
        $tahunAjaran = $this->assertTahunAjaran((int) $attributes['tahun_ajaran_id'], $user);
        $this->assertDateRange($attributes['tanggal_mulai'], $attributes['tanggal_selesai'], $tahunAjaran);
        $attributes['status'] = 'nonaktif';

        return Semester::query()->create($attributes);
    }

    /**
     * @param  array{nama_semester: string, tanggal_mulai: string, tanggal_selesai: string}  $attributes
     */
    public function update(Semester $semester, array $attributes, User $user): Semester
    {
        $this->assertTahunAjaran($semester->tahun_ajaran_id, $user);
        $tahunAjaran = $semester->tahunAjaran;
        $this->assertDateRange($attributes['tanggal_mulai'], $attributes['tanggal_selesai'], $tahunAjaran);
        $semester->update($attributes);

        return $semester->refresh();
    }

    public function activate(Semester $semester, User $user): void
    {
        $tahunAjaran = $this->assertTahunAjaran($semester->tahun_ajaran_id, $user);

        DB::transaction(function () use ($semester, $tahunAjaran): void {
            $lockedYear = TahunAjaran::query()
                ->whereKey($tahunAjaran->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedYear->status !== 'aktif') {
                throw ValidationException::withMessages([
                    'semester' => 'Aktifkan tahun ajaran terlebih dahulu sebelum mengaktifkan semester.',
                ]);
            }

            Semester::query()
                ->where('tahun_ajaran_id', $lockedYear->getKey())
                ->whereKeyNot($semester->getKey())
                ->update(['status' => 'nonaktif']);

            $semester->update(['status' => 'aktif']);
        });
    }

    public function delete(Semester $semester, User $user): bool
    {
        $this->assertTahunAjaran($semester->tahun_ajaran_id, $user);

        if (
            $semester->status === 'aktif'
            || $semester->rombels()->exists()
            || $semester->userJabatans()->exists()
        ) {
            return false;
        }

        return $semester->delete() ?? false;
    }

    private function assertTahunAjaran(int $tahunAjaranId, User $user): TahunAjaran
    {
        return $this->jenjangAccess->scopeQuery(
            TahunAjaran::query(),
            $user,
            'sekolah'
        )->whereKey($tahunAjaranId)->firstOrFail();
    }

    private function assertDateRange(string $start, string $end, TahunAjaran $tahunAjaran): void
    {
        if (
            $start < $tahunAjaran->tanggal_mulai->toDateString()
            || $end > $tahunAjaran->tanggal_selesai->toDateString()
        ) {
            throw ValidationException::withMessages([
                'tanggal_mulai' => 'Rentang tanggal semester harus berada di dalam tahun ajaran.',
            ]);
        }
    }
}
