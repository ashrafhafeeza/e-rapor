<?php

namespace App\Domains\ReportCard\Controller;

use App\Domains\ReportCard\Services\WakakurInitialValidationService;
use App\Domains\ReportCard\Services\WaliKelasReportCardSignatureService;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

class ReportCardSignatureVerificationController extends Controller
{
    public function __invoke(
        string $token,
        WakakurInitialValidationService $service,
        WaliKelasReportCardSignatureService $waliSignatureService
    ): View {
        $signature = $service->verifyToken($token);

        return view('ReportCard.verifikasi-awal', [
            'signature' => $signature,
            'waliSignature' => $signature === null
                ? $waliSignatureService->verifyToken($token)
                : null,
        ]);
    }
}
