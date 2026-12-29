<?php

namespace App\Domains\ReportCard\Controller;

use App\Domains\ReportCard\Models\Rapor;
use App\Domains\ReportCard\Services\KepsekReportCardDashboardService;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KepsekReportCardController extends Controller
{
    public function index(Request $request, KepsekReportCardDashboardService $service): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return view('ReportCard.kepsek.rapor.index', [
            'user' => $user,
            'rapors' => $service->reports($user),
        ]);
    }

    public function show(
        Request $request,
        Rapor $rapor,
        KepsekReportCardDashboardService $service
    ): View {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return view('ReportCard.kepsek.rapor.show', [
            'user' => $user,
            ...$service->detail($user, $rapor),
        ]);
    }
}
