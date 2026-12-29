<?php

namespace App\Domains\Assessment\Controller;

use App\Domains\Assessment\Services\GuruMapelAssessmentService;
use App\Domains\Assignment\Models\Mengajar;
use App\Http\Controllers\Controller;
use App\Http\Requests\Assessment\StoreNilaiRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuruMapelAssessmentController extends Controller
{
    public function jadwal(Request $request, GuruMapelAssessmentService $service): View
    {
        $user = $this->authenticatedUser($request);
        $teacherProfileMissing = ! $user->guru()->exists();

        return view('Assessment.nilai.jadwal', [
            'user' => $user,
            'teacherProfileMissing' => $teacherProfileMissing,
            'assignments' => $teacherProfileMissing ? collect() : $service->assignments($user),
        ]);
    }

    public function students(Request $request, GuruMapelAssessmentService $service): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $user = $this->authenticatedUser($request);
        $teacherProfileMissing = ! $user->guru()->exists();

        return view('Assessment.nilai.data-siswa', [
            'user' => $user,
            'filters' => $filters,
            'teacherProfileMissing' => $teacherProfileMissing,
            'students' => $teacherProfileMissing
                ? null
                : $service->students($user, $filters['q'] ?? null),
        ]);
    }

    public function inputGrades(Request $request, GuruMapelAssessmentService $service): View
    {
        $filters = $request->validate([
            'penugasan' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $user = $this->authenticatedUser($request);
        $teacherProfileMissing = ! $user->guru()->exists();
        $assignments = $teacherProfileMissing ? collect() : $service->assignments($user);
        $selectedAssignment = null;

        if (! $teacherProfileMissing && filled($filters['penugasan'] ?? null)) {
            $selectedAssignment = $service->assignment((int) $filters['penugasan'], $user);
        } elseif (! $teacherProfileMissing) {
            $selectedAssignment = $assignments->first();
        }

        $gradebook = $selectedAssignment
            ? $service->gradebook($selectedAssignment, $user, $filters['q'] ?? null)
            : null;

        return view('Assessment.nilai.input-nilai', [
            'user' => $user,
            'assignments' => $assignments,
            'filters' => $filters,
            'teacherProfileMissing' => $teacherProfileMissing,
            'selectedAssignment' => $gradebook['mengajar'] ?? null,
            'components' => $gradebook['components'] ?? collect(),
            'members' => $gradebook['members'] ?? collect(),
            'gradeRows' => $gradebook['gradeRows'] ?? [],
            'weightsTotal' => $gradebook['weightsTotal'] ?? 0,
            'weightsValid' => $gradebook['weightsValid'] ?? false,
        ]);
    }

    public function storeGrades(StoreNilaiRequest $request, GuruMapelAssessmentService $service): RedirectResponse
    {
        $attributes = $request->validated();
        $user = $this->authenticatedUser($request);
        $assignment = $service->assignment((int) $attributes['penugasan'], $user);
        $service->saveGrades($assignment, $attributes['nilai'], $user);

        return to_route('guru-mapel.input-nilai.index', array_filter([
            'penugasan' => $assignment->getKey(),
            'q' => $attributes['q'] ?? null,
        ]))->with('status', 'Nilai siswa berhasil disimpan.');
    }

    public function gradeResults(Request $request, GuruMapelAssessmentService $service): View
    {
        $filters = $request->validate([
            'penugasan' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $user = $this->authenticatedUser($request);
        $teacherProfileMissing = ! $user->guru()->exists();
        $assignments = $teacherProfileMissing ? collect() : $service->assignments($user);
        $selectedAssignment = null;

        if (! $teacherProfileMissing && filled($filters['penugasan'] ?? null)) {
            $selectedAssignment = $service->assignment((int) $filters['penugasan'], $user);
        } elseif (! $teacherProfileMissing) {
            $selectedAssignment = $assignments->first();
        }

        $gradebook = $selectedAssignment
            ? $service->gradeResults($selectedAssignment, $user, $filters['q'] ?? null)
            : null;

        return view('Assessment.nilai.data-nilai', [
            'user' => $user,
            'assignments' => $assignments,
            'filters' => $filters,
            'teacherProfileMissing' => $teacherProfileMissing,
            'selectedAssignment' => $gradebook['mengajar'] ?? null,
            'components' => $gradebook['components'] ?? collect(),
            'members' => $gradebook['members'] ?? collect(),
            'gradeRows' => $gradebook['gradeRows'] ?? [],
        ]);
    }

    public function kkm(Request $request, GuruMapelAssessmentService $service): View
    {
        $user = $this->authenticatedUser($request);
        $teacherProfileMissing = ! $user->guru()->exists();

        return view('Assessment.nilai.kkm', [
            'user' => $user,
            'teacherProfileMissing' => $teacherProfileMissing,
            'assignments' => $teacherProfileMissing ? collect() : $service->assignments($user),
        ]);
    }

    public function storeKkm(Request $request, GuruMapelAssessmentService $service): RedirectResponse
    {
        $attributes = $request->validate([
            'penugasan' => ['required', 'integer'],
            'nilai_kkm' => ['required', 'numeric', 'between:0,100', 'decimal:0,2'],
        ]);
        $user = $this->authenticatedUser($request);
        $assignment = $service->assignment((int) $attributes['penugasan'], $user);
        $service->createKkm($assignment, (string) $attributes['nilai_kkm'], $user);

        return to_route('guru-mapel.kkm.index')->with('status', 'KKM berhasil ditambahkan.');
    }

    public function updateKkm(
        Request $request,
        Mengajar $mengajar,
        GuruMapelAssessmentService $service
    ): RedirectResponse {
        $attributes = $request->validate([
            'nilai_kkm' => ['required', 'numeric', 'between:0,100', 'decimal:0,2'],
        ]);
        $service->updateKkm(
            $mengajar,
            (string) $attributes['nilai_kkm'],
            $this->authenticatedUser($request)
        );

        return to_route('guru-mapel.kkm.index')->with('status', 'KKM berhasil diperbarui.');
    }

    public function updateKkmStatus(
        Request $request,
        Mengajar $mengajar,
        GuruMapelAssessmentService $service
    ): RedirectResponse {
        $attributes = $request->validate([
            'status_kkm' => ['required', 'in:aktif,nonaktif'],
        ]);
        $service->updateKkmStatus(
            $mengajar,
            $attributes['status_kkm'],
            $this->authenticatedUser($request)
        );

        return to_route('guru-mapel.kkm.index')->with('status', 'Status KKM berhasil diperbarui.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
