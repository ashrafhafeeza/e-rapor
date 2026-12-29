<?php

namespace App\Domains\Assignment\Controller;

use App\Domains\Assignment\Models\Mengajar;
use App\Domains\Assignment\Services\PenugasanGuruService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Assignment\StorePenugasanGuruRequest;
use App\Http\Requests\Assignment\UpdateMengajarStatusRequest;
use App\Http\Requests\Assignment\UpdatePenugasanGuruRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenugasanGuruController extends Controller
{
    public function index(Request $request, PenugasanGuruService $service): View
    {
        $filters = $request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', 'exists:tahun_ajaran,id'],
            'semester_id' => ['nullable', 'integer', 'exists:semester,id'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $user = $this->authenticatedUser($request);
        $guruList = $service->availableGurus($user);
        $tahunAjarans = $service->availableTahunAjarans($user);
        $semesters = $service->availableSemesters($user);
        $rombels = $service->availableRombels($user);
        $mapels = $service->availableMapels($user);
        $mengajars = $service->paginate($filters, $user);
        $canCreate = $guruList->isNotEmpty()
            && $tahunAjarans->isNotEmpty()
            && $semesters->isNotEmpty()
            && $rombels->isNotEmpty()
            && $mapels->isNotEmpty();

        foreach ($mengajars as $mengajar) {
            $guruList->push($mengajar->penugasanGuru->guru);
            $rombels->push($mengajar->mapelRombel->rombel);
            $mapels->push($mengajar->mapelRombel->mapel);
        }

        return view('Assignment.penugasan-guru.index', [
            'user' => $user,
            'filters' => $filters,
            'guruList' => $guruList->unique('id')->sortBy('nama')->values(),
            'tahunAjarans' => $tahunAjarans,
            'semesters' => $semesters,
            'rombels' => $rombels->unique('id')->sortBy('nama_rombel')->values(),
            'mapels' => $mapels->unique('id')->sortBy('nama_mapel')->values(),
            'mengajars' => $mengajars,
            'canCreate' => $canCreate,
        ]);
    }

    public function store(
        StorePenugasanGuruRequest $request,
        PenugasanGuruService $service
    ): RedirectResponse {
        $attributes = $request->validated();
        $service->create($attributes, $this->authenticatedUser($request));

        return to_route('penugasan-guru.index', [
            'tahun_ajaran_id' => $attributes['tahun_ajaran_id'],
            'semester_id' => $attributes['semester_id'],
        ])->with('status', 'Penugasan guru mapel berhasil disimpan.');
    }

    public function update(
        UpdatePenugasanGuruRequest $request,
        Mengajar $mengajar,
        PenugasanGuruService $service
    ): RedirectResponse {
        $attributes = $request->validated();
        $service->update($mengajar, $attributes, $this->authenticatedUser($request));

        return to_route('penugasan-guru.index', [
            'tahun_ajaran_id' => $attributes['tahun_ajaran_id'],
            'semester_id' => $attributes['semester_id'],
        ])->with('status', 'Penugasan guru mapel berhasil diperbarui.');
    }

    public function updateStatus(
        UpdateMengajarStatusRequest $request,
        Mengajar $mengajar,
        PenugasanGuruService $service
    ): RedirectResponse {
        $service->updateStatus($mengajar, $request->validated()['status'], $this->authenticatedUser($request));

        return to_route('penugasan-guru.index')->with('status', 'Status penugasan berhasil diperbarui.');
    }

    public function destroy(Request $request, Mengajar $mengajar, PenugasanGuruService $service): RedirectResponse
    {
        if (! $service->delete($mengajar, $this->authenticatedUser($request))) {
            return to_route('penugasan-guru.index')
                ->withErrors(['mengajar' => 'Penugasan tidak dapat dihapus karena sudah digunakan oleh data akademik.']);
        }

        return to_route('penugasan-guru.index')->with('status', 'Penugasan guru mapel berhasil dihapus.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
