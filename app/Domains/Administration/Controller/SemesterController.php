<?php

namespace App\Domains\Administration\Controller;

use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Services\SemesterService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Administration\StoreSemesterRequest;
use App\Http\Requests\Administration\UpdateSemesterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SemesterController extends Controller
{
    public function index(Request $request, SemesterService $semesterService): View
    {
        $filters = $request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer'],
        ]);
        $user = $this->authenticatedUser($request);

        return view('Administration.semester.index', [
            'user' => $user,
            'tahunAjarans' => $semesterService->availableTahunAjarans($user),
            'semesters' => $semesterService->paginate($filters, $user),
            'filters' => $filters,
        ]);
    }

    public function store(
        StoreSemesterRequest $request,
        SemesterService $semesterService
    ): RedirectResponse {
        $semester = $semesterService->create($request->validated(), $this->authenticatedUser($request));

        return to_route('semester.index', ['tahun_ajaran_id' => $semester->tahun_ajaran_id])
            ->with('status', 'Semester berhasil ditambahkan.');
    }

    public function update(
        UpdateSemesterRequest $request,
        Semester $semester,
        SemesterService $semesterService
    ): RedirectResponse {
        $semesterService->update(
            $semester,
            $request->validated(),
            $this->authenticatedUser($request)
        );

        return to_route('semester.index', ['tahun_ajaran_id' => $semester->tahun_ajaran_id])
            ->with('status', 'Semester berhasil diperbarui.');
    }

    public function activate(
        Request $request,
        Semester $semester,
        SemesterService $semesterService
    ): RedirectResponse {
        $semesterService->activate($semester, $this->authenticatedUser($request));

        return to_route('semester.index', ['tahun_ajaran_id' => $semester->tahun_ajaran_id])
            ->with('status', 'Semester aktif berhasil diperbarui.');
    }

    public function destroy(
        Request $request,
        Semester $semester,
        SemesterService $semesterService
    ): RedirectResponse {
        if (! $semesterService->delete($semester, $this->authenticatedUser($request))) {
            return to_route('semester.index')
                ->withErrors(['semester' => 'Semester aktif atau yang sudah dipakai rombel/penugasan tidak dapat dihapus.']);
        }

        return to_route('semester.index', ['tahun_ajaran_id' => $semester->tahun_ajaran_id])
            ->with('status', 'Semester berhasil dihapus.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
