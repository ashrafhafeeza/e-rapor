<?php

namespace App\Domains\Authentication\Controller;

use App\Domains\Administration\Services\JenjangAccessService;
use App\Domains\Authentication\Services\UserService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Authentication\UpdateJenjangUserRolesRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JenjangRoleController extends Controller
{
    public function index(
        Request $request,
        UserService $userService,
        JenjangAccessService $jenjangAccessService
    ): View {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $user = $this->authenticatedUser($request);
        $jenjangId = $this->assignedJenjangId($user, $jenjangAccessService);

        return view('Administration.jenjang.roles.index', [
            'user' => $user,
            'users' => $userService->paginate($filters, $jenjangId),
            'roles' => $userService->assignableRoles(true),
            'filters' => $filters,
        ]);
    }

    public function update(
        UpdateJenjangUserRolesRequest $request,
        User $managedUser,
        UserService $userService,
        JenjangAccessService $jenjangAccessService
    ): RedirectResponse {
        $user = $this->authenticatedUser($request);
        $jenjangId = $this->assignedJenjangId($user, $jenjangAccessService);
        $userService->assertAssignedToJenjang($managedUser, $jenjangId);

        if ($managedUser->is($user)) {
            return to_route('jenjang.roles.index')
                ->withErrors(['user' => 'Role akun yang sedang digunakan tidak dapat diubah.']);
        }

        $userService->syncAssignableRoles(
            $managedUser,
            array_map('intval', $request->validated('roles'))
        );

        return to_route('jenjang.roles.index')
            ->with('status', 'Role pengguna berhasil diperbarui.');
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
