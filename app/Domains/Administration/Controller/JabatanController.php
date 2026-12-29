<?php

namespace App\Domains\Administration\Controller;

use App\Domains\Administration\Models\Jabatan;
use App\Domains\Administration\Services\JabatanService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Administration\StoreJabatanRequest;
use App\Http\Requests\Administration\UpdateJabatanRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JabatanController extends Controller
{
    public function index(Request $request, JabatanService $jabatanService): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $user = $this->authenticatedUser($request);

        return view('Administration.jabatan.index', [
            'user' => $user,
            'jabatans' => $jabatanService->paginate($filters, $user),
            'filters' => $filters,
        ]);
    }

    public function store(StoreJabatanRequest $request, JabatanService $jabatanService): RedirectResponse
    {
        $jabatanService->create($request->validated(), $this->authenticatedUser($request));

        return to_route('jabatan.index')
            ->with('status', 'Data jabatan berhasil ditambahkan.');
    }

    public function update(
        UpdateJabatanRequest $request,
        Jabatan $jabatan,
        JabatanService $jabatanService
    ): RedirectResponse {
        $jabatanService->update($jabatan, $request->validated(), $this->authenticatedUser($request));

        return to_route('jabatan.index')
            ->with('status', 'Data jabatan berhasil diperbarui.');
    }

    public function destroy(
        Request $request,
        Jabatan $jabatan,
        JabatanService $jabatanService
    ): RedirectResponse {
        if (! $jabatanService->delete($jabatan, $this->authenticatedUser($request))) {
            return to_route('jabatan.index')
                ->withErrors(['jabatan' => 'Jabatan tidak dapat dihapus karena masih digunakan.']);
        }

        return to_route('jabatan.index')
            ->with('status', 'Data jabatan berhasil dihapus.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
