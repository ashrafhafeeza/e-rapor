<?php

namespace App\Domains\Administration\Controller;

use App\Domains\Administration\Models\Siswa;
use App\Domains\Administration\Services\JenjangAccessService;
use App\Domains\Administration\Services\SiswaService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Administration\StoreSiswaRequest;
use App\Http\Requests\Administration\UpdateSiswaRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiswaController extends Controller
{
    public function index(
        Request $request,
        SiswaService $siswaService,
        JenjangAccessService $jenjangAccess
    ): View {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'sekolah_id' => ['nullable', 'integer'],
        ]);
        $user = $this->authenticatedUser($request);

        return view('Administration.siswa.index', [
            'user' => $user,
            'siswas' => $siswaService->paginate($filters, $user),
            'schools' => $jenjangAccess->availableSchools($user),
            'filters' => $filters,
        ]);
    }

    public function store(StoreSiswaRequest $request, SiswaService $siswaService): RedirectResponse
    {
        $siswaService->create($request->validated(), $this->authenticatedUser($request));

        return to_route('siswa.index')->with('status', 'Data siswa berhasil ditambahkan.');
    }

    public function update(
        UpdateSiswaRequest $request,
        Siswa $siswa,
        SiswaService $siswaService
    ): RedirectResponse {
        $siswaService->update($siswa, $request->validated(), $this->authenticatedUser($request));

        return to_route('siswa.index')->with('status', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(
        Request $request,
        Siswa $siswa,
        SiswaService $siswaService
    ): RedirectResponse {
        if (! $siswaService->delete($siswa, $this->authenticatedUser($request))) {
            return to_route('siswa.index')
                ->withErrors(['siswa' => 'Data siswa tidak dapat dihapus karena masih memiliki riwayat anggota rombel.']);
        }

        return to_route('siswa.index')->with('status', 'Data siswa berhasil dihapus.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
