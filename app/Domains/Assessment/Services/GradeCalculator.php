<?php

namespace App\Domains\Assessment\Services;

use App\Domains\Assessment\Models\DetailNilai;
use App\Domains\Assessment\Models\KomponenPenilaian;
use Illuminate\Support\Collection;

class GradeCalculator
{
    /**
     * @param  Collection<int, KomponenPenilaian>  $components
     * @param  Collection<int, DetailNilai>  $details
     * @return array{scores: array<int, string|null>, final: float|null, predicate: string|null, status: string, complete: bool}
     */
    public function calculate(
        Collection $components,
        Collection $details,
        ?string $nilaiKkm,
        string $statusKkm
    ): array {
        $detailsByComponent = $details->keyBy('komponen_penilaian_id');
        $scores = [];
        $weightedTotal = 0.0;

        foreach ($components as $component) {
            $detail = $detailsByComponent->get($component->getKey());
            $scores[$component->getKey()] = $detail?->nilai;

            if ($detail !== null) {
                $weightedTotal += (float) $detail->nilai * (float) $component->bobot / 100;
            }
        }

        $complete = $components->isNotEmpty() && $components->every(
            fn (KomponenPenilaian $component): bool => $detailsByComponent->has($component->getKey())
        );
        $final = $complete ? round($weightedTotal, 2) : null;
        $predicate = match (true) {
            $final === null => null,
            $final >= 90 => 'A',
            $final >= 80 => 'B',
            $final >= 70 => 'C',
            default => 'D',
        };
        $status = match (true) {
            $final === null => 'Belum Lengkap',
            $statusKkm !== 'aktif' || $nilaiKkm === null => 'KKM belum aktif',
            $final >= (float) $nilaiKkm => 'Tuntas',
            default => 'Belum Tuntas',
        };

        return compact('scores', 'final', 'predicate', 'status', 'complete');
    }

    /**
     * @param  Collection<int, KomponenPenilaian>  $components
     */
    public function weightsInHundredths(Collection $components): int
    {
        return $components->sum(fn (KomponenPenilaian $component): int => (int) round((float) $component->bobot * 100));
    }
}
