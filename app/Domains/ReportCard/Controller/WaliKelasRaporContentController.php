<?php

namespace App\Domains\ReportCard\Controller;

use App\Domains\ReportCard\PredikatSikap;
use App\Domains\ReportCard\Services\WaliKelasRaporContentService;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReportCard\ManageCatatanWaliRequest;
use App\Http\Requests\ReportCard\ManageSikapWaliRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WaliKelasRaporContentController extends Controller
{
    public function attitudeIndex(Request $request, WaliKelasRaporContentService $service): View
    {
        $user = $this->waliKelasUser($request);

        return view('ReportCard.wali-kelas.sikap', [
            'user' => $user,
            'predicates' => PredikatSikap::cases(),
            ...$service->formData($user, $this->selectedRombelId($request)),
        ]);
    }

    public function storeAttitude(
        ManageSikapWaliRequest $request,
        int $anggotaRombel,
        WaliKelasRaporContentService $service
    ): RedirectResponse {
        $rombelId = $service->storeAttitude(
            $this->waliKelasUser($request),
            $anggotaRombel,
            $request->validated()
        );

        return $this->redirectTo('wali-kelas.sikap.index', $rombelId)
            ->with('status', 'Data sikap siswa berhasil disimpan.');
    }

    public function updateAttitude(
        ManageSikapWaliRequest $request,
        int $anggotaRombel,
        WaliKelasRaporContentService $service
    ): RedirectResponse {
        $rombelId = $service->updateAttitude(
            $this->waliKelasUser($request),
            $anggotaRombel,
            $request->validated()
        );

        return $this->redirectTo('wali-kelas.sikap.index', $rombelId)
            ->with('status', 'Data sikap siswa berhasil diperbarui.');
    }

    public function waliNoteIndex(Request $request, WaliKelasRaporContentService $service): View
    {
        $user = $this->waliKelasUser($request);

        return view('ReportCard.wali-kelas.catatan-wali', [
            'user' => $user,
            ...$service->formData($user, $this->selectedRombelId($request)),
        ]);
    }

    public function storeWaliNote(
        ManageCatatanWaliRequest $request,
        int $anggotaRombel,
        WaliKelasRaporContentService $service
    ): RedirectResponse {
        $rombelId = $service->storeWaliNote(
            $this->waliKelasUser($request),
            $anggotaRombel,
            $request->validated()
        );

        return $this->redirectTo('wali-kelas.catatan-wali.index', $rombelId)
            ->with('status', 'Catatan Wali Kelas berhasil disimpan.');
    }

    public function updateWaliNote(
        ManageCatatanWaliRequest $request,
        int $anggotaRombel,
        WaliKelasRaporContentService $service
    ): RedirectResponse {
        $rombelId = $service->updateWaliNote(
            $this->waliKelasUser($request),
            $anggotaRombel,
            $request->validated()
        );

        return $this->redirectTo('wali-kelas.catatan-wali.index', $rombelId)
            ->with('status', 'Catatan Wali Kelas berhasil diperbarui.');
    }

    private function selectedRombelId(Request $request): ?int
    {
        return $request->filled('rombel_id')
            ? $request->integer('rombel_id')
            : null;
    }

    private function redirectTo(string $route, int $rombelId): RedirectResponse
    {
        return to_route($route, ['rombel_id' => $rombelId]);
    }

    private function waliKelasUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasRole('Wali Kelas'), 403);

        return $user;
    }
}
