<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Penerbitan e-Rapor</h1>
        <p class="small mb-0 text-secondary">Izinkan Wali Kelas mengunduh e-Rapor setelah Validasi Akhir.</p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->has('rapor'))
        <div class="alert alert-danger" role="alert">
            @foreach ($errors->get('rapor') as $issue)
                <p class="mb-0">{{ $issue }}</p>
            @endforeach
        </div>
    @endif

    <section class="card border-0 shadow-sm" aria-labelledby="kepsek-publication-list-heading">
        <div class="card-header bg-white border-bottom p-3 p-lg-4">
            <h2 id="kepsek-publication-list-heading" class="h6 fw-semibold mb-1">Rapor dengan Validasi Akhir</h2>
            <p class="small text-secondary mb-0">Penerbitan hanya berlaku untuk data yang disetujui dan masih sesuai.</p>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Siswa</th>
                        <th scope="col">Rombel / Semester</th>
                        <th scope="col">Validasi Akhir</th>
                        <th scope="col">Status e-Rapor</th>
                        <th scope="col"><span class="visually-hidden">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rapors as $rapor)
                        @php($approval = $rapor->persetujuanKepsek->first())
                        <tr>
                            <th scope="row" class="fw-normal">
                                <span class="d-block fw-semibold">{{ $rapor->anggotaRombel->siswa->nama }}</span>
                                <span class="small text-secondary">{{ $rapor->anggotaRombel->siswa->nis ?: $rapor->anggotaRombel->siswa->nisn ?: 'Identitas belum tersedia' }}</span>
                            </th>
                            <td>
                                <span class="d-block">{{ $rapor->anggotaRombel->rombel->nama_rombel }} · {{ $rapor->anggotaRombel->rombel->kelas->nama_kelas }}</span>
                                <span class="small text-secondary">{{ $rapor->semester->nama_semester }} · {{ $rapor->semester->tahunAjaran->nama_tahun_ajaran }}</span>
                            </td>
                            <td>
                                @if ($approval !== null)
                                    <span class="d-block">{{ $approval->approver->nama }}</span>
                                    <span class="small text-secondary">{{ $approval->approved_at->copy()->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</span>
                                @endif
                            </td>
                            <td>
                                @if ($approval?->penerbitanErapor !== null)
                                    <span class="badge text-bg-success">Sudah diterbitkan</span>
                                    <span class="d-block small text-secondary mt-1">
                                        {{ $approval->penerbitanErapor->published_at->copy()->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB
                                        · {{ $approval->penerbitanErapor->publisher->nama }}
                                    </span>
                                @else
                                    <span class="badge text-bg-warning">Menunggu penerbitan</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @if ($approval?->penerbitanErapor === null)
                                    <form method="POST" action="{{ route('kepsek.report-cards.publications.store', $rapor) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-primary">Terbitkan e-Rapor</button>
                                    </form>
                                @else
                                    <span class="small text-secondary">Wali Kelas dapat mengunduh</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-5 text-center text-secondary">
                                Belum ada rapor dengan Validasi Akhir pada sekolah dan semester yang ditugaskan.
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
