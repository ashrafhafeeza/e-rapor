<?php

namespace App\Domains\Assessment\Controller;

use App\Domains\Assessment\Services\KkmService;
use App\Domains\Assignment\Models\MapelRombel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Assessment\StoreKkmRequest;
use App\Http\Requests\Assessment\UpdateKkmRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KkmController extends Controller
{
    public function index(Request $request, KkmService $service): View
    {
        $filters = $request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', 'exists:tahun_ajaran,id'],
            'semester_id' => ['nullable', 'integer', 'exists:semester,id'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $user = $this->authenticatedUser($request);

        return view('Assessment.kkm.index', [
            'user' => $user,
            'filters' => $filters,
            'options' => $service->formOptions($user),
            'mapelRombels' => $service->paginate($filters, $user),
        ]);
    }

    public function store(StoreKkmRequest $request, KkmService $service): RedirectResponse
    {
        $attributes = $request->validated();
        $service->create($attributes, $this->authenticatedUser($request));

        return to_route('kkm.index', ['semester_id' => $attributes['semester_id']])
            ->with('status', 'KKM berhasil disimpan.');
    }

    public function update(
        UpdateKkmRequest $request,
        MapelRombel $mapelRombel,
        KkmService $service
    ): RedirectResponse {
        $service->update($mapelRombel, $request->validated(), $this->authenticatedUser($request));

        return to_route('kkm.index')
            ->with('status', 'KKM berhasil diperbarui.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
