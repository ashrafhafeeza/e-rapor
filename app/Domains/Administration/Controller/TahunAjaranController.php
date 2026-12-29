<?php

namespace App\Domains\Administration\Controller;

use App\Domains\Administration\Models\TahunAjaran;
use App\Domains\Administration\Services\JenjangAccessService;
use App\Domains\Administration\Services\TahunAjaranService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Administration\StoreTahunAjaranRequest;
use App\Http\Requests\Administration\UpdateTahunAjaranRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TahunAjaranController extends Controller
{
    public function index(
        Request $request,
        JenjangAccessService $jenjangAccess,
        TahunAjaranService $tahunAjaranService
    ): View {
        $filters = $request->validate([
            'sekolah_id' => ['nullable', 'integer'],
        ]);
        $user = $this->authenticatedUser($request);

        return view('Administration.tahun-ajaran.index', [
            'user' => $user,
            'schools' => $jenjangAccess->availableSchools($user),
            'tahunAjarans' => $tahunAjaranService->paginate($filters, $user),
            'filters' => $filters,
        ]);
    }

    public function store(
        StoreTahunAjaranRequest $request,
        TahunAjaranService $tahunAjaranService
    ): RedirectResponse {
        $tahunAjaranService->create($request->validated(), $this->authenticatedUser($request));

        return to_route('tahun-ajaran.index', ['sekolah_id' => $request->integer('sekolah_id')])
            ->with('status', 'Tahun ajaran berhasil ditambahkan.');
    }

    public function update(
        UpdateTahunAjaranRequest $request,
        TahunAjaran $tahunAjaran,
        TahunAjaranService $tahunAjaranService
    ): RedirectResponse {
        if (! $tahunAjaranService->update(
            $tahunAjaran,
            $request->validated(),
            $this->authenticatedUser($request)
        )) {
            return to_route('tahun-ajaran.index')
                ->withErrors(['tahun_ajaran' => 'Rentang tahun ajaran tidak boleh memotong semester yang sudah tercatat.']);
        }

        return to_route('tahun-ajaran.index', ['sekolah_id' => $tahunAjaran->sekolah_id])
            ->with('status', 'Tahun ajaran berhasil diperbarui.');
    }

    public function activate(
        Request $request,
        TahunAjaran $tahunAjaran,
        TahunAjaranService $tahunAjaranService
    ): RedirectResponse {
        $tahunAjaranService->activate($tahunAjaran, $this->authenticatedUser($request));

        return to_route('tahun-ajaran.index', ['sekolah_id' => $tahunAjaran->sekolah_id])
            ->with('status', 'Tahun ajaran aktif berhasil diperbarui.');
    }

    public function destroy(
        Request $request,
        TahunAjaran $tahunAjaran,
        TahunAjaranService $tahunAjaranService
    ): RedirectResponse {
        if (! $tahunAjaranService->delete($tahunAjaran, $this->authenticatedUser($request))) {
            return to_route('tahun-ajaran.index')
                ->withErrors(['tahun_ajaran' => 'Tahun ajaran aktif atau yang memiliki semester tidak dapat dihapus.']);
        }

        return to_route('tahun-ajaran.index', ['sekolah_id' => $tahunAjaran->sekolah_id])
            ->with('status', 'Tahun ajaran berhasil dihapus.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
