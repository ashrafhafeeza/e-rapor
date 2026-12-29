<?php

namespace App\Domains\Administration\Controller;

use App\Domains\Administration\Models\Mapel;
use App\Domains\Administration\Services\MapelService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Administration\StoreMapelRequest;
use App\Http\Requests\Administration\UpdateMapelRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MapelController extends Controller
{
    public function index(Request $request, MapelService $mapelService): View
    {
        $user = $this->authenticatedUser($request);

        return view('Administration.mapel.index', [
            'user' => $user,
            'jenjang' => $user->activeJenjangs()->first(),
            'kategoriMapels' => $mapelService->availableCategories($user),
            'mapelList' => $mapelService->paginate($user),
        ]);
    }

    public function store(StoreMapelRequest $request, MapelService $mapelService): RedirectResponse
    {
        $mapelService->create($request->validated(), $this->authenticatedUser($request));

        return to_route('mapel.index')->with('status', 'Mata pelajaran berhasil ditambahkan.');
    }

    public function update(
        UpdateMapelRequest $request,
        Mapel $mapel,
        MapelService $mapelService
    ): RedirectResponse {
        if (! $mapelService->update($mapel, $request->validated(), $this->authenticatedUser($request))) {
            return to_route('mapel.index')
                ->withErrors(['mapel' => 'Kategori mapel tidak dapat diubah karena mata pelajaran sudah digunakan.']);
        }

        return to_route('mapel.index')->with('status', 'Mata pelajaran berhasil diperbarui.');
    }

    public function destroy(Request $request, Mapel $mapel, MapelService $mapelService): RedirectResponse
    {
        if (! $mapelService->delete($mapel, $this->authenticatedUser($request))) {
            return to_route('mapel.index')
                ->withErrors(['mapel' => 'Mata pelajaran tidak dapat dihapus selama masih digunakan oleh penugasan.']);
        }

        return to_route('mapel.index')->with('status', 'Mata pelajaran berhasil dihapus.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
