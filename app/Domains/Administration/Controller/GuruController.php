<?php

namespace App\Domains\Administration\Controller;

use App\Domains\Administration\Models\Guru;
use App\Domains\Administration\Services\GuruService;
use App\Domains\Administration\Services\JenjangAccessService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Administration\StoreGuruRequest;
use App\Http\Requests\Administration\UpdateGuruRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuruController extends Controller
{
    public function index(
        Request $request,
        GuruService $guruService,
        JenjangAccessService $jenjangAccess
    ): View {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'sekolah_id' => ['nullable', 'integer'],
        ]);
        $user = $this->authenticatedUser($request);

        return view('Administration.guru.index', [
            'user' => $user,
            'gurus' => $guruService->paginate($filters, $user),
            'schools' => $jenjangAccess->availableSchools($user),
            'users' => $guruService->availableUsers($user),
            'filters' => $filters,
        ]);
    }

    public function store(StoreGuruRequest $request, GuruService $guruService): RedirectResponse
    {
        $guruService->create($request->validated(), $this->authenticatedUser($request));

        return to_route('guru.index')->with('status', 'Data guru berhasil ditambahkan.');
    }

    public function update(
        UpdateGuruRequest $request,
        Guru $guru,
        GuruService $guruService
    ): RedirectResponse {
        $guruService->update($guru, $request->validated(), $this->authenticatedUser($request));

        return to_route('guru.index')->with('status', 'Data guru berhasil diperbarui.');
    }

    public function destroy(
        Request $request,
        Guru $guru,
        GuruService $guruService
    ): RedirectResponse {
        if (! $guruService->delete($guru, $this->authenticatedUser($request))) {
            return to_route('guru.index')
                ->withErrors(['guru' => 'Guru tidak dapat dihapus selama masih memiliki riwayat penugasan.']);
        }

        return to_route('guru.index')->with('status', 'Data guru berhasil dihapus.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
