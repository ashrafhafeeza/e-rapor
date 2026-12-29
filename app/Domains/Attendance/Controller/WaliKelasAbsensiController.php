<?php

namespace App\Domains\Attendance\Controller;

use App\Domains\Attendance\Services\WaliKelasAbsensiService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\StoreAbsensiRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WaliKelasAbsensiController extends Controller
{
    public function index(Request $request, WaliKelasAbsensiService $service): View
    {
        $filters = $request->validate([
            'rombel_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $user = $this->waliKelasUser($request);

        return view('Attendance.absensi.index', [
            'user' => $user,
            'filters' => $filters,
            ...$service->formData(
                $user,
                isset($filters['rombel_id']) ? (int) $filters['rombel_id'] : null
            ),
        ]);
    }

    public function store(StoreAbsensiRequest $request, WaliKelasAbsensiService $service): RedirectResponse
    {
        $attributes = $request->validated();
        $user = $this->waliKelasUser($request);
        $rombelId = (int) $attributes['rombel_id'];

        $service->save($user, $rombelId, $attributes['absensi']);

        return to_route('wali-kelas.absensi.index', ['rombel_id' => $rombelId])
            ->with('status', 'Rekap absensi berhasil disimpan.');
    }

    private function waliKelasUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasRole('Wali Kelas'), 403);

        return $user;
    }
}
