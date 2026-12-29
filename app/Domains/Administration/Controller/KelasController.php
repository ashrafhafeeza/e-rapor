<?php

namespace App\Domains\Administration\Controller;

use App\Domains\Administration\Models\Kelas;
use App\Domains\Administration\Services\KelasService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Administration\StoreKelasRequest;
use App\Http\Requests\Administration\UpdateKelasRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KelasController extends Controller
{
    public function index(Request $request, KelasService $kelasService): View
    {
        $user = $this->authenticatedUser($request);

        return view('Administration.kelas.index', [
            'user' => $user,
            'jenjang' => $user->activeJenjangs()->first(),
            'jenjangs' => $user->activeJenjangs()->orderBy('nama_jenjang')->get(),
            'allowedLevels' => $kelasService->allowedLevels($user),
            'kelasList' => $kelasService->paginate($user),
        ]);
    }

    public function store(StoreKelasRequest $request, KelasService $kelasService): RedirectResponse
    {
        $kelasService->create($request->validated(), $this->authenticatedUser($request));

        return to_route('kelas.index')->with('status', 'Kelas berhasil ditambahkan.');
    }

    public function update(
        UpdateKelasRequest $request,
        Kelas $kelas,
        KelasService $kelasService
    ): RedirectResponse {
        if (! $kelasService->update($kelas, $request->validated(), $this->authenticatedUser($request))) {
            return to_route('kelas.index')
                ->withErrors(['kelas' => 'Jenjang atau tingkat kelas tidak dapat diubah karena kelas sudah digunakan oleh rombel.']);
        }

        return to_route('kelas.index')->with('status', 'Kelas berhasil diperbarui.');
    }

    public function destroy(Request $request, Kelas $kelas, KelasService $kelasService): RedirectResponse
    {
        if (! $kelasService->delete($kelas, $this->authenticatedUser($request))) {
            return to_route('kelas.index')
                ->withErrors(['kelas' => 'Kelas tidak dapat dihapus selama masih digunakan oleh rombel.']);
        }

        return to_route('kelas.index')->with('status', 'Kelas berhasil dihapus.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
