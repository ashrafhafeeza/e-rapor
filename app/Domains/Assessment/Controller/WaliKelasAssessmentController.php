<?php

namespace App\Domains\Assessment\Controller;

use App\Domains\Assessment\Services\WaliKelasAssessmentService;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WaliKelasAssessmentController extends Controller
{
    public function grades(Request $request, WaliKelasAssessmentService $service): View
    {
        $filters = $request->validate([
            'rombel_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $user = $this->waliKelasUser($request);

        return view('Assessment.nilai.wali-data-nilai', [
            'user' => $user,
            'filters' => $filters,
            ...$service->classroomResults(
                $user,
                isset($filters['rombel_id']) ? (int) $filters['rombel_id'] : null,
                $filters['q'] ?? null
            ),
        ]);
    }

    public function verification(Request $request, WaliKelasAssessmentService $service): View
    {
        $filters = $request->validate([
            'rombel_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $user = $this->waliKelasUser($request);

        return view('Assessment.nilai.verifikasi-nilai', [
            'user' => $user,
            'filters' => $filters,
            ...$service->classroomResults(
                $user,
                isset($filters['rombel_id']) ? (int) $filters['rombel_id'] : null,
                $filters['q'] ?? null
            ),
        ]);
    }

    private function waliKelasUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasRole('Wali Kelas'), 403);

        return $user;
    }
}
