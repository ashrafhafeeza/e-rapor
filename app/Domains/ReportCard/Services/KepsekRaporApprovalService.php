<?php

namespace App\Domains\ReportCard\Services;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\ReportCard\Models\Rapor;
use App\Domains\ReportCard\Models\RaporPersetujuanKepsek;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class KepsekRaporApprovalService
{
    public function __construct(
        private WakakurInitialValidationService $initialValidation,
        private WaliKelasReportCardSignatureService $waliSignature,
        private KepsekRaporScope $raporScope
    ) {}

    /**
     * @return LengthAwarePaginator<int, Rapor>
     */
    public function candidates(User $approver): LengthAwarePaginator
    {
        $this->authorizeApprover($approver);

        return $this->raporScope->query($approver)
            ->with([
                'anggotaRombel.siswa',
                'anggotaRombel.rombel.kelas',
                'anggotaRombel.rombel.sekolah',
                'semester.tahunAjaran',
                'signaturesAwal' => fn (HasMany $query) => $query
                    ->whereNull('revoked_at')
                    ->with('signer')
                    ->orderByDesc('id'),
                'signaturesWali' => fn (HasMany $query) => $query
                    ->whereNull('revoked_at')
                    ->with('signer')
                    ->orderByDesc('id'),
            ])
            ->where('rapor.status', 'verified_by_wakakur')
            ->whereNotNull('rapor.content_hash')
            ->whereHas('signaturesAwal', fn (Builder $signature) => $signature->whereNull('revoked_at'))
            ->whereHas('signaturesWali', fn (Builder $signature) => $signature
                ->whereNull('revoked_at')
                ->whereColumn('rapor_signature_wali.content_hash', 'rapor.content_hash'))
            ->whereDoesntHave(
                'persetujuanKepsek',
                fn (Builder $approval) => $approval->whereNull('revoked_at')
            )
            ->orderBy('rapor.semester_id')
            ->orderBy('rapor.id')
            ->paginate(15)
            ->withQueryString();
    }

    public function approve(Rapor $rapor, User $approver): RaporPersetujuanKepsek
    {
        $this->authorizeApprover($approver);

        $result = DB::transaction(function () use ($rapor, $approver): array {
            $memberId = $this->raporScope->query($approver)
                ->whereKey($rapor->getKey())
                ->value('anggota_rombel_id');
            abort_unless($memberId !== null, 404);

            AnggotaRombel::query()
                ->whereKey($memberId)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedRapor = Rapor::query()
                ->whereKey($rapor->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->raporScope->query($approver)
                ->whereKey($lockedRapor->getKey())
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

            if ($signature === null) {
                return [
                    'approval' => null,
                    'error' => 'Validasi Awal Wakakur sudah tidak berlaku. Periksa kembali data rapor.',
                ];
            }

            if ($this->initialValidation->verifyToken($signature->token) === null) {
                return [
                    'approval' => null,
                    'error' => 'Validasi Awal Wakakur sudah tidak berlaku. Periksa kembali data rapor.',
                ];
            }

            $waliSignature = $lockedRapor->signaturesWali()
                ->whereNull('revoked_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (
                $waliSignature === null
                || ! hash_equals($waliSignature->content_hash, $lockedRapor->content_hash)
                || $this->waliSignature->verifyToken($waliSignature->token) === null
            ) {
                return [
                    'approval' => null,
                    'error' => 'Wali Kelas harus menerbitkan QR e-Rapor yang masih sesuai dengan data sebelum approval Kepsek.',
                ];
            }

            $lockedRapor->refresh();

            if (
                $lockedRapor->status !== 'verified_by_wakakur'
                || $lockedRapor->content_hash === null
            ) {
                return [
                    'approval' => null,
                    'error' => 'Validasi Awal Wakakur sudah tidak berlaku. Periksa kembali data rapor.',
                ];
            }

            $activeApproval = $lockedRapor->persetujuanKepsek()
                ->whereNull('revoked_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (
                $activeApproval !== null
                && hash_equals($activeApproval->content_hash, $lockedRapor->content_hash)
            ) {
                throw ValidationException::withMessages([
                    'rapor' => 'Rapor ini sudah disetujui Kepala Sekolah.',
                ]);
            }

            $activeApproval?->update([
                'revoked_at' => now(),
                'revocation_reason' => 'Hash rapor tidak lagi cocok saat persetujuan ulang.',
            ]);

            return [
                'approval' => tap(RaporPersetujuanKepsek::query()->create([
                    'rapor_id' => $lockedRapor->getKey(),
                    'approver_id' => $approver->getKey(),
                    'approver_role' => 'Kepala Sekolah',
                    'token' => Str::random(64),
                    'content_hash' => $lockedRapor->content_hash,
                    'approved_at' => now(),
                ]), function (RaporPersetujuanKepsek $approval): void {
                    $approval->signature = $this->signatureValue($approval);
                    $approval->save();
                }),
                'error' => null,
            ];
        }, attempts: 3);

        if ($result['error'] !== null) {
            throw ValidationException::withMessages(['rapor' => $result['error']]);
        }

        return $result['approval'];
    }

    public function verifyToken(string $token): ?RaporPersetujuanKepsek
    {
        $approval = RaporPersetujuanKepsek::query()
            ->with([
                'approver',
                'rapor.semester',
                'rapor.anggotaRombel.siswa',
            ])
            ->where('token', $token)
            ->first();

        if (
            $approval === null
            || $approval->revoked_at !== null
            || $approval->signature === null
            || $approval->rapor === null
            || $approval->rapor->content_hash === null
            || ! hash_equals($approval->content_hash, $approval->rapor->content_hash)
            || ! hash_equals($approval->signature, $this->signatureValue($approval))
        ) {
            return null;
        }

        return $approval;
    }

    public function ensureQrSignature(RaporPersetujuanKepsek $approval): RaporPersetujuanKepsek
    {
        if ($approval->token !== null && $approval->signature !== null) {
            return $approval;
        }

        if ($approval->token === null) {
            $approval->token = Str::random(64);
        }
        $approval->signature = $this->signatureValue($approval);
        $approval->save();

        return $approval;
    }

    public function assertQrApprovalAccessibleToKepsek(
        RaporPersetujuanKepsek $approval,
        User $user
    ): void {
        $this->authorizeApprover($user);
        $schoolId = $approval->rapor?->anggotaRombel?->rombel?->sekolah_id;
        abort_unless($schoolId !== null, 404);

        $verifiedApproval = $this->verifyToken((string) $approval->token);
        abort_unless(
            $verifiedApproval !== null
                && (int) $verifiedApproval->getKey() === (int) $approval->getKey(),
            404
        );
        $this->raporScope->query($user)
            ->whereKey($approval->rapor_id)
            ->firstOrFail();
    }

    public function verificationUrl(RaporPersetujuanKepsek $approval): string
    {
        return URL::signedRoute(
            'report-card-final-approvals.verify',
            ['token' => $approval->token]
        );
    }

    private function signatureValue(RaporPersetujuanKepsek $approval): string
    {
        $payload = json_encode([
            'token' => $approval->token,
            'rapor_id' => (int) $approval->rapor_id,
            'content_hash' => $approval->content_hash,
            'approver_id' => (int) $approval->approver_id,
            'approver_role' => $approval->approver_role,
            'approved_at' => $approval->approved_at->getTimestamp(),
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return hash_hmac('sha256', $payload, (string) config('app.key'));
    }

    private function authorizeApprover(User $approver): void
    {
        abort_unless(
            $approver->hasRole('Kepsek') && $approver->can('report-cards.validate'),
            403
        );
    }
}
