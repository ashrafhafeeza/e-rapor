<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Validasi Akhir Rapor</h1>
        <p class="small mb-0 text-secondary">Tinjau e-Rapor yang sudah divalidasi Wakakur dan ditandatangani QR oleh Wali Kelas.</p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if (session('qrUrl') && session('verifyUrl'))
        <section class="card border-0 shadow-sm mb-4" aria-labelledby="final-approval-qr-heading">
            <div class="card-body p-3 p-lg-4">
                <div class="row align-items-center g-3">
                    <div class="col-md-3 text-center">
                        <img src="{{ session('qrUrl') }}" alt="QR Validasi Akhir Kepala Sekolah" class="img-fluid" style="max-width: 180px;">
                    </div>
                    <div class="col-md-9">
                        <h2 id="final-approval-qr-heading" class="h6 fw-semibold mb-1">QR Validasi Akhir</h2>
                        <p class="small text-secondary mb-2">QR ini diterbitkan setelah persetujuan Kepala Sekolah berhasil disimpan.</p>
                        <a href="{{ session('verifyUrl') }}" class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener">
                            <i class="fa-solid fa-arrow-up-right-from-square me-1" aria-hidden="true"></i>Buka halaman verifikasi
                        </a>
                    </div>
                </div>
            </div>
        </section>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <p class="mb-1 fw-semibold">Rapor belum dapat disetujui.</p>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="card border-0 shadow-sm" aria-labelledby="approval-queue-heading">
        <div class="card-header bg-white border-bottom p-3 p-lg-4">
            <h2 id="approval-queue-heading" class="h6 fw-semibold mb-1">Antrean Validasi Akhir</h2>
            <p class="small text-secondary mb-0">Approval hanya berlaku untuk snapshot yang sudah menerima QR Wali Kelas dan masih cocok dengan data rapor.</p>
        </div>
        <div class="card-body p-3 p-lg-4">
            @if ($rapors->isEmpty())
                <div class="py-4 text-center">
                    <h3 class="h6 fw-semibold">Belum ada rapor dalam antrean</h3>
                    <p class="small text-secondary mb-0">Rapor akan tampil setelah Validasi Awal Wakakur berhasil diterbitkan.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Siswa</th>
                                <th scope="col">Rombel</th>
                                <th scope="col">Semester</th>
                                <th scope="col">QR Wali Kelas</th>
                                <th scope="col"><span class="visually-hidden">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rapors as $rapor)
                                @php($signature = $rapor->signaturesWali->first())
                                <tr>
                                    <td>
                                        <span class="d-block fw-semibold">{{ $rapor->anggotaRombel->siswa->nama }}</span>
                                        <span class="small text-secondary">{{ $rapor->anggotaRombel->siswa->nis ?: $rapor->anggotaRombel->siswa->nisn ?: 'Identitas belum tersedia' }}</span>
                                    </td>
                                    <td>
                                        {{ $rapor->anggotaRombel->rombel->kelas->nama_kelas }}
                                        · {{ $rapor->anggotaRombel->rombel->nama_rombel }}
                                        <span class="d-block small text-secondary">{{ $rapor->anggotaRombel->rombel->sekolah->nama_sekolah }}</span>
                                    </td>
                                    <td>
                                        {{ $rapor->semester->nama_semester }}
                                        <span class="d-block small text-secondary">{{ $rapor->semester->tahunAjaran->nama_tahun_ajaran }}</span>
                                    </td>
                                    <td>
                                        @if ($signature !== null)
                                            <span class="d-block">{{ $signature->signer->nama }}</span>
                                            <span class="small text-secondary">{{ $signature->signed_at->copy()->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') }}</span>
                                        @else
                                            <span class="small text-secondary">QR Wali Kelas tidak tersedia</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('kepsek.report-cards.approvals.store', $rapor) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-primary">
                                                <i class="fa-solid fa-check me-1" aria-hidden="true"></i>Setujui Rapor
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $rapors->links() }}</div>
            @endif
        </div>
    </section>
</x-it-support-layout>
