<?php

namespace App\Domains\ReportCard\Controller;

use App\Domains\ReportCard\Services\KepsekRaporApprovalService;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

class ReportCardFinalApprovalVerificationController extends Controller
{
    public function __invoke(string $token, KepsekRaporApprovalService $service): View
    {
        return view('ReportCard.verifikasi-akhir', [
            'approval' => $service->verifyToken($token),
        ]);
    }
}
