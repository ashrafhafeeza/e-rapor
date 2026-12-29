<?php

namespace App\Domains\ReportCard\Services;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Assignment\Services\WaliKelasRombelScope;
use App\Domains\ReportCard\Models\Rapor;
use App\Domains\ReportCard\Models\RaporSignatureWali;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WaliKelasReportCardSignatureService
{
    public function __construct(
        private WaliKelasRombelScope $rombelScope,
        private WakakurInitialValidationService $initialValidation
    ) {}

    public function sign(AnggotaRombel $member, User $signer): RaporSignatureWali
    {
        $this->authorizeSigner($signer);

        return DB::transaction(function () use ($member, $signer): RaporSignatureWali {
            $lockedMember = AnggotaRombel::query()
                ->whereKey($member->getKey())
                ->where('status', 'aktif')
                ->whereHas('siswa', fn (Builder $student) => $student->where('status', 'aktif'))
                ->lockForUpdate()
                ->firstOrFail();
            $this->rombelScope->query($signer)
                ->whereKey($lockedMember->rombel_id)
                ->firstOrFail();
            $lockedMember->load('rombel.semester');

            $rapor = Rapor::query()
                ->where('anggota_rombel_id', $lockedMember->getKey())
                ->where('semester_id', $lockedMember->rombel->semester_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($rapor->status !== 'verified_by_wakakur' || $rapor->content_hash === null) {
                throw ValidationException::withMessages([
                    'rapor' => 'Validasi Awal Wakakur harus selesai sebelum Wali Kelas menandatangani e-Rapor.',
                ]);
            }

            $initialSignature = $rapor->signaturesAwal()
                ->whereNull('revoked_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (
                $initialSignature === null
                || $this->initialValidation->verifyToken($initialSignature->token) === null
            ) {
                throw ValidationException::withMessages([
                    'rapor' => 'Validasi Awal Wakakur sudah tidak berlaku. Periksa kembali data rapor.',
                ]);
            }

            $existingSignature = $rapor->signaturesWali()
                ->whereNull('revoked_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($existingSignature !== null) {
                if (
                    hash_equals($existingSignature->content_hash, $rapor->content_hash)
                    && $this->verifyToken($existingSignature->token) !== null
                ) {
                    return $existingSignature;
                }

                $existingSignature->update([
                    'revoked_at' => now(),
                    'revocation_reason' => 'Data rapor berubah sebelum QR Wali Kelas diterbitkan ulang.',
                ]);
            }

            $signature = new RaporSignatureWali([
                'rapor_id' => $rapor->getKey(),
                'token' => Str::random(64),
                'signer_id' => $signer->getKey(),
                'signer_role' => 'Wali Kelas',
                'content_hash' => $rapor->content_hash,
                'signed_at' => now(),
            ]);
            $signature->signature = $this->signatureValue($signature);
            $signature->save();

            return $signature;
        }, attempts: 3);
    }

    public function verifyToken(string $token): ?RaporSignatureWali
    {
        $candidate = RaporSignatureWali::query()
            ->with('rapor')
            ->where('token', $token)
            ->first();

        if (
            $candidate === null
            || $candidate->rapor === null
            || $candidate->revoked_at !== null
            || $candidate->signature === null
            || $candidate->rapor->status !== 'verified_by_wakakur'
            || $candidate->rapor->content_hash === null
            || ! hash_equals($candidate->content_hash, $candidate->rapor->content_hash)
            || ! hash_equals($candidate->signature, $this->signatureValue($candidate))
        ) {
            return null;
        }

        $initialSignature = $candidate->rapor->signaturesAwal()
            ->whereNull('revoked_at')
            ->latest('id')
            ->first();

        if (
            $initialSignature === null
            || $this->initialValidation->verifyToken($initialSignature->token) === null
        ) {
            return null;
        }

        return $candidate->load([
            'signer.guru',
            'rapor.semester',
            'rapor.anggotaRombel.siswa',
            'rapor.persetujuanKepsek' => fn (HasMany $approvals) => $approvals
                ->whereNull('revoked_at')
                ->with('approver')
                ->orderByDesc('id'),
        ]);
    }

    private function signatureValue(RaporSignatureWali $signature): string
    {
        $payload = json_encode([
            'token' => $signature->token,
            'rapor_id' => (int) $signature->rapor_id,
            'content_hash' => $signature->content_hash,
            'signer_id' => (int) $signature->signer_id,
            'signer_role' => $signature->signer_role,
            'signed_at' => $signature->signed_at->getTimestamp(),
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return hash_hmac('sha256', $payload, (string) config('app.key'));
    }

    private function authorizeSigner(User $signer): void
    {
        abort_unless(
            $signer->hasRole('Wali Kelas') && $signer->can('student-records.create'),
            403
        );
    }
}
