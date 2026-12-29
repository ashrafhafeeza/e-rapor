<?php

namespace App\Domains\Administration\Controller;

use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Services\JenjangService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Administration\StoreJenjangRequest;
use App\Http\Requests\Administration\UpdateJenjangRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JenjangController extends Controller
{
    public function index(Request $request, JenjangService $jenjangService): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $user = $this->authenticatedUser($request);

        return view('Administration.jenjang.index', [
            'user' => $user,
            'jenjangs' => $jenjangService->paginate($filters, $user),
            'filters' => $filters,
        ]);
    }

    public function store(StoreJenjangRequest $request, JenjangService $jenjangService): RedirectResponse
    {
        $jenjangService->create($request->validated());

        return to_route('jenjang.index')
            ->with('status', 'Data jenjang berhasil ditambahkan.');
    }

    public function update(
        UpdateJenjangRequest $request,
        Jenjang $jenjang,
        JenjangService $jenjangService
    ): RedirectResponse {
        $jenjangService->update($jenjang, $request->validated());

        return to_route('jenjang.index')
            ->with('status', 'Data jenjang berhasil diperbarui.');
    }

    public function destroy(Jenjang $jenjang, JenjangService $jenjangService): RedirectResponse
    {
        if (! $jenjangService->delete($jenjang)) {
            return to_route('jenjang.index')
                ->withErrors(['jenjang' => 'Jenjang tidak dapat dihapus karena masih digunakan.']);
        }

        return to_route('jenjang.index')
            ->with('status', 'Data jenjang berhasil dihapus.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
