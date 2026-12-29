<?php

namespace App\Domains\ReportCard\Services;

use App\Domains\Administration\Models\Siswa;
use App\Domains\ReportCard\Models\Prestasi;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class WaliKelasPrestasiService
{
    public function __construct(private WaliKelasStudentRosterService $studentRoster) {}

    /**
     * @return array{
     *     students: Collection<int, Siswa>,
     *     achievements: LengthAwarePaginator
     * }
     */
    public function formData(User $user): array
    {
        $students = $this->studentRoster->students($user);
        $achievements = Prestasi::query()
            ->with('siswa:id,nis,nama')
            ->whereIn('siswa_id', $students->modelKeys())
            ->orderByDesc('tahun')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return compact('students', 'achievements');
    }

    /**
     * @param  array{siswa_id: int|string, nama_prestasi: string, tingkat: string, penyelenggara?: string|null, tahun: int|string, keterangan?: string|null}  $attributes
     */
    public function store(User $user, array $attributes): Prestasi
    {
        $this->studentRoster->assertAccessible($user, (int) $attributes['siswa_id']);

        return Prestasi::query()->create($attributes);
    }

    /**
     * @param  array{siswa_id: int|string, nama_prestasi: string, tingkat: string, penyelenggara?: string|null, tahun: int|string, keterangan?: string|null}  $attributes
     */
    public function update(User $user, int $achievementId, array $attributes): Prestasi
    {
        $achievement = $this->achievementQuery($user)
            ->whereKey($achievementId)
            ->firstOrFail();
        $this->studentRoster->assertAccessible($user, (int) $attributes['siswa_id']);
        $achievement->update($attributes);

        return $achievement->refresh();
    }

    public function destroy(User $user, int $achievementId): void
    {
        $this->achievementQuery($user)
            ->whereKey($achievementId)
            ->firstOrFail()
            ->delete();
    }

    private function achievementQuery(User $user): Builder
    {
        return Prestasi::query()
            ->whereIn('siswa_id', $this->studentRoster->query($user)->select('siswa.id'));
    }
}
