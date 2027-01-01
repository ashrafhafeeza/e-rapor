<?php

namespace App\Domains\Administration\Controller;

use App\Domains\Administration\Services\DashboardService;
use App\Domains\Assessment\Services\GuruMapelAssessmentService;
use App\Domains\Assignment\Services\WaliKelasDashboardService;
use App\Domains\ReportCard\Services\KepsekReportCardDashboardService;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        DashboardService $dashboardService,
        GuruMapelAssessmentService $guruMapelAssessmentService,
        WaliKelasDashboardService $waliKelasDashboardService,
        KepsekReportCardDashboardService $kepsekDashboardService
    ): View {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        if ($user->hasRole('IT Support Yayasan')) {
            return view('Administration.dashboard', [
                'user' => $user,
                'statistics' => $dashboardService->statistics($user),
            ]);
        }

        if ($user->hasRole('Yayasan')) {
            return view('Administration.yayasan.dashboard', [
                'user' => $user,
                'statistics' => $dashboardService->yayasanStatistics($user),
            ]);
        }

        if ($user->hasRole('Admin Jenjang')) {
            $overview = $dashboardService->jenjangOverview($user);

            return view('Administration.jenjang.dashboard', [
                'user' => $user,
                'jenjang' => $overview['jenjang'],
                'statistics' => $overview['statistics'],
            ]);
        }

        if ($user->hasRole('Waka Kurikulum')) {
            return view('Administration.waka.dashboard', [
                'user' => $user,
            ]);
        }

        if ($user->hasRole('Guru Mapel')) {
            $teacherProfileMissing = ! $user->guru()->exists();

            return view('Assessment.nilai.dashboard', [
                'user' => $user,
                'assignments' => $teacherProfileMissing
                    ? collect()
                    : $guruMapelAssessmentService->assignments($user),
                'teacherProfileMissing' => $teacherProfileMissing,
            ]);
        }

        if ($user->hasRole('Wali Kelas')) {
            return view('Assignment.wali-kelas.dashboard', [
                'user' => $user,
                ...$waliKelasDashboardService->overview($user),
            ]);
        }

        if ($user->hasRole('Kepsek')) {
            return view('ReportCard.kepsek.dashboard', [
                'user' => $user,
                'statistics' => $kepsekDashboardService->overview($user),
            ]);
        }

        return view('dashboard');
    }
}
