<?php

namespace App\Domains\Assessment\Services;

use App\Domains\Administration\Models\Mapel;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\TahunAjaran;
use App\Domains\Administration\Services\JenjangAccessService;
use App\Domains\Assignment\Models\MapelRombel;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KkmService
{
    public function __construct(private JenjangAccessService $jenjangAccess) {}

    /**
     * @return array{
     *     tahunAjarans: Collection<int, TahunAjaran>,
     *     semesters: Collection<int, Semester>,
     *     rombels: Collection<int, Rombel>,
     *     mapels: Collection<int, Mapel>
     * }
     */
    public function formOptions(User $user): array
    {
        return [
            'tahunAjarans' => $this->jenjangAccess->scopeQuery(
                TahunAjaran::query()->with('sekolah'),
                $user,
                'sekolah'
            )->orderByDesc('tanggal_mulai')->orderByDesc('id')->get(),
            'semesters' => $this->jenjangAccess->scopeQuery(
                Semester::query()->with('tahunAjaran.sekolah'),
                $user,
                'tahunAjaran.sekolah'
            )->orderByDesc('tanggal_mulai')->orderByDesc('id')->get(),
            'rombels' => $this->jenjangAccess->scopeQuery(
                Rombel::query()->with('sekolah'),
                $user,
                'sekolah'
            )->orderBy('nama_rombel')->orderBy('id')->get(),
            'mapels' => $this->jenjangAccess->scopeQuery(
                Mapel::query()->with('kategoriMapel'),
                $user
            )->orderBy('nama_mapel')->orderBy('id')->get(),
        ];
    }

    /**
     * @param  array{tahun_ajaran_id?: int|null, semester_id?: int|null, q?: string|null}  $filters
     */
    public function paginate(array $filters, User $user): LengthAwarePaginator
    {
        $query = $this->jenjangAccess->scopeQuery(
            MapelRombel::query()->with([
                'mapel',
                'rombel.sekolah',
                'semester.tahunAjaran',
            ]),
            $user,
            'rombel.sekolah'
        );

        if (filled($filters['tahun_ajaran_id'] ?? null)) {
            $query->whereHas(
                'semester',
                fn (Builder $semester) => $semester->where(
                    'tahun_ajaran_id',
                    (int) $filters['tahun_ajaran_id']
                )
            );
        }

        if (filled($filters['semester_id'] ?? null)) {
            $query->where('semester_id', (int) $filters['semester_id']);
        }

        if (filled($filters['q'] ?? null)) {
            $search = trim((string) $filters['q']);
            $query->where(function (Builder $mapelRombels) use ($search): void {
                $mapelRombels->whereHas(
                    'mapel',
                    fn (Builder $mapel) => $mapel->where('nama_mapel', 'like', '%'.$search.'%')
                )->orWhereHas(
                    'rombel',
                    fn (Builder $rombel) => $rombel->where('nama_rombel', 'like', '%'.$search.'%')
                );
            });
        }

        return $query->orderByDesc('id')->paginate(15)->withQueryString();
    }

    /**
     * @param  array{mapel_id: int, rombel_id: int, semester_id: int, nilai_kkm: numeric-string|int|float, status_kkm: string}  $attributes
     */
    public function create(array $attributes, User $user): MapelRombel
    {
        $context = $this->resolveContext($attributes, $user);

        return DB::transaction(function () use ($attributes, $context, $user): MapelRombel {
            $this->jenjangAccess->scopeQuery(Mapel::query(), $user)
                ->whereKey($context['mapel']->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $mapelRombel = MapelRombel::query()
                ->where('mapel_id', $context['mapel']->getKey())
                ->where('rombel_id', $context['rombel']->getKey())
                ->where('semester_id', $context['semester']->getKey())
                ->lockForUpdate()
                ->first();

            if ($mapelRombel !== null && $mapelRombel->nilai_kkm !== null) {
                throw ValidationException::withMessages([
                    'mapel_id' => 'KKM untuk mata pelajaran, rombel, dan semester ini sudah tersedia. Ubah data pada daftar KKM.',
                ]);
            }

            $mapelRombel ??= new MapelRombel([
                'mapel_id' => $context['mapel']->getKey(),
                'rombel_id' => $context['rombel']->getKey(),
                'semester_id' => $context['semester']->getKey(),
                'status' => 'nonaktif',
            ]);
            $mapelRombel->nilai_kkm = $attributes['nilai_kkm'];
            $mapelRombel->status_kkm = $attributes['status_kkm'];
            $mapelRombel->save();

            return $mapelRombel;
        });
    }

    /**
     * @param  array{nilai_kkm: numeric-string|int|float, status_kkm: string}  $attributes
     */
    public function update(MapelRombel $mapelRombel, array $attributes, User $user): void
    {
        DB::transaction(function () use ($mapelRombel, $attributes, $user): void {
            $accessibleMapelRombel = $this->accessibleMapelRombel($mapelRombel, $user, true);
            $accessibleMapelRombel->update([
                'nilai_kkm' => $attributes['nilai_kkm'],
                'status_kkm' => $attributes['status_kkm'],
            ]);
        });
    }

    /**
     * @param  array{mapel_id: int, rombel_id: int, semester_id: int}  $attributes
     * @return array{mapel: Mapel, rombel: Rombel, semester: Semester}
     */
    private function resolveContext(array $attributes, User $user): array
    {
        $mapel = $this->jenjangAccess->scopeQuery(
            Mapel::query(),
            $user
        )->whereKey($attributes['mapel_id'])->firstOrFail();

        if ($mapel->status !== 'aktif') {
            throw ValidationException::withMessages([
                'mapel_id' => 'Mata pelajaran nonaktif tidak dapat dipilih untuk KKM baru.',
            ]);
        }

        $rombel = $this->jenjangAccess->scopeQuery(
            Rombel::query()->with('sekolah'),
            $user,
            'sekolah'
        )->whereKey($attributes['rombel_id'])->firstOrFail();

        if ($rombel->status !== 'aktif') {
            throw ValidationException::withMessages([
                'rombel_id' => 'Rombel nonaktif tidak dapat dipilih untuk KKM baru.',
            ]);
        }

        $semester = $this->jenjangAccess->scopeQuery(
            Semester::query()->with('tahunAjaran'),
            $user,
            'tahunAjaran.sekolah'
        )->whereKey($attributes['semester_id'])->firstOrFail();

        if ((int) $rombel->semester_id !== (int) $semester->getKey()) {
            throw ValidationException::withMessages([
                'semester_id' => 'Semester harus sesuai dengan semester rombel yang dipilih.',
            ]);
        }

        if ((int) $rombel->sekolah->jenjang_id !== (int) $mapel->jenjang_id) {
            throw ValidationException::withMessages([
                'mapel_id' => 'Mata pelajaran harus sesuai dengan jenjang rombel yang dipilih.',
            ]);
        }

        if ((int) $semester->tahunAjaran->sekolah_id !== (int) $rombel->sekolah_id) {
            throw ValidationException::withMessages([
                'semester_id' => 'Semester harus berasal dari sekolah rombel yang dipilih.',
            ]);
        }

        return compact('mapel', 'rombel', 'semester');
    }

    private function accessibleMapelRombel(
        MapelRombel $mapelRombel,
        User $user,
        bool $lockForUpdate = false
    ): MapelRombel {
        $query = $this->jenjangAccess->scopeQuery(
            MapelRombel::query()->with(['mapel', 'rombel.sekolah', 'semester']),
            $user,
            'rombel.sekolah'
        )->whereKey($mapelRombel->getKey());

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->firstOrFail();
    }
}
