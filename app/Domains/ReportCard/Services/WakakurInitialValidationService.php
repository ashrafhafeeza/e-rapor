<?php

namespace App\Domains\ReportCard\Services;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Administration\Services\JenjangAccessService;
use App\Domains\ReportCard\Models\Rapor;
use App\Domains\ReportCard\Models\RaporPersetujuanKepsek;
use App\Domains\ReportCard\Models\RaporSignatureAwal;
use App\Domains\ReportCard\Models\RaporSignatureWali;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WakakurInitialValidationService
{
    public function __construct(
        private JenjangAccessService $jenjangAccess,
        private ReportCardSnapshotBuilder $snapshotBuilder,
        private ReportCardCompletenessPolicy $completenessPolicy
    ) {}

    /**
     * @return array{
     *     members: LengthAwarePaginator<int, AnggotaRombel>,
     *     rows: list<array{
     *         member: AnggotaRombel,
     *         rapor: ?Rapor,
     *         signature: ?RaporSignatureAwal,
     *         issues: list<string>
     *     }>
     * }
     */
    public function candidates(User $user): array
    {
        $this->authorizeWakakur($user);
        $jenjangId = $this->jenjangAccess->assignedJenjangId($user);
        $members = AnggotaRombel::query()
            ->with([
                'siswa',
                'rombel.kelas.jenjang',
                'rombel.sekolah',
                'rombel.semester.tahunAjaran',
            ])
            ->where('status', 'aktif')
            ->whereHas('siswa', fn (Builder $query) => $query->where('status', 'aktif'))
            ->whereHas('rombel', fn (Builder $query) => $query
                ->where('status', 'aktif')
                ->whereHas('semester', fn (Builder $semester) => $semester->where('status', 'aktif'))
                ->whereHas('sekolah', fn (Builder $school) => $school->where('jenjang_id', $jenjangId)))
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        $reports = Rapor::query()
            ->with(['signaturesAwal' => fn (HasMany $query) => $query
                ->whereNull('revoked_at')
                ->with('signer')
                ->orderByDesc('id')])
            ->whereIn('anggota_rombel_id', $members->getCollection()->modelKeys())
            ->whereIn(
                'semester_id',
                $members->getCollection()->map(fn (AnggotaRombel $member): int => (int) $member->rombel->semester_id)
            )
            ->get()
            ->keyBy(fn (Rapor $rapor): string => $this->reportKey(
                (int) $rapor->anggota_rombel_id,
                (int) $rapor->semester_id
            ));

        $rows = $members->getCollection()
            ->map(function (AnggotaRombel $member) use ($reports): array {
                $semesterId = (int) $member->rombel->semester_id;
                $rapor = $reports->get($this->reportKey((int) $member->getKey(), $semesterId));
                $snapshot = $this->snapshotBuilder->build($member, $rapor);

                return [
                    'member' => $member,
                    'rapor' => $rapor,
                    'signature' => $rapor?->signaturesAwal->first(),
                    'issues' => $this->completenessPolicy->missingRequirements($snapshot),
                ];
            })
            ->values()
            ->all();

        return compact('members', 'rows');
    }

    public function validateInitial(AnggotaRombel $member, User $signer): RaporSignatureAwal
    {
        $this->authorizeWakakur($signer);

        return DB::transaction(function () use ($member, $signer): RaporSignatureAwal {
            $lockedMember = AnggotaRombel::query()
                ->whereKey($member->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $lockedMember->load('rombel.sekolah', 'rombel.semester');
            $this->jenjangAccess->assertSchool($signer, (int) $lockedMember->rombel->sekolah_id);

            if (
                $lockedMember->rombel->status !== 'aktif'
                || $lockedMember->rombel->semester->status !== 'aktif'
            ) {
                throw ValidationException::withMessages([
                    'rapor' => 'Rombel dan semester harus berstatus aktif untuk Validasi Awal.',
                ]);
            }

            $semesterId = (int) $lockedMember->rombel->semester_id;
            $rapor = Rapor::query()
                ->where('anggota_rombel_id', $lockedMember->getKey())
                ->where('semester_id', $semesterId)
                ->lockForUpdate()
                ->first();

            if ($rapor?->status === 'verified_by_wakakur') {
                throw ValidationException::withMessages([
                    'rapor' => 'Rapor siswa ini sudah menerima Validasi Awal.',
                ]);
            }

            $snapshot = $this->snapshotBuilder->build($lockedMember, $rapor);
            $issues = $this->completenessPolicy->missingRequirements($snapshot);

            if ($issues !== []) {
                throw ValidationException::withMessages(['rapor' => $issues]);
            }

            $rapor ??= new Rapor([
                'anggota_rombel_id' => $lockedMember->getKey(),
                'semester_id' => $semesterId,
            ]);
            $rapor->status = 'verified_by_wakakur';
            $rapor->content_hash = $this->contentHash($snapshot);
            $rapor->save();

            $token = Str::random(64);
            $signature = new RaporSignatureAwal([
                'rapor_id' => $rapor->getKey(),
                'token' => $token,
                'signer_id' => $signer->getKey(),
                'signer_role' => 'Waka Kurikulum',
                'signed_at' => now(),
            ]);
            $signature->signature = $this->signatureValue($signature, $rapor->content_hash);
            $signature->save();

            return $signature;
        }, attempts: 3);
    }

    public function verifyToken(string $token): ?RaporSignatureAwal
    {
        $candidate = RaporSignatureAwal::query()
            ->with('rapor')
            ->where('token', $token)
            ->first();

        if ($candidate === null || $candidate->rapor === null) {
            return null;
        }

        return DB::transaction(function () use ($candidate): ?RaporSignatureAwal {
            $memberId = (int) $candidate->rapor->anggota_rombel_id;
            $semesterId = (int) $candidate->rapor->semester_id;
            $member = AnggotaRombel::query()
                ->whereKey($memberId)
                ->lockForUpdate()
                ->first();
            $rapor = Rapor::query()
                ->whereKey($candidate->rapor_id)
                ->lockForUpdate()
                ->first();
            $signature = RaporSignatureAwal::query()
                ->whereKey($candidate->getKey())
                ->lockForUpdate()
                ->first();

            if (
                $member === null
                || $rapor === null
                || $signature === null
                || $signature->revoked_at !== null
                || $rapor->status !== 'verified_by_wakakur'
                || $rapor->content_hash === null
                || ! hash_equals(
                    $signature->signature,
                    $this->signatureValue($signature, $rapor->content_hash)
                )
            ) {
                return null;
            }

            $snapshot = $this->snapshotBuilder->build($member, $rapor);
            $currentHash = $this->contentHash($snapshot);

            if (! hash_equals($rapor->content_hash, $currentHash)) {
                $this->revokeLocked(
                    $rapor,
                    $signature,
                    'Data rapor berubah setelah Validasi Awal.'
                );

                return null;
            }

            return $signature->load([
                'signer',
                'rapor.semester',
                'rapor.anggotaRombel.siswa',
                'rapor.persetujuanKepsek' => fn (HasMany $approvals) => $approvals
                    ->whereNull('revoked_at')
                    ->with('approver')
                    ->orderByDesc('id'),
            ]);
        }, attempts: 3);
    }

    public function verificationUrl(RaporSignatureAwal $signature): string
    {
        return URL::signedRoute(
            'report-card-signatures.verify',
            ['token' => $signature->token]
        );
    }

    public function revokeForGradeChange(int $memberId, int $semesterId): void
    {
        $this->revokeForReportContentChange(
            $memberId,
            $semesterId,
            'Nilai siswa berubah setelah Validasi Awal.'
        );
    }

    public function revokeForWaliContentChange(int $memberId, int $semesterId): void
    {
        $this->revokeForReportContentChange(
            $memberId,
            $semesterId,
            'Sikap atau catatan Wali Kelas berubah setelah Validasi Awal.'
        );
    }

    private function revokeForReportContentChange(
        int $memberId,
        int $semesterId,
        string $reason
    ): void {
        DB::transaction(function () use ($memberId, $semesterId, $reason): void {
            AnggotaRombel::query()
                ->whereKey($memberId)
                ->lockForUpdate()
                ->first();

            $rapor = Rapor::query()
                ->where('anggota_rombel_id', $memberId)
                ->where('semester_id', $semesterId)
                ->lockForUpdate()
                ->first();

            if ($rapor === null) {
                return;
            }

            $this->revokeApprovalsLocked($rapor, $reason);

            if ($rapor->status !== 'verified_by_wakakur') {
                return;
            }

            $signature = $rapor->signaturesAwal()
                ->whereNull('revoked_at')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($signature !== null) {
                $this->revokeLocked($rapor, $signature, $reason);
            }
        }, attempts: 3);
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function contentHash(array $snapshot): string
    {
        return hash('sha256', json_encode(
            $snapshot,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR
        ));
    }

    private function signatureValue(RaporSignatureAwal $signature, string $contentHash): string
    {
        $payload = json_encode([
            'token' => $signature->token,
            'rapor_id' => (int) $signature->rapor_id,
            'content_hash' => $contentHash,
            'signer_id' => (int) $signature->signer_id,
            'signer_role' => $signature->signer_role,
            'signed_at' => $signature->signed_at->getTimestamp(),
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return hash_hmac('sha256', $payload, (string) config('app.key'));
    }

    private function revokeLocked(Rapor $rapor, RaporSignatureAwal $signature, string $reason): void
    {
        $signature->update([
            'revoked_at' => now(),
            'revocation_reason' => $reason,
        ]);
        $this->revokeApprovalsLocked($rapor, $reason);
        $rapor->update(['status' => 'initial_validation_revoked']);
    }

    private function revokeApprovalsLocked(Rapor $rapor, string $reason): void
    {
        RaporSignatureWali::query()
            ->where('rapor_id', $rapor->getKey())
            ->whereNull('revoked_at')
            ->update([
                'revoked_at' => now(),
                'revocation_reason' => $reason,
                'updated_at' => now(),
            ]);

        RaporPersetujuanKepsek::query()
            ->where('rapor_id', $rapor->getKey())
            ->whereNull('revoked_at')
            ->update([
                'revoked_at' => now(),
                'revocation_reason' => $reason,
                'updated_at' => now(),
            ]);
    }

    private function authorizeWakakur(User $user): void
    {
        abort_unless($user->hasRole('Waka Kurikulum'), 403);
    }

    private function reportKey(int $memberId, int $semesterId): string
    {
        return $memberId.':'.$semesterId;
    }
}
