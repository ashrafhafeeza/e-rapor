<?php

namespace App\Domains\Assignment\Controller;

use App\Domains\Assignment\Services\KepalaSekolahService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Assignment\StoreKepalaSekolahRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KepalaSekolahController extends Controller
{
    public function index(Request $request, KepalaSekolahService $service): View
    {
        $user = $this->authenticatedUser($request);

        return view('Assignment.penugasan-kepala-sekolah.index', [
            'user' => $user,
            'assignments' => $service->overview($user),
        ]);
    }

    public function store(
        StoreKepalaSekolahRequest $request,
        KepalaSekolahService $service
    ): RedirectResponse {
        $data = $request->validated();

        $service->assign(
            (int) $data['sekolah_id'],
            (int) $data['semester_id'],
            (int) $data['kepala_sekolah_user_id'],
            $this->authenticatedUser($request)
        );

        return to_route('penugasan-kepala-sekolah.index')
            ->with('status', 'Penugasan Kepala Sekolah berhasil disimpan.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
