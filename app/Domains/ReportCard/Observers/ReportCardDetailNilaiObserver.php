<?php

namespace App\Domains\ReportCard\Observers;

use App\Domains\Assessment\Models\DetailNilai;
use App\Domains\ReportCard\Services\WakakurInitialValidationService;

class ReportCardDetailNilaiObserver
{
    public function __construct(private WakakurInitialValidationService $validationService) {}

    public function created(DetailNilai $detailNilai): void
    {
        $this->revoke($detailNilai);
    }

    public function updated(DetailNilai $detailNilai): void
    {
        if ($detailNilai->wasChanged(['nilai', 'komponen_penilaian_id'])) {
            $this->revoke($detailNilai);
        }
    }

    public function deleted(DetailNilai $detailNilai): void
    {
        $this->revoke($detailNilai);
    }

    private function revoke(DetailNilai $detailNilai): void
    {
        $nilai = $detailNilai->nilai()
            ->with('mengajar.mapelRombel')
            ->first();

        if ($nilai === null) {
            return;
        }

        $semesterId = $nilai->mengajar?->mapelRombel?->semester_id;

        if ($semesterId !== null) {
            $this->validationService->revokeForGradeChange(
                (int) $nilai->anggota_rombel_id,
                (int) $semesterId
            );
        }
    }
}
