<?php

namespace App\Domains\ReportCard\Observers;

use App\Domains\Assessment\Models\Nilai;
use App\Domains\Assignment\Models\Mengajar;
use App\Domains\ReportCard\Services\WakakurInitialValidationService;

class ReportCardNilaiObserver
{
    public function __construct(private WakakurInitialValidationService $validationService) {}

    public function updated(Nilai $nilai): void
    {
        if (! $nilai->wasChanged(['anggota_rombel_id', 'mengajar_id'])) {
            return;
        }

        $this->revoke($nilai, (int) $nilai->getOriginal('anggota_rombel_id'), (int) $nilai->getOriginal('mengajar_id'));
        $this->revoke($nilai, (int) $nilai->anggota_rombel_id, (int) $nilai->mengajar_id);
    }

    public function deleted(Nilai $nilai): void
    {
        $this->revoke($nilai, (int) $nilai->anggota_rombel_id, (int) $nilai->mengajar_id);
    }

    private function revoke(Nilai $nilai, int $memberId, int $mengajarId): void
    {
        $semesterId = Mengajar::query()
            ->with('mapelRombel')
            ->whereKey($mengajarId)
            ->first()
            ?->mapelRombel
            ?->semester_id;

        if ($semesterId !== null) {
            $this->validationService->revokeForGradeChange($memberId, (int) $semesterId);
        }
    }
}
