<?php

namespace App\Domains\Administration\Controller;

use App\Domains\Administration\Models\KategoriMapel;
use App\Domains\Administration\Services\KategoriMapelService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Administration\StoreKategoriMapelRequest;
use App\Http\Requests\Administration\UpdateKategoriMapelRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KategoriMapelController extends Controller
{
    public function index(Request $request, KategoriMapelService $kategoriMapelService): View
    {
        $user = $this->authenticatedUser($request);

        return view('Administration.kategori-mapel.index', [
            'user' => $user,
            'jenjang' => $user->activeJenjangs()->first(),
            'kategoriMapelList' => $kategoriMapelService->paginate($user),
        ]);
    }

    public function store(
        StoreKategoriMapelRequest $request,
        KategoriMapelService $kategoriMapelService
    ): RedirectResponse {
        $kategoriMapelService->create($request->validated(), $this->authenticatedUser($request));

        return to_route('kategori-mapel.index')->with('status', 'Kategori mapel berhasil ditambahkan.');
    }

    public function update(
        UpdateKategoriMapelRequest $request,
        KategoriMapel $kategoriMapel,
        KategoriMapelService $kategoriMapelService
    ): RedirectResponse {
        $kategoriMapelService->update(
            $kategoriMapel,
            $request->validated(),
            $this->authenticatedUser($request)
        );

        return to_route('kategori-mapel.index')->with('status', 'Kategori mapel berhasil diperbarui.');
    }

    public function destroy(
        Request $request,
        KategoriMapel $kategoriMapel,
        KategoriMapelService $kategoriMapelService
    ): RedirectResponse {
        if (! $kategoriMapelService->delete($kategoriMapel, $this->authenticatedUser($request))) {
            return to_route('kategori-mapel.index')
                ->withErrors(['kategori_mapel' => 'Kategori tidak dapat dihapus selama masih digunakan oleh mata pelajaran.']);
        }

        return to_route('kategori-mapel.index')->with('status', 'Kategori mapel berhasil dihapus.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
