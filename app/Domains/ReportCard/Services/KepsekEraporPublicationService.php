<?php

namespace App\Domains\ReportCard\Services;

use App\Domains\ReportCard\Models\Rapor;
use App\Domains\ReportCard\Models\RaporPenerbitanErapor;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KepsekEraporPublicationService
{
    public function __construct(
        private KepsekRaporScope $raporScope,
        private WakakurInitialValidationService $initialValidation,
        private WaliKelasReportCardSignatureService $waliSignature
    ) {}

    /**
     * @return LengthAwarePaginator<int, Rapor>
     */
    public function candidates(User $kepalaSekolah): LengthAwarePaginator
    {
        return $this->raporScope->query($kepalaSekolah)
            ->where('rapor.status', 'verified_by_wakakur')
            ->whereNotNull('rapor.content_hash')
            ->whereHas('signaturesAwal', fn (Builder $signature) => $signature->whereNull('revoked_at'))
            ->whereHas('signaturesWali', fn (Builder $signature) => $signature
                ->whereNull('revoked_at')
                ->whereColumn('rapor_signature_wali.content_hash', 'rapor.content_hash'))
            ->whereHas('persetujuanKepsek', fn (Builder $approval) => $approval
                ->whereNull('revoked_at')
                ->whereColumn('rapor_persetujuan_kepsek.content_hash', 'rapor.content_hash'))
            ->with([
                'anggotaRombel.siswa',
                'anggotaRombel.rombel.kelas',
                'anggotaRombel.rombel.sekolah',
                'semester.tahunAjaran',
                'signaturesWali' => fn (HasMany $signatures) => $signatures
                    ->whereNull('revoked_at')
                    ->with('signer')
                    ->orderByDesc('id'),
                'persetujuanKepsek' => fn (HasMany $approvals) => $approvals
                    ->whereNull('revoked_at')
                    ->with(['approver', 'penerbitanErapor.publisher'])
                    ->orderByDesc('id'),
            ])
            ->orderBy('rapor.semester_id')
            ->orderBy('rapor.id')
            ->paginate(15)
            ->withQueryString();
    }

    public function publish(Rapor $rapor, User $publisher): RaporPenerbitanErapor
    {
        abort_unless(
            $publisher->hasRole('Kepsek') && $publisher->can('report-cards.validate'),
            403
        );

        return DB::transaction(function () use ($rapor, $publisher): RaporPenerbitanErapor {
            $lockedRapor = $this->raporScope->query($publisher)
                ->whereKey($rapor->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $lockedRapor->status !== 'verified_by_wakakur'
                || $lockedRapor->content_hash === null
            ) {
                throw ValidationException::withMessages([
                    'rapor' => 'Rapor harus memiliki Validasi Awal Wakakur yang masih berlaku.',
                ]);
            }

            $signature = $lockedRapor->signaturesAwal()
                ->whereNull('revoked_at')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($signature === null || $this->initialValidation->verifyToken($signature->token) === null) {
                throw ValidationException::withMessages([
                    'rapor' => 'Validasi Awal Wakakur sudah tidak berlaku. Periksa kembali data rapor.',
                ]);
            }

            $waliSignature = $lockedRapor->signaturesWali()
                ->whereNull('revoked_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (
                $waliSignature === null
                || ! hash_equals($lockedRapor->content_hash, $waliSignature->content_hash)
                || $this->waliSignature->verifyToken($waliSignature->token) === null
            ) {
                throw ValidationException::withMessages([
                    'rapor' => 'QR Wali Kelas harus valid sebelum e-Rapor diterbitkan.',
                ]);
            }

            $approval = $lockedRapor->persetujuanKepsek()
                ->whereNull('revoked_at')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if (
                $approval === null
                || ! hash_equals($lockedRapor->content_hash, $approval->content_hash)
            ) {
                throw ValidationException::withMessages([
                    'rapor' => 'Rapor harus menerima Validasi Akhir yang masih sesuai dengan datanya.',
                ]);
            }

            if ($approval->penerbitanErapor()->exists()) {
                throw ValidationException::withMessages([
                    'rapor' => 'e-Rapor untuk persetujuan ini sudah diterbitkan.',
                ]);
            }

            return RaporPenerbitanErapor::query()->create([
                'persetujuan_kepsek_id' => $approval->getKey(),
                'publisher_id' => $publisher->getKey(),
                'published_at' => now(),
            ]);
        }, attempts: 3);
    }
}
