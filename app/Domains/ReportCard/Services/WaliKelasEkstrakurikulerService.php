<?php

namespace App\Domains\ReportCard\Services;

use App\Domains\Administration\Models\Siswa;
use App\Domains\ReportCard\Models\Ekstrakurikuler;
use App\Domains\ReportCard\Models\NilaiEkstrakurikuler;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WaliKelasEkstrakurikulerService
{
    public function __construct(private WaliKelasStudentRosterService $studentRoster) {}

    /**
     * @return array{
     *     students: Collection<int, Siswa>,
     *     activities: Collection<int, Ekstrakurikuler>,
     *     grades: LengthAwarePaginator
     * }
     */
    public function formData(User $user): array
    {
        $students = $this->studentRoster->students($user);
        $activities = Ekstrakurikuler::query()
            ->orderBy('nama_ekstrakurikuler')
            ->orderBy('id')
            ->get();
        $grades = NilaiEkstrakurikuler::query()
            ->with([
                'siswa:id,nis,nama',
                'ekstrakurikuler:id,nama_ekstrakurikuler',
            ])
            ->whereIn('siswa_id', $students->modelKeys())
            ->orderBy('siswa_id')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return compact('students', 'activities', 'grades');
    }

    /**
     * @param  array{nama_ekstrakurikuler: string, pembina?: string|null, deskripsi?: string|null}  $attributes
     */
    public function storeActivity(array $attributes): Ekstrakurikuler
    {
        return Ekstrakurikuler::query()->create($attributes);
    }

    /**
     * @param  array{nama_ekstrakurikuler: string, pembina?: string|null, deskripsi?: string|null}  $attributes
     */
    public function updateActivity(Ekstrakurikuler $activity, array $attributes): Ekstrakurikuler
    {
        $activity->update($attributes);

        return $activity->refresh();
    }

    public function destroyActivity(Ekstrakurikuler $activity): void
    {
        DB::transaction(function () use ($activity): void {
            $lockedActivity = Ekstrakurikuler::query()
                ->whereKey($activity->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedActivity->nilaiEkstrakurikulers()->exists()) {
                throw ValidationException::withMessages([
                    'ekstrakurikuler' => 'Ekstrakurikuler tidak dapat dihapus karena sudah digunakan pada nilai siswa.',
                ]);
            }

            $lockedActivity->delete();
        });
    }

    /**
     * @param  array{siswa_id: int|string, ekstrakurikuler_id: int|string, predikat: string, keterangan?: string|null}  $attributes
     */
    public function storeGrade(User $user, array $attributes): NilaiEkstrakurikuler
    {
        $this->studentRoster->assertAccessible($user, (int) $attributes['siswa_id']);

        return NilaiEkstrakurikuler::query()->create($attributes);
    }

    /**
     * @param  array{siswa_id: int|string, ekstrakurikuler_id: int|string, predikat: string, keterangan?: string|null}  $attributes
     */
    public function updateGrade(User $user, int $gradeId, array $attributes): NilaiEkstrakurikuler
    {
        $grade = $this->gradeQuery($user)->whereKey($gradeId)->firstOrFail();
        $this->studentRoster->assertAccessible($user, (int) $attributes['siswa_id']);
        $grade->update($attributes);

        return $grade->refresh();
    }

    public function destroyGrade(User $user, int $gradeId): void
    {
        $this->gradeQuery($user)->whereKey($gradeId)->firstOrFail()->delete();
    }

    private function gradeQuery(User $user): Builder
    {
        return NilaiEkstrakurikuler::query()
            ->whereIn('siswa_id', $this->studentRoster->query($user)->select('siswa.id'));
    }
}
