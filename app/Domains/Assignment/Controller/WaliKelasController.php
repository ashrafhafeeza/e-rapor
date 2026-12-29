<?php

namespace App\Domains\Assignment\Controller;

use App\Domains\Administration\Models\Rombel;
use App\Domains\Assignment\Services\WaliKelasService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Assignment\StoreWaliKelasRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WaliKelasController extends Controller
{
    public function index(Request $request, WaliKelasService $service): View
    {
        $filters = $request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', 'exists:tahun_ajaran,id'],
            'semester_id' => ['nullable', 'integer', 'exists:semester,id'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $user = $this->authenticatedUser($request);
        $tahunAjarans = $service->availableTahunAjarans($user);
        $semesters = $service->availableSemesters($user);

        if (! filled($filters['semester_id'] ?? null)) {
            $selectedYearId = $filters['tahun_ajaran_id'] ?? null;
            $defaultSemester = $semesters->first(
                fn ($semester): bool => (
                    $selectedYearId === null
                    || (int) $semester->tahun_ajaran_id === (int) $selectedYearId
                ) && $semester->status === 'aktif'
            ) ?? $semesters->first(
                fn ($semester): bool => $selectedYearId === null
                    || (int) $semester->tahun_ajaran_id === (int) $selectedYearId
            );

            if ($defaultSemester !== null) {
                $filters['semester_id'] = $defaultSemester->getKey();
                $filters['tahun_ajaran_id'] ??= $defaultSemester->tahun_ajaran_id;
            }
        }

        $data = $service->paginate($filters, $user);

        return view('Assignment.penugasan-wali-kelas.index', [
            'user' => $user,
            'filters' => $filters,
            'tahunAjarans' => $tahunAjarans,
            'semesters' => $semesters,
            'waliKelass' => $service->availableWaliKelas($user),
            ...$data,
        ]);
    }

    public function store(
        StoreWaliKelasRequest $request,
        Rombel $rombel,
        WaliKelasService $service
    ): RedirectResponse {
        $assignedRombel = $service->assign(
            $rombel,
            (int) $request->validated()['wali_kelas_user_id'],
            $this->authenticatedUser($request)
        );

        return to_route('penugasan-wali-kelas.index', [
            'tahun_ajaran_id' => $assignedRombel->semester->tahun_ajaran_id,
            'semester_id' => $assignedRombel->semester_id,
        ])->with('status', 'Wali kelas berhasil ditugaskan.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
