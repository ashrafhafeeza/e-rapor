<?php

namespace App\Domains\ReportCard\Observers;

use App\Domains\ReportCard\Models\Rapor;
use App\Domains\ReportCard\Services\WakakurInitialValidationService;

class ReportCardWaliContentObserver
{
    public function __construct(private WakakurInitialValidationService $validationService) {}

    public function updated(Rapor $rapor): void
    {
        if (! $rapor->wasChanged([
            'predikat_spiritual',
            'deskripsi_spiritual',
            'predikat_sosial',
            'deskripsi_sosial',
            'catatan_wali',
            'status_kenaikan',
            'kelas_tujuan',
        ])) {
            return;
        }

        $this->validationService->revokeForWaliContentChange(
            (int) $rapor->anggota_rombel_id,
            (int) $rapor->semester_id
        );
    }
}
