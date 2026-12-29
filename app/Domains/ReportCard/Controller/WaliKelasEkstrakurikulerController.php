<?php

namespace App\Domains\ReportCard\Controller;

use App\Domains\ReportCard\Models\Ekstrakurikuler;
use App\Domains\ReportCard\Services\WaliKelasEkstrakurikulerService;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReportCard\ManageEkstrakurikulerRequest;
use App\Http\Requests\ReportCard\ManageNilaiEkstrakurikulerRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WaliKelasEkstrakurikulerController extends Controller
{
    public function index(Request $request, WaliKelasEkstrakurikulerService $service): View
    {
        $user = $this->waliKelasUser($request);

        return view('ReportCard.wali-kelas.ekstrakurikuler', [
            'user' => $user,
            ...$service->formData($user),
        ]);
    }

    public function storeActivity(
        ManageEkstrakurikulerRequest $request,
        WaliKelasEkstrakurikulerService $service
    ): RedirectResponse {
        $service->storeActivity($request->validated());

        return to_route('wali-kelas.nilai-ekstrakurikuler.index')
            ->with('status', 'Data ekstrakurikuler berhasil ditambahkan.');
    }

    public function updateActivity(
        ManageEkstrakurikulerRequest $request,
        Ekstrakurikuler $ekstrakurikuler,
        WaliKelasEkstrakurikulerService $service
    ): RedirectResponse {
        $service->updateActivity($ekstrakurikuler, $request->validated());

        return to_route('wali-kelas.nilai-ekstrakurikuler.index')
            ->with('status', 'Data ekstrakurikuler berhasil diperbarui.');
    }

    public function destroyActivity(
        Request $request,
        Ekstrakurikuler $ekstrakurikuler,
        WaliKelasEkstrakurikulerService $service
    ): RedirectResponse {
        $this->waliKelasUser($request);
        $service->destroyActivity($ekstrakurikuler);

        return to_route('wali-kelas.nilai-ekstrakurikuler.index')
            ->with('status', 'Data ekstrakurikuler berhasil dihapus.');
    }

    public function storeGrade(
        ManageNilaiEkstrakurikulerRequest $request,
        WaliKelasEkstrakurikulerService $service
    ): RedirectResponse {
        $user = $this->waliKelasUser($request);
        $service->storeGrade($user, $request->validated());

        return to_route('wali-kelas.nilai-ekstrakurikuler.index')
            ->with('status', 'Nilai ekstrakurikuler berhasil ditambahkan.');
    }

    public function updateGrade(
        ManageNilaiEkstrakurikulerRequest $request,
        int $nilaiEkstrakurikuler,
        WaliKelasEkstrakurikulerService $service
    ): RedirectResponse {
        $user = $this->waliKelasUser($request);
        $service->updateGrade($user, $nilaiEkstrakurikuler, $request->validated());

        return to_route('wali-kelas.nilai-ekstrakurikuler.index')
            ->with('status', 'Nilai ekstrakurikuler berhasil diperbarui.');
    }

    public function destroyGrade(
        Request $request,
        int $nilaiEkstrakurikuler,
        WaliKelasEkstrakurikulerService $service
    ): RedirectResponse {
        $user = $this->waliKelasUser($request);
        $service->destroyGrade($user, $nilaiEkstrakurikuler);

        return to_route('wali-kelas.nilai-ekstrakurikuler.index')
            ->with('status', 'Nilai ekstrakurikuler berhasil dihapus.');
    }

    private function waliKelasUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasRole('Wali Kelas'), 403);

        return $user;
    }
}
