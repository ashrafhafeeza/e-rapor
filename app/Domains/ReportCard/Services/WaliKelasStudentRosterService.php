<?php

namespace App\Domains\ReportCard\Services;

use App\Domains\Administration\Models\Siswa;
use App\Domains\Assignment\Services\WaliKelasRombelScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class WaliKelasStudentRosterService
{
    public function __construct(private WaliKelasRombelScope $rombelScope) {}

    /**
     * @return Builder<Siswa>
     */
    public function query(User $user): Builder
    {
        $rombelIds = $this->rombelScope->query($user)->select('rombel.id');

        return Siswa::query()
            ->whereHas('anggotaRombels', fn (Builder $members) => $members
                ->where('status', 'aktif')
                ->whereIn('rombel_id', $rombelIds));
    }

    /**
     * @return Collection<int, Siswa>
     */
    public function students(User $user): Collection
    {
        return $this->query($user)
            ->orderBy('nama')
            ->orderBy('id')
            ->get();
    }

    public function assertAccessible(User $user, int $studentId): void
    {
        abort_unless($this->query($user)->whereKey($studentId)->exists(), 404);
    }
}
