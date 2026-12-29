<?php

namespace App\Domains\ReportCard\Controller;

use App\Domains\ReportCard\Services\WaliKelasPrestasiService;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReportCard\ManagePrestasiRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WaliKelasPrestasiController extends Controller
{
    public function index(Request $request, WaliKelasPrestasiService $service): View
    {
        $user = $this->waliKelasUser($request);

        return view('ReportCard.wali-kelas.prestasi', [
            'user' => $user,
            ...$service->formData($user),
        ]);
    }

    public function store(
        ManagePrestasiRequest $request,
        WaliKelasPrestasiService $service
    ): RedirectResponse {
        $user = $this->waliKelasUser($request);
        $service->store($user, $request->validated());

        return to_route('wali-kelas.prestasi.index')
            ->with('status', 'Data prestasi siswa berhasil ditambahkan.');
    }

    public function update(
        ManagePrestasiRequest $request,
        int $prestasi,
        WaliKelasPrestasiService $service
    ): RedirectResponse {
        $user = $this->waliKelasUser($request);
        $service->update($user, $prestasi, $request->validated());

        return to_route('wali-kelas.prestasi.index')
            ->with('status', 'Data prestasi siswa berhasil diperbarui.');
    }

    public function destroy(
        Request $request,
        int $prestasi,
        WaliKelasPrestasiService $service
    ): RedirectResponse {
        $user = $this->waliKelasUser($request);
        $service->destroy($user, $prestasi);

        return to_route('wali-kelas.prestasi.index')
            ->with('status', 'Data prestasi siswa berhasil dihapus.');
    }

    private function waliKelasUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasRole('Wali Kelas'), 403);

        return $user;
    }
}
