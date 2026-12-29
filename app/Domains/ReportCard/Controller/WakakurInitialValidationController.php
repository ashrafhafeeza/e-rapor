<?php

namespace App\Domains\ReportCard\Controller;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\ReportCard\Services\WakakurInitialValidationService;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WakakurInitialValidationController extends Controller
{
    public function index(Request $request, WakakurInitialValidationService $service): View
    {
        $user = $this->authenticatedUser($request);

        return view('ReportCard.validasi-awal.index', [
            'user' => $user,
            ...$service->candidates($user),
        ]);
    }

    public function store(
        Request $request,
        AnggotaRombel $anggotaRombel,
        WakakurInitialValidationService $service
    ): RedirectResponse {
        $signer = $this->authenticatedUser($request);
        $signature = $service->validateInitial(
            $anggotaRombel,
            $signer
        );

        return back()
            ->with('status', 'Validasi Awal berhasil diterbitkan.')
            ->with('verifyUrl', $service->verificationUrl($signature))
            ->with('signatureInfo', [
                'signer_name' => $signer->nama,
                'signer_role' => $signature->signer_role,
                'signed_at' => $signature->signed_at->copy()->setTimezone('Asia/Jakarta')->format('d-m-Y H:i:s'),
            ]);
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
