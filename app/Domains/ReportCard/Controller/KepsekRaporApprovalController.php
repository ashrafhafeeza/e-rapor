<?php

namespace App\Domains\ReportCard\Controller;

use App\Domains\ReportCard\Models\Rapor;
use App\Domains\ReportCard\Services\KepsekRaporApprovalService;
use App\Http\Controllers\Controller;
use App\Models\User;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use App\Domains\ReportCard\Models\RaporPersetujuanKepsek;

class KepsekRaporApprovalController extends Controller
{
    public function index(Request $request, KepsekRaporApprovalService $service): View
    {
        $user = $this->kepalaSekolah($request);

        return view('ReportCard.kepsek.persetujuan.index', [
            'user' => $user,
            'rapors' => $service->candidates($user),
        ]);
    }

    public function store(
        Request $request,
        Rapor $rapor,
        KepsekRaporApprovalService $service
    ): RedirectResponse {
        $approval = $service->approve($rapor, $this->kepalaSekolah($request));

        return to_route('kepsek.report-cards.approvals.index')
            ->with('status', 'Rapor berhasil disetujui Kepala Sekolah.')
            ->with('approvalId', $approval->getKey())
            ->with('verifyUrl', $service->verificationUrl($approval))
            ->with('qrUrl', route('kepsek.report-cards.approvals.qr', $approval));
    }

    public function qr(
        Request $request,
        RaporPersetujuanKepsek $approval,
        KepsekRaporApprovalService $service
    ): Response {
        $service->assertQrApprovalAccessibleToKepsek(
            $approval,
            $this->kepalaSekolah($request)
        );

        $result = Builder::create()
            ->writer(new SvgWriter)
            ->data($service->verificationUrl($approval))
            ->size(256)
            ->margin(8)
            ->build();

        return response($result->getString(), 200, [
            'Content-Type' => $result->getMimeType(),
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function kepalaSekolah(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasRole('Kepsek'), 403);

        return $user;
    }
}
