<?php

namespace App\Domains\Assessment\Controller;

use App\Domains\Assessment\Models\KomponenPenilaian;
use App\Domains\Assessment\Services\KomponenPenilaianService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Assessment\StoreKomponenPenilaianRequest;
use App\Http\Requests\Assessment\UpdateKomponenPenilaianRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KomponenPenilaianController extends Controller
{
    public function index(Request $request, KomponenPenilaianService $service): View
    {
        $user = $this->authenticatedUser($request);

        return view('Assessment.komponen-penilaian.index', [
            'user' => $user,
            'jenjang' => $user->activeJenjangs()->first(),
            'komponenPenilaianList' => $service->paginate($user),
        ]);
    }

    public function store(
        StoreKomponenPenilaianRequest $request,
        KomponenPenilaianService $service
    ): RedirectResponse {
        $service->create($request->validated(), $this->authenticatedUser($request));

        return to_route('komponen-penilaian.index')
            ->with('status', 'Komponen penilaian berhasil ditambahkan.');
    }

    public function update(
        UpdateKomponenPenilaianRequest $request,
        KomponenPenilaian $komponenPenilaian,
        KomponenPenilaianService $service
    ): RedirectResponse {
        $service->update(
            $komponenPenilaian,
            $request->validated(),
            $this->authenticatedUser($request)
        );

        return to_route('komponen-penilaian.index')
            ->with('status', 'Komponen penilaian berhasil diperbarui.');
    }

    public function destroy(
        Request $request,
        KomponenPenilaian $komponenPenilaian,
        KomponenPenilaianService $service
    ): RedirectResponse {
        if (! $service->delete($komponenPenilaian, $this->authenticatedUser($request))) {
            return to_route('komponen-penilaian.index')
                ->withErrors(['komponen_penilaian' => 'Komponen penilaian gagal dihapus.']);
        }

        return to_route('komponen-penilaian.index')
            ->with('status', 'Komponen penilaian berhasil dihapus.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
