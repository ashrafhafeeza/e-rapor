<?php

namespace App\Domains\Authentication\Controller;

use App\Domains\Administration\Services\UserJenjangAssignmentService;
use App\Domains\Authentication\Services\UserService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Authentication\StoreUserRequest;
use App\Http\Requests\Authentication\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request, UserService $userService): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:aktif,nonaktif'],
            'role' => ['nullable', 'integer'],
        ]);
        if (isset($filters['role'])) {
            $filters['role'] = (int) $filters['role'];
        }

        return view('Authentication.users.index', [
            'user' => $this->authenticatedUser($request),
            'users' => $userService->paginate($filters),
            'roles' => $userService->assignableRoles(),
            'filters' => $filters,
        ]);
    }

    public function create(
        Request $request,
        UserService $userService,
        UserJenjangAssignmentService $userJenjangAssignmentService
    ): View {
        return view('Authentication.users.create', [
            'user' => $this->authenticatedUser($request),
            'roles' => $userService->assignableRoles(),
            'jenjangs' => $userJenjangAssignmentService->availableJenjangs(),
        ]);
    }

    public function store(StoreUserRequest $request, UserService $userService): RedirectResponse
    {
        $this->authenticatedUser($request);
        $validated = $request->validated();
        $userService->create(
            Arr::except($validated, ['roles', 'jenjang_id', 'foto_profil']),
            array_map('intval', $validated['roles']),
            isset($validated['jenjang_id']) ? (int) $validated['jenjang_id'] : null,
            $validated['foto_profil'] ?? null,
        );

        return to_route('users.index')
            ->with('status', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(
        Request $request,
        User $managedUser,
        UserService $userService,
        UserJenjangAssignmentService $userJenjangAssignmentService
    ): View {
        $managedUser->load(['roles', 'jenjangs']);

        return view('Authentication.users.edit', [
            'user' => $this->authenticatedUser($request),
            'managedUser' => $managedUser,
            'roles' => $userService->assignableRoles(),
            'jenjangs' => $userJenjangAssignmentService->availableJenjangs(),
        ]);
    }

    public function update(
        UpdateUserRequest $request,
        User $managedUser,
        UserService $userService
    ): RedirectResponse {
        $this->authenticatedUser($request);
        $validated = $request->validated();
        $userService->update(
            $managedUser,
            Arr::except($validated, ['roles', 'jenjang_id', 'foto_profil']),
            array_map('intval', $validated['roles']),
            isset($validated['jenjang_id']) ? (int) $validated['jenjang_id'] : null,
            $validated['foto_profil'] ?? null,
        );

        return to_route('users.index')
            ->with('status', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(
        Request $request,
        User $managedUser,
        UserService $userService
    ): RedirectResponse {
        if ($managedUser->is($this->authenticatedUser($request))) {
            return to_route('users.index')
                ->withErrors(['user' => 'Akun yang sedang digunakan tidak dapat dihapus.']);
        }

        if (! $userService->canDelete($managedUser)) {
            return to_route('users.index')
                ->withErrors(['user' => 'Profil guru yang terhubung harus dihapus sebelum akun ini.']);
        }

        $userService->delete($managedUser);

        return to_route('users.index')
            ->with('status', 'Pengguna berhasil dihapus.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        abort_if($user->hasRole('Admin Jenjang'), 403);

        return $user;
    }
}
