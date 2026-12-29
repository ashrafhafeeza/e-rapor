<?php

namespace App\Domains\ReportCard\Services;

use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\UserJabatan;
use App\Domains\Administration\Services\JenjangAccessService;
use App\Domains\Administration\Services\PublicImageStorageService;
use App\Domains\ReportCard\Models\PengaturanRapor;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

class PengaturanRaporService
{
    public function __construct(
        private JenjangAccessService $jenjangAccess,
        private PublicImageStorageService $images
    ) {}

    /**
     * @return Collection<int, Sekolah>
     */
    public function schools(User $user): Collection
    {
        $schools = $this->jenjangAccess->scopeQuery(
            Sekolah::query()->with([
                'jenjang',
                'pengaturanRapor',
                'userJabatans.jabatan',
                'userJabatans.user.guru',
            ]),
            $user
        )->orderBy('nama_sekolah')->orderBy('id')->get();

        foreach ($schools as $school) {
            $principal = $this->principalForSchool($school);
            $school->setAttribute('kepsek_name', $principal['nama']);
            $school->setAttribute('kepsek_nip', $principal['nip']);
        }

        return $schools;
    }

    /**
     * @param  array{
     *     nama_kepala_sekolah: string,
     *     nip_kepala_sekolah?: string|null,
     *     tempat_terbit: string,
     *     tanggal_terbit: string,
     *     logo_rapor?: UploadedFile|null
     * }  $attributes
     */
    public function update(Sekolah $sekolah, array $attributes, User $user): PengaturanRapor
    {
        $this->jenjangAccess->assertSchool($user, (int) $sekolah->getKey());

        $logo = $attributes['logo_rapor'] ?? null;
        unset($attributes['logo_rapor']);

        $newLogoPath = $logo instanceof UploadedFile
            ? $this->images->store($logo, 'pengaturan-rapor')
            : null;

        try {
            [$settings, $oldLogoPath] = DB::transaction(function () use (
                $sekolah,
                $attributes,
                $newLogoPath
            ): array {
                $lockedSchool = Sekolah::query()
                    ->whereKey($sekolah->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();
                $settings = PengaturanRapor::query()->firstOrNew([
                    'sekolah_id' => $lockedSchool->getKey(),
                ]);
                $oldLogoPath = $settings->logo_rapor;
                $principal = $this->principalForSchool($lockedSchool);

                if ($principal['nama'] !== null) {
                    $attributes['nama_kepala_sekolah'] = $principal['nama'];
                }
                if ($principal['nip'] !== null) {
                    $attributes['nip_kepala_sekolah'] = $principal['nip'];
                }

                $settings->fill($attributes);

                if ($newLogoPath !== null) {
                    $settings->logo_rapor = $newLogoPath;
                }

                $settings->save();

                return [$settings, $oldLogoPath];
            });
        } catch (Throwable $exception) {
            if ($newLogoPath !== null) {
                $this->images->delete($newLogoPath);
            }

            throw $exception;
        }

        if ($newLogoPath !== null && $oldLogoPath !== null && $oldLogoPath !== $newLogoPath) {
            $this->images->delete($oldLogoPath);
        }

        return $settings->refresh();
    }

    /**
     * @return array{nama: ?string, nip: ?string}
     */
    public function principalForSchool(Sekolah $school): array
    {
        $assignment = UserJabatan::query()
            ->with(['user.guru', 'jabatan'])
            ->where('sekolah_id', $school->getKey())
            ->where('status', 'aktif')
            ->whereHas('jabatan', fn ($query) => $query
                ->where('nama_jabatan', 'Kepala Sekolah'))
            ->whereHas('user.roles', fn ($query) => $query
                ->where('name', 'Kepsek'))
            ->latest('id')
            ->first();

        $guru = $assignment?->user?->guru;
        if ($guru === null) {
            return ['nama' => null, 'nip' => null];
        }

        $nameParts = array_filter([
            $guru->gelar_depan,
            $guru->nama,
            $guru->gelar_belakang,
        ], fn (?string $value): bool => filled($value));

        return [
            'nama' => implode(' ', $nameParts),
            'nip' => $guru->nip,
        ];
    }
}
