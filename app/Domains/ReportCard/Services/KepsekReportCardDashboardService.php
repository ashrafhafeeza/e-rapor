<?php

namespace App\Domains\ReportCard\Services;

use App\Domains\ReportCard\Models\Rapor;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KepsekReportCardDashboardService
{
    public function __construct(
        private KepsekRaporScope $raporScope,
        private ReportCardSnapshotBuilder $snapshotBuilder
    ) {}

    /**
     * @return array{reports: int, awaiting_final_validation: int, awaiting_publication: int, published: int}
     */
    public function overview(User $kepalaSekolah): array
    {
        $reports = $this->raporScope->query($kepalaSekolah);
        $validatedReports = fn (Builder $query): Builder => $query
            ->where('rapor.status', 'verified_by_wakakur')
            ->whereNotNull('rapor.content_hash')
            ->whereHas('signaturesAwal', fn (Builder $signature) => $signature->whereNull('revoked_at'));
        $currentApproval = fn (Builder $approval): Builder => $approval
            ->whereNull('revoked_at')
            ->whereColumn('rapor_persetujuan_kepsek.content_hash', 'rapor.content_hash');
        $publishedApproval = fn (Builder $approval): Builder => $currentApproval($approval)
            ->whereHas('penerbitanErapor');

        return [
            'reports' => (clone $reports)->count(),
            'awaiting_final_validation' => (clone $reports)
                ->where('rapor.status', 'verified_by_wakakur')
                ->whereNotNull('rapor.content_hash')
                ->whereHas('signaturesAwal', fn (Builder $signature) => $signature->whereNull('revoked_at'))
                ->whereDoesntHave('persetujuanKepsek', $currentApproval)
                ->count(),
            'awaiting_publication' => (clone $reports)
                ->where($validatedReports)
                ->whereHas('persetujuanKepsek', $currentApproval)
                ->whereDoesntHave('persetujuanKepsek', $publishedApproval)
                ->count(),
            'published' => (clone $reports)
                ->where($validatedReports)
                ->whereHas('persetujuanKepsek', $publishedApproval)
                ->count(),
        ];
    }

    /**
     * @return LengthAwarePaginator<int, Rapor>
     */
    public function reports(User $kepalaSekolah): LengthAwarePaginator
    {
        return $this->raporScope->query($kepalaSekolah)
            ->with([
                'anggotaRombel.siswa',
                'anggotaRombel.rombel.kelas',
                'anggotaRombel.rombel.sekolah',
                'semester.tahunAjaran',
                'signaturesAwal' => fn (HasMany $query) => $query
                    ->whereNull('revoked_at')
                    ->with('signer')
                    ->orderByDesc('id'),
                'persetujuanKepsek' => fn (HasMany $query) => $query
                    ->whereNull('revoked_at')
                    ->with(['approver', 'penerbitanErapor'])
                    ->orderByDesc('id'),
            ])
            ->orderBy('rapor.semester_id')
            ->orderBy('rapor.id')
            ->paginate(15)
            ->withQueryString();
    }

    /**
     * @return array{rapor: Rapor, snapshot: array<string, mixed>}
     */
    public function detail(User $kepalaSekolah, Rapor $rapor): array
    {
        $rapor = $this->raporScope->query($kepalaSekolah)
            ->with([
                'anggotaRombel.siswa',
                'anggotaRombel.rombel.kelas.jenjang',
                'anggotaRombel.rombel.sekolah',
                'anggotaRombel.rombel.semester.tahunAjaran',
                'semester.tahunAjaran',
                'signaturesAwal' => fn (HasMany $query) => $query
                    ->whereNull('revoked_at')
                    ->with('signer')
                    ->orderByDesc('id'),
                'persetujuanKepsek' => fn (HasMany $query) => $query
                    ->whereNull('revoked_at')
                    ->with(['approver', 'penerbitanErapor'])
                    ->orderByDesc('id'),
            ])
            ->whereKey($rapor->getKey())
            ->firstOrFail();
        $snapshot = $this->snapshotBuilder->build($rapor->anggotaRombel, $rapor);

        return compact('rapor', 'snapshot');
    }
}
