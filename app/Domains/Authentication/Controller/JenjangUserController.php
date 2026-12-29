<?php

namespace App\Domains\Authentication\Controller;

use App\Domains\Administration\Services\JenjangAccessService;
use App\Domains\Authentication\Services\UserService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Authentication\StoreUserRequest;
use App\Http\Requests\Authentication\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class JenjangUserController extends Controller
{
    public function index(
        Request $request,
        UserService $userService,
        JenjangAccessService $jenjangAccessService
    ): View {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:aktif,nonaktif'],
            'role' => ['nullable', 'integer'],
        ]);
        if (isset($filters['role'])) {
            $filters['role'] = (int) $filters['role'];
        }

        $user = $this->authenticatedUser($request);
        $jenjangId = $this->assignedJenjangId($user, $jenjangAccessService);

        return view('Administration.jenjang.users.index', [
            'user' => $user,
            'users' => $userService->paginate($filters, $jenjangId),
            'roles' => $userService->assignableRoles(true),
            'filters' => $filters,
        ]);
    }

    public function store(
        StoreUserRequest $request,
        UserService $userService,
        JenjangAccessService $jenjangAccessService
    ): RedirectResponse {
        $user = $this->authenticatedUser($request);
        $jenjangId = $this->assignedJenjangId($user, $jenjangAccessService);
        $validated = $request->validated();

        $userService->create(
            Arr::except($validated, ['roles', 'jenjang_id', 'foto_profil']),
            array_map('intval', $validated['roles']),
            $jenjangId,
            $validated['foto_profil'] ?? null,
            true
        );

        return to_route('jenjang.users.index')
            ->with('status', 'Pengguna berhasil ditambahkan ke jenjang Anda.');
    }

    public function update(
        UpdateUserRequest $request,
        User $managedUser,
        UserService $userService,
        JenjangAccessService $jenjangAccessService
    ): RedirectResponse {
        $user = $this->authenticatedUser($request);
        $jenjangId = $this->assignedJenjangId($user, $jenjangAccessService);
        $userService->assertAssignedToJenjang($managedUser, $jenjangId);

        if ($managedUser->is($user)) {
            return to_route('jenjang.users.index')
                ->withErrors(['user' => 'Akun yang sedang digunakan tidak dapat diubah dari halaman ini.']);
        }

        $validated = $request->validated();
        $userService->update(
            $managedUser,
            Arr::except($validated, ['roles', 'jenjang_id', 'foto_profil']),
            array_map('intval', $validated['roles']),
            $jenjangId,
            $validated['foto_profil'] ?? null,
            true
        );

        return to_route('jenjang.users.index')
            ->with('status', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(
        Request $request,
        User $managedUser,
        UserService $userService,
        JenjangAccessService $jenjangAccessService
    ): RedirectResponse {
        $user = $this->authenticatedUser($request);
        $jenjangId = $this->assignedJenjangId($user, $jenjangAccessService);
        $userService->assertAssignedToJenjang($managedUser, $jenjangId);

        if ($managedUser->is($user)) {
            return to_route('jenjang.users.index')
                ->withErrors(['user' => 'Akun yang sedang digunakan tidak dapat dihapus.']);
        }

        if (! $userService->canDelete($managedUser)) {
            return to_route('jenjang.users.index')
                ->withErrors(['user' => 'Profil guru yang terhubung harus dihapus sebelum akun ini.']);
        }

        $userService->delete($managedUser);

        return to_route('jenjang.users.index')
            ->with('status', 'Pengguna berhasil dihapus.');
    }

    private function assignedJenjangId(
        User $user,
        JenjangAccessService $jenjangAccessService
    ): int {
        $jenjangId = $jenjangAccessService->assignedJenjangId($user);
        abort_if($jenjangId === null, 403);

        return $jenjangId;
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
