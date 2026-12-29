<?php

namespace App\Domains\ReportCard\Controller;

use App\Domains\Administration\Models\Sekolah;
use App\Domains\ReportCard\Services\PengaturanRaporService;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReportCard\UpdatePengaturanRaporRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengaturanRaporController extends Controller
{
    public function index(Request $request, PengaturanRaporService $service): View
    {
        $user = $this->authenticatedUser($request);

        return view('ReportCard.pengaturan-rapor.index', [
            'user' => $user,
            'schools' => $service->schools($user),
        ]);
    }

    public function update(
        UpdatePengaturanRaporRequest $request,
        Sekolah $sekolah,
        PengaturanRaporService $service
    ): RedirectResponse {
        $service->update($sekolah, $request->validated(), $this->authenticatedUser($request));

        return to_route('pengaturan-rapor.index')
            ->with('status', 'Pengaturan rapor berhasil disimpan.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
