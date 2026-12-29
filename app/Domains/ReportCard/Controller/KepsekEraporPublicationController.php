<?php

namespace App\Domains\ReportCard\Controller;

use App\Domains\ReportCard\Models\Rapor;
use App\Domains\ReportCard\Services\KepsekEraporPublicationService;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KepsekEraporPublicationController extends Controller
{
    public function index(Request $request, KepsekEraporPublicationService $service): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return view('ReportCard.kepsek.penerbitan.index', [
            'user' => $user,
            'rapors' => $service->candidates($user),
        ]);
    }

    public function store(
        Request $request,
        Rapor $rapor,
        KepsekEraporPublicationService $service
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $service->publish($rapor, $user);

        return to_route('kepsek.report-cards.publications.index')
            ->with('status', 'e-Rapor berhasil diterbitkan untuk Wali Kelas.');
    }
}
