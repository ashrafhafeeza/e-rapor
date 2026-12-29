<?php

namespace App\Domains\Administration\Services;

use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class TahunAjaranService
{
    public function __construct(private JenjangAccessService $jenjangAccess) {}

    /**
     * @param  array{sekolah_id?: int|null}  $filters
     */
    public function paginate(array $filters, User $user): LengthAwarePaginator
    {
        $query = $this->jenjangAccess->scopeQuery(
            TahunAjaran::query()->with('sekolah')->withCount('semesters'),
            $user,
            'sekolah'
        )->orderByDesc('tanggal_mulai')->orderByDesc('id');

        if (filled($filters['sekolah_id'] ?? null)) {
            $schoolId = (int) $filters['sekolah_id'];
            $this->jenjangAccess->assertSchool($user, $schoolId);
            $query->where('sekolah_id', $schoolId);
        }

        return $query->paginate(15)->withQueryString();
    }

    /**
     * @param  array{sekolah_id: int, nama_tahun_ajaran: string, tanggal_mulai: string, tanggal_selesai: string}  $attributes
     */
    public function create(array $attributes, User $user): TahunAjaran
    {
        $this->jenjangAccess->assertSchool($user, (int) $attributes['sekolah_id']);
        $attributes['status'] = 'nonaktif';

        return TahunAjaran::query()->create($attributes);
    }

    /**
     * @param  array{nama_tahun_ajaran: string, tanggal_mulai: string, tanggal_selesai: string}  $attributes
     */
    public function update(TahunAjaran $tahunAjaran, array $attributes, User $user): bool
    {
        $this->jenjangAccess->assertSchool($user, $tahunAjaran->sekolah_id);

        $hasOutOfRangeSemesters = $tahunAjaran->semesters()
            ->where(function (Builder $query) use ($attributes): void {
                $query->whereDate('tanggal_mulai', '<', $attributes['tanggal_mulai'])
                    ->orWhereDate('tanggal_selesai', '>', $attributes['tanggal_selesai']);
            })
            ->exists();

        if ($hasOutOfRangeSemesters) {
            return false;
        }

        $tahunAjaran->update($attributes);

        return true;
    }

    public function activate(TahunAjaran $tahunAjaran, User $user): void
    {
        $this->jenjangAccess->assertSchool($user, $tahunAjaran->sekolah_id);

        DB::transaction(function () use ($tahunAjaran): void {
            Sekolah::query()->whereKey($tahunAjaran->sekolah_id)->lockForUpdate()->firstOrFail();

            $otherYearIds = TahunAjaran::query()
                ->where('sekolah_id', $tahunAjaran->sekolah_id)
                ->whereKeyNot($tahunAjaran->getKey())
                ->pluck('id');

            TahunAjaran::query()
                ->whereIn('id', $otherYearIds)
                ->update(['status' => 'nonaktif']);

            Semester::query()
                ->whereIn('tahun_ajaran_id', $otherYearIds)
                ->update(['status' => 'nonaktif']);

            $tahunAjaran->update(['status' => 'aktif']);
        });
    }

    public function delete(TahunAjaran $tahunAjaran, User $user): bool
    {
        $this->jenjangAccess->assertSchool($user, $tahunAjaran->sekolah_id);

        if ($tahunAjaran->status === 'aktif' || $tahunAjaran->semesters()->exists()) {
            return false;
        }

        return $tahunAjaran->delete() ?? false;
    }
}
