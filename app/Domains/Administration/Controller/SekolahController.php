<?php

namespace App\Domains\Administration\Controller;

use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Services\SekolahService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Administration\StoreSekolahRequest;
use App\Http\Requests\Administration\UpdateSekolahRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SekolahController extends Controller
{
    public function index(
        Request $request,
        SekolahService $sekolahService
    ): View {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $user = $this->authenticatedUser($request);

        return view('Administration.sekolah.index', [
            'user' => $user,
            'sekolahs' => $sekolahService->paginate($filters, $user),
            'jenjang' => $user->activeJenjangs()->first(),
            'filters' => $filters,
        ]);
    }

    public function store(
        StoreSekolahRequest $request,
        SekolahService $sekolahService
    ): RedirectResponse {
        $sekolahService->create($request->validated(), $this->authenticatedUser($request));

        return to_route('sekolah.index')->with('status', 'Data sekolah berhasil ditambahkan.');
    }

    public function update(
        UpdateSekolahRequest $request,
        Sekolah $sekolah,
        SekolahService $sekolahService
    ): RedirectResponse {
        $sekolahService->update(
            $sekolah,
            $request->validated(),
            $this->authenticatedUser($request)
        );

        return to_route('sekolah.index')->with('status', 'Data sekolah berhasil diperbarui.');
    }

    public function destroy(
        Request $request,
        Sekolah $sekolah,
        SekolahService $sekolahService
    ): RedirectResponse {
        if (! $sekolahService->delete($sekolah, $this->authenticatedUser($request))) {
            return to_route('sekolah.index')
                ->withErrors(['sekolah' => 'Sekolah tidak dapat dihapus selama masih memiliki data akademik, guru, atau siswa.']);
        }

        return to_route('sekolah.index')->with('status', 'Data sekolah berhasil dihapus.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
