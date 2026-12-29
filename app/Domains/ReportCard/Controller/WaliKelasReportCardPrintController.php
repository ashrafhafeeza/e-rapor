<?php

namespace App\Domains\ReportCard\Controller;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Assignment\Services\WaliKelasRombelScope;
use App\Domains\ReportCard\Models\Rapor;
use App\Domains\ReportCard\Services\WaliKelasReportCardPrintService;
use App\Domains\ReportCard\Services\WaliKelasReportCardSignatureService;
use App\Http\Controllers\Controller;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WaliKelasReportCardPrintController extends Controller
{
    public function index(Request $request, WaliKelasReportCardPrintService $service): View
    {
        return $this->readinessIndex($request, $service, false);
    }

    public function eReportIndex(Request $request, WaliKelasReportCardPrintService $service): View
    {
        return $this->readinessIndex($request, $service, true);
    }

    public function downloadPdf(
        Request $request,
        AnggotaRombel $anggotaRombel,
        WaliKelasReportCardPrintService $service
    ): Response {
        $user = $this->waliKelas($request);
        $data = $service->printData($user, $anggotaRombel, isEReport: true);
        $viewData = [
            'user' => $user,
            ...$data,
            'autoPrint' => false,
            'isPdf' => true,
            ...$this->documentViewData($data, true),
        ];
        $filename = 'e-rapor-'.Str::slug($data['snapshot']['student']['nama']).'-'.$anggotaRombel->getKey().'.pdf';

        return Pdf::loadView('ReportCard.wali-kelas.cetak.show', $viewData)
            ->setPaper('a4', 'portrait')
            ->download($filename);
    }

    private function readinessIndex(
        Request $request,
        WaliKelasReportCardPrintService $service,
        bool $eReport
    ): View {
        $user = $this->waliKelas($request);
        $rombelId = $request->filled('rombel_id') ? $request->integer('rombel_id') : null;

        return view('ReportCard.wali-kelas.cetak.index', [
            'user' => $user,
            'eReport' => $eReport,
            ...$service->indexData($user, $rombelId, $eReport),
        ]);
    }

    public function show(
        Request $request,
        AnggotaRombel $anggotaRombel,
        WaliKelasReportCardPrintService $service,
        WaliKelasRombelScope $rombelScope
    ): View|RedirectResponse {
        $user = $this->waliKelas($request);
        $rombelScope->query($user)
            ->whereKey($anggotaRombel->rombel_id)
            ->firstOrFail();
        $anggotaRombel->loadMissing('rombel');

        $rapor = Rapor::query()
            ->where('anggota_rombel_id', $anggotaRombel->getKey())
            ->where('semester_id', $anggotaRombel->rombel->semester_id)
            ->first();

        if (
            $rapor === null
            || $rapor->status !== 'verified_by_wakakur'
            || $rapor->content_hash === null
        ) {
            return to_route('wali-kelas.rapor-cetak.index', [
                'rombel_id' => $anggotaRombel->rombel_id,
            ])->withErrors([
                'rapor' => 'Rapor belum dapat dicetak. Jalankan Validasi Awal Wakakur kembali setelah data rapor diperbarui.',
            ]);
        }

        $data = $service->printData($user, $anggotaRombel);

        return view('ReportCard.wali-kelas.cetak.show', [
            'user' => $user,
            ...$data,
            'autoPrint' => $request->boolean('auto_print'),
            'isPdf' => false,
            ...$this->documentViewData($data, false),
        ]);
    }

    public function signForQr(
        Request $request,
        AnggotaRombel $anggotaRombel,
        WaliKelasReportCardSignatureService $signatureService
    ): RedirectResponse {
        $user = $this->waliKelas($request);
        $signatureService->sign($anggotaRombel, $user);

        return to_route('wali-kelas.rapor-e.index', ['rombel_id' => $anggotaRombel->rombel_id])
            ->with('status', 'QR tanda tangan Wali Kelas berhasil diterbitkan.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{waliVerificationUrl: ?string, waliQrDataUri: ?string, finalVerificationUrl: ?string, finalQrDataUri: ?string, logoUrl: ?string}
     */
    private function documentViewData(array $data, bool $forPdf): array
    {
        $waliVerificationUrl = null;
        $waliQrDataUri = null;
        $finalVerificationUrl = null;
        $finalQrDataUri = null;

        if ($data['waliSignature'] !== null && $data['approval'] !== null) {
            $waliVerificationUrl = URL::signedRoute(
                'report-card-signatures.verify',
                ['token' => $data['waliSignature']->token]
            );
            $waliQr = Builder::create()
                ->writer(new SvgWriter)
                ->data($waliVerificationUrl)
                ->size(192)
                ->margin(6)
                ->build();
            $waliQrDataUri = 'data:image/svg+xml;base64,'.base64_encode($waliQr->getString());

            $finalVerificationUrl = URL::signedRoute(
                'report-card-final-approvals.verify',
                ['token' => $data['approval']->token]
            );
            $finalQr = Builder::create()
                ->writer(new SvgWriter)
                ->data($finalVerificationUrl)
                ->size(192)
                ->margin(6)
                ->build();
            $finalQrDataUri = 'data:image/svg+xml;base64,'.base64_encode($finalQr->getString());
        }
        $logoPath = $data['snapshot']['settings']['logo_rapor'] ?? null;

        return [
            'waliVerificationUrl' => $waliVerificationUrl,
            'waliQrDataUri' => $waliQrDataUri,
            'finalVerificationUrl' => $finalVerificationUrl,
            'finalQrDataUri' => $finalQrDataUri,
            'logoUrl' => filled($logoPath)
                ? ($forPdf
                    ? Storage::disk('public')->path($logoPath)
                    : Storage::disk('public')->url($logoPath))
                : null,
        ];
    }

    private function waliKelas(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasRole('Wali Kelas'), 403);

        return $user;
    }
}
