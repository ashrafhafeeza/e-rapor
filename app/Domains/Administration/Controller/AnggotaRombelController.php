<?php

namespace App\Domains\Administration\Controller;

use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Services\AnggotaRombelService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Administration\UpdateAnggotaRombelRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnggotaRombelController extends Controller
{
    public function index(Request $request, Rombel $rombel, AnggotaRombelService $service): View
    {
        $user = $this->authenticatedUser($request);

        return view('Administration.rombel.anggota', [
            'user' => $user,
            ...$service->rosterData($rombel, $user),
        ]);
    }

    public function update(
        UpdateAnggotaRombelRequest $request,
        Rombel $rombel,
        AnggotaRombelService $service
    ): RedirectResponse {
        $service->sync($rombel, $request->validated('siswa_ids'), $this->authenticatedUser($request));

        return to_route('rombel.anggota.index', $rombel)
            ->with('status', 'Anggota rombel berhasil diperbarui.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
