<?php

namespace App\Domains\Administration\Controller;

use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Services\RombelService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Administration\StoreRombelRequest;
use App\Http\Requests\Administration\UpdateRombelRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RombelController extends Controller
{
    public function index(Request $request, RombelService $rombelService): View
    {
        $filters = $request->validate([
            'sekolah_id' => ['nullable', 'integer'],
            'semester_id' => ['nullable', 'integer'],
        ]);
        $user = $this->authenticatedUser($request);

        return view('Administration.rombel.index', [
            'user' => $user,
            'schools' => $rombelService->availableSchools($user),
            'kelass' => $rombelService->availableKelas($user),
            'tahunAjarans' => $rombelService->availableTahunAjarans($user),
            'semesters' => $rombelService->availableSemesters($user),
            'waliKelass' => $rombelService->availableWaliKelas($user),
            'rombels' => $rombelService->paginate($filters, $user),
            'filters' => $filters,
        ]);
    }

    public function store(StoreRombelRequest $request, RombelService $rombelService): RedirectResponse
    {
        $rombel = $rombelService->create($request->validated(), $this->authenticatedUser($request));

        return to_route('rombel.index', [
            'sekolah_id' => $rombel->sekolah_id,
            'semester_id' => $rombel->semester_id,
        ])->with('status', 'Rombel berhasil ditambahkan.');
    }

    public function update(
        UpdateRombelRequest $request,
        Rombel $rombel,
        RombelService $rombelService
    ): RedirectResponse {
        $rombel = $rombelService->update($rombel, $request->validated(), $this->authenticatedUser($request));

        return to_route('rombel.index', [
            'sekolah_id' => $rombel->sekolah_id,
            'semester_id' => $rombel->semester_id,
        ])->with('status', 'Rombel berhasil diperbarui.');
    }

    public function destroy(Request $request, Rombel $rombel, RombelService $rombelService): RedirectResponse
    {
        if (! $rombelService->delete($rombel, $this->authenticatedUser($request))) {
            return to_route('rombel.index')
                ->withErrors(['rombel' => 'Rombel tidak dapat dihapus.']);
        }

        return to_route('rombel.index', [
            'sekolah_id' => $rombel->sekolah_id,
            'semester_id' => $rombel->semester_id,
        ])->with('status', 'Rombel berhasil dihapus.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
