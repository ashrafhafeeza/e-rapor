<?php

namespace App\Domains\Assignment\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class WaliKelasDashboardService
{
    public function __construct(private WaliKelasRombelScope $rombelScope) {}

    /**
     * @return array{totalRombels: int, totalStudents: int}
     */
    public function overview(User $user): array
    {
        $rombels = $this->rombelScope->query($user)
            ->withCount([
                'anggotaRombels as siswa_aktif_count' => fn (Builder $members) => $members
                    ->where('status', 'aktif'),
            ])
            ->get(['id']);

        return [
            'totalRombels' => $rombels->count(),
            'totalStudents' => $rombels->sum('siswa_aktif_count'),
        ];
    }
}
