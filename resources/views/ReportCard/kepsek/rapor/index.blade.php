<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Data Rapor</h1>
        <p class="small mb-0 text-secondary">Daftar rapor pada sekolah dan semester yang menjadi penugasan Anda.</p>
    </x-slot>

    <section class="card border-0 shadow-sm" aria-labelledby="kepsek-report-list-heading">
        <div class="card-header bg-white border-bottom p-3 p-lg-4">
            <h2 id="kepsek-report-list-heading" class="h6 fw-semibold mb-1">Daftar Siswa</h2>
            <p class="small text-secondary mb-0">Pilih siswa untuk melihat detail nilai dan isi rapor.</p>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Siswa</th>
                        <th scope="col">Rombel / Semester</th>
                        <th scope="col">Status Validasi</th>
                        <th scope="col"><span class="visually-hidden">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rapors as $rapor)
                        @php
                            $member = $rapor->anggotaRombel;
                            $signature = $rapor->signaturesAwal->first();
                            $approval = $rapor->persetujuanKepsek->first();
                            $approvalIsCurrent = $approval !== null
                                && $rapor->content_hash !== null
                                && hash_equals($rapor->content_hash, $approval->content_hash);
                            $status = match (true) {
                                $rapor->status === 'initial_validation_revoked' => 'Validasi Awal perlu diulang',
                                $rapor->status !== 'verified_by_wakakur' => 'Menunggu Validasi Awal Wakakur',
                                $signature === null => 'Signature Wakakur tidak tersedia',
                                ! $approvalIsCurrent => 'Menunggu Validasi Akhir',
                                default => 'Validasi Akhir selesai',
                            };
                        @endphp
                        <tr>
                            <th scope="row" class="fw-normal">
                                <span class="d-block fw-semibold">{{ $member->siswa->nama }}</span>
                                <span class="small text-secondary">{{ $member->siswa->nis ?: $member->siswa->nisn ?: 'Identitas belum tersedia' }}</span>
                            </th>
                            <td>
                                <span class="d-block">{{ $member->rombel->nama_rombel }} · {{ $member->rombel->kelas->nama_kelas }}</span>
                                <span class="small text-secondary">
                                    {{ $rapor->semester->nama_semester }} · {{ $rapor->semester->tahunAjaran->nama_tahun_ajaran }}
                                </span>
                            </td>
                            <td><span class="badge text-bg-secondary">{{ $status }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('kepsek.report-cards.show', $rapor) }}" class="btn btn-sm btn-outline-primary">
                                    Lihat Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-5 text-center text-secondary">
                                Belum ada data rapor pada sekolah dan semester yang ditugaskan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($rapors->hasPages())
            <footer class="card-footer bg-white">{{ $rapors->links() }}</footer>
        @endif
    </section>
</x-it-support-layout>
