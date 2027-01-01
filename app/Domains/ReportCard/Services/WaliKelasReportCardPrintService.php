<?php

namespace App\Domains\ReportCard\Services;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Administration\Models\Mapel;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Assessment\Models\KomponenPenilaian;
use App\Domains\Assessment\Models\Nilai;
use App\Domains\Assessment\Services\GradeCalculator;
use App\Domains\Assignment\Services\WaliKelasRombelScope;
use App\Domains\ReportCard\Models\NilaiEkstrakurikuler;
use App\Domains\ReportCard\Models\Rapor;
use App\Domains\ReportCard\Models\RaporPersetujuanKepsek;
use App\Domains\ReportCard\Models\RaporSignatureWali;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class WaliKelasReportCardPrintService
{
    public function __construct(
        private WaliKelasRombelScope $rombelScope,
        private ReportCardSnapshotBuilder $snapshotBuilder,
        private WakakurInitialValidationService $initialValidation,
        private WaliKelasReportCardSignatureService $waliSignatureService,
        private KepsekRaporApprovalService $finalApproval,
        private GradeCalculator $gradeCalculator
    ) {}

    /**
     * @return array{
     *     rombels: Collection<int, Rombel>,
     *     selectedRombel: ?Rombel,
     *     members: ?LengthAwarePaginator,
     *     rows: list<array{member: AnggotaRombel, rapor: ?Rapor, ready: bool, canSign: bool, status: string, waliSignature: ?RaporSignatureWali, approval: ?RaporPersetujuanKepsek}>
     * }
     */
    public function indexData(User $user, ?int $rombelId = null, bool $isEReport = false): array
    {
        $this->authorizeWali($user);

        $rombels = $this->rombelScope->query($user)
            ->with(['kelas', 'semester.tahunAjaran'])
            ->orderBy('kelas_id')
            ->orderBy('nama_rombel')
            ->get();
        $selectedRombel = $rombelId === null
            ? $rombels->first()
            : $this->rombelScope->query($user)
                ->with(['kelas', 'semester.tahunAjaran'])
                ->whereKey($rombelId)
                ->firstOrFail();
        $members = $selectedRombel === null
            ? null
            : AnggotaRombel::query()
                ->with('siswa')
                ->where('rombel_id', $selectedRombel->getKey())
                ->where('status', 'aktif')
                ->whereHas('siswa', fn (Builder $student) => $student->where('status', 'aktif'))
                ->orderBy('id')
                ->paginate(20)
                ->withQueryString();
        $rapors = $members === null
            ? new Collection
            : Rapor::query()
                ->with([
                    'signaturesAwal' => fn (HasMany $query) => $query
                        ->whereNull('revoked_at')
                        ->orderByDesc('id'),
                    'signaturesWali' => fn (HasMany $query) => $query
                        ->whereNull('revoked_at')
                        ->with('signer')
                        ->orderByDesc('id'),
                    'persetujuanKepsek' => fn (HasMany $query) => $query
                        ->whereNull('revoked_at')
                        ->with($isEReport ? ['approver', 'penerbitanErapor'] : ['approver'])
                        ->orderByDesc('id'),
                ])
                ->where('semester_id', $selectedRombel->semester_id)
                ->whereIn('anggota_rombel_id', $members->getCollection()->modelKeys())
                ->get()
                ->keyBy('anggota_rombel_id');

        $rows = $members === null
            ? []
            : $members->getCollection()
                ->map(function (AnggotaRombel $member) use ($rapors, $isEReport): array {
                    $rapor = $rapors->get($member->getKey());
                    $initialSignature = $rapor?->signaturesAwal->first();
                    $waliSignature = $rapor?->signaturesWali->first();
                    $approval = $rapor?->persetujuanKepsek->first();
                    $initialIsCurrent = $rapor !== null
                        && $initialSignature !== null
                        && $rapor->status === 'verified_by_wakakur'
                        && $rapor->content_hash !== null;
                    $waliSignatureIsCurrent = $rapor !== null
                        && $waliSignature !== null
                        && $rapor->content_hash !== null
                        && hash_equals($rapor->content_hash, $waliSignature->content_hash);
                    $approvalIsCurrent = $rapor !== null
                        && $approval !== null
                        && $rapor->content_hash !== null
                        && hash_equals($rapor->content_hash, $approval->content_hash);
                    $approval = $approvalIsCurrent ? $approval : null;
                    $publicationIsCurrent = $isEReport
                        && $approvalIsCurrent
                        && $approval?->penerbitanErapor !== null;
                    $manualReady = $initialIsCurrent;
                    $qrReady = $manualReady && $waliSignatureIsCurrent && $approvalIsCurrent;
                    $canSign = $isEReport && $manualReady && ! $waliSignatureIsCurrent;
                    $ready = $isEReport ? $qrReady && $publicationIsCurrent : $manualReady;
                    $status = match (true) {
                        $rapor === null => 'Data rapor belum tersedia',
                        $rapor->status === 'initial_validation_revoked' => 'Validasi Awal perlu diulang',
                        $rapor->status !== 'verified_by_wakakur' => 'Menunggu Validasi Awal Wakakur',
                        ! $initialIsCurrent => 'Validasi Awal Wakakur tidak tersedia',
                        $isEReport && ! $waliSignatureIsCurrent => 'Menunggu tanda tangan QR Wali Kelas',
                        $isEReport && ! $approvalIsCurrent => 'Menunggu persetujuan Kepala Sekolah',
                        $isEReport && ! $publicationIsCurrent => 'Menunggu penerbitan Kepala Sekolah',
                        $isEReport && ! $qrReady => 'QR tidak sesuai dengan data rapor',
                        default => $isEReport ? 'Siap diunduh' : 'Siap dicetak',
                    };

                    return compact('member', 'rapor', 'ready', 'canSign', 'status', 'waliSignature', 'approval');
                })
                ->values()
                ->all();

        return compact('rombels', 'selectedRombel', 'members', 'rows');
    }

    /**
     * @return array{
     *     member: AnggotaRombel,
     *     rapor: Rapor,
     *     waliSignature: ?RaporSignatureWali,
     *     approval: ?RaporPersetujuanKepsek,
     *     snapshot: array<string, mixed>,
     *     subjects: list<array{nama: string, category: string, final: float, predicate: string, status: string}>,
     *     extracurricularGrades: list<array{nama: string, predikat: string, keterangan: ?string}>,
     *     wali: User
     * }
     */
    public function printData(User $user, AnggotaRombel $member, bool $isEReport = false): array
    {
        $this->authorizeWali($user);

        $data = DB::transaction(function () use ($user, $member, $isEReport): array {
            $lockedMember = AnggotaRombel::query()
                ->whereKey($member->getKey())
                ->where('status', 'aktif')
                ->whereHas('siswa', fn (Builder $student) => $student->where('status', 'aktif'))
                ->lockForUpdate()
                ->firstOrFail();
            $this->rombelScope->query($user)
                ->whereKey($lockedMember->rombel_id)
                ->firstOrFail();
            $lockedMember->load([
                'siswa',
                'rombel.kelas.jenjang',
                'rombel.sekolah',
                'rombel.semester.tahunAjaran',
            ]);

            $rapor = Rapor::query()
                ->where('anggota_rombel_id', $lockedMember->getKey())
                ->where('semester_id', $lockedMember->rombel->semester_id)
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless(
                $rapor->status === 'verified_by_wakakur' && $rapor->content_hash !== null,
                404
            );

            $signature = $rapor->signaturesAwal()
                ->whereNull('revoked_at')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if (
                $signature === null
                || $this->initialValidation->verifyToken($signature->token) === null
            ) {
                return ['not_ready' => true];
            }

            $waliSignature = null;
            $approval = null;

            if ($isEReport) {
                $waliSignature = $rapor->signaturesWali()
                    ->whereNull('revoked_at')
                    ->latest('id')
                    ->lockForUpdate()
                    ->first();

                if (
                    $waliSignature === null
                    || ! hash_equals($rapor->content_hash, $waliSignature->content_hash)
                    || $this->waliSignatureService->verifyToken($waliSignature->token) === null
                ) {
                    return ['not_ready' => true];
                }

                $approval = $rapor->persetujuanKepsek()
                    ->whereNull('revoked_at')
                    ->latest('id')
                    ->lockForUpdate()
                    ->first();

                if (
                    $approval === null
                    || ! hash_equals($rapor->content_hash, $approval->content_hash)
                ) {
                    return ['not_ready' => true];
                }

                if (! $approval->penerbitanErapor()->exists()) {
                    return ['not_ready' => true];
                }

                $approval = $this->finalApproval->ensureQrSignature($approval);

                if ($this->finalApproval->verifyToken($approval->token) === null) {
                    return ['not_ready' => true];
                }
            }

            $snapshot = $this->snapshotBuilder->build($lockedMember, $rapor);
            $subjects = $this->subjectGrades($lockedMember, $snapshot);
            $extracurricularGrades = NilaiEkstrakurikuler::query()
                ->with('ekstrakurikuler:id,nama_ekstrakurikuler')
                ->where('siswa_id', $lockedMember->siswa_id)
                ->orderBy('ekstrakurikuler_id')
                ->orderBy('id')
                ->get()
                ->map(fn (NilaiEkstrakurikuler $grade): array => [
                    'nama' => $grade->ekstrakurikuler->nama_ekstrakurikuler,
                    'predikat' => $grade->predikat,
                    'keterangan' => $grade->keterangan,
                ])
                ->all();

            if ($waliSignature !== null && $approval !== null) {
                $waliSignature->load('signer.guru');
                $approval->load('approver.guru');
            }

            return compact(
                'lockedMember',
                'rapor',
                'waliSignature',
                'approval',
                'snapshot',
                'subjects',
                'extracurricularGrades'
            )
                + ['not_ready' => false];
        }, attempts: 3);
        abort_unless(! $data['not_ready'], 404);
        $user->loadMissing('guru');

        return [
            'member' => $data['lockedMember'],
            'rapor' => $data['rapor'],
            'waliSignature' => $data['waliSignature'],
            'approval' => $data['approval'],
            'snapshot' => $data['snapshot'],
            'subjects' => $data['subjects'],
            'extracurricularGrades' => $data['extracurricularGrades'],
            'wali' => $user,
        ];
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return list<array{nama: string, category: string, final: float, predicate: string, status: string}>
     */
    private function subjectGrades(AnggotaRombel $member, array $snapshot): array
    {
        $components = KomponenPenilaian::query()
            ->where('jenjang_id', $snapshot['jenjang']['id'])
            ->orderBy('id')
            ->get();
        $assignmentIds = collect($snapshot['subjects'])
            ->flatMap(fn (array $subject): array => array_column($subject['assignments'], 'id'))
            ->unique()
            ->values();
        $categoriesBySubject = Mapel::query()
            ->with('kategoriMapel:id,nama_kategori')
            ->whereIn('id', collect($snapshot['subjects'])->pluck('mapel_id'))
            ->get()
            ->mapWithKeys(fn (Mapel $subject): array => [
                $subject->getKey() => $this->normalizedSubjectCategory(
                    $subject->kategoriMapel?->nama_kategori
                ),
            ]);
        $gradesByAssignment = $assignmentIds->isEmpty()
            ? collect()
            : Nilai::query()
                ->with('detailNilai')
                ->where('anggota_rombel_id', $member->getKey())
                ->whereIn('mengajar_id', $assignmentIds)
                ->get()
                ->keyBy('mengajar_id');
        $rows = [];

        foreach ($snapshot['subjects'] as $subject) {
            foreach ($subject['assignments'] as $assignment) {
                $grade = $this->gradeCalculator->calculate(
                    $components,
                    $gradesByAssignment->get($assignment['id'])?->detailNilai ?? collect(),
                    $subject['nilai_kkm'],
                    $subject['status_kkm']
                );
                abort_unless(
                    $grade['complete'] && $grade['final'] !== null && $grade['predicate'] !== null,
                    404
                );
                $rows[] = [
                    'nama' => $subject['nama'],
                    'category' => $categoriesBySubject->get($subject['mapel_id'], 'Mata Pelajaran'),
                    'final' => $grade['final'],
                    'predicate' => $grade['predicate'],
                    'status' => $grade['status'],
                ];
            }
        }

        $categoryOrder = [
            'wajib' => 1,
            'umum' => 2,
            'pilihan' => 3,
        ];

        usort($rows, function (array $left, array $right) use ($categoryOrder): int {
            $leftCategory = mb_strtolower(trim($left['category']), 'UTF-8');
            $rightCategory = mb_strtolower(trim($right['category']), 'UTF-8');
            $leftRank = $categoryOrder[$leftCategory] ?? 99;
            $rightRank = $categoryOrder[$rightCategory] ?? 99;

            if ($leftRank !== $rightRank) {
                return $leftRank <=> $rightRank;
            }

            if ($leftRank === 99) {
                return strcasecmp($left['category'], $right['category'])
                    ?: strcasecmp($left['nama'], $right['nama']);
            }

            return strcasecmp($left['nama'], $right['nama']);
        });

        return $rows;
    }

    private function authorizeWali(User $user): void
    {
        abort_unless($user->hasRole('Wali Kelas') && $user->can('student-records.view'), 403);
    }

    private function normalizedSubjectCategory(?string $category): string
    {
        $category = mb_strtolower(trim((string) $category), 'UTF-8');

        if (str_contains($category, 'wajib')) {
            return 'Wajib';
        }
        if (str_contains($category, 'umum')) {
            return 'Umum';
        }
        if (str_contains($category, 'pilihan')) {
            return 'Pilihan';
        }

        return filled($category) ? ucwords($category) : 'Mata Pelajaran';
    }
}
