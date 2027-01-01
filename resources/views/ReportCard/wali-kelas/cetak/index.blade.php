<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">
            {{ $eReport ? 'Generate e-Rapor' : 'Cetak Rapor' }}
        </h1>
        <p class="small mb-0 text-secondary">
            @if ($eReport)
                Unduh e-Rapor PDF setelah QR Wali Kelas, persetujuan, dan penerbitan Kepala Sekolah aktif.
            @else
                Cetak rapor manual setelah Validasi Awal Wakakur. Approval Kepsek tidak diperlukan; ruang tanda tangan dicetak kosong.
            @endif
        </p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @include('ReportCard.wali-kelas.partials.rombel-filter', [
        'route' => $eReport ? 'wali-kelas.rapor-e.index' : 'wali-kelas.rapor-cetak.index',
        'rombels' => $rombels,
        'selectedRombel' => $selectedRombel,
    ])

    @if ($selectedRombel === null)
        <div class="alert alert-info" role="status">Belum ada rombel aktif yang ditugaskan kepada Anda pada periode ini.</div>
    @else
        <section class="card border-0 shadow-sm" aria-labelledby="print-readiness-heading">
            <div class="card-header bg-white border-bottom p-3 p-lg-4">
                <h2 id="print-readiness-heading" class="h6 fw-semibold mb-1">
                    {{ $selectedRombel->nama_rombel }} · {{ $selectedRombel->kelas->nama_kelas }}
                </h2>
                <p class="small text-secondary mb-0">
                    {{ $selectedRombel->semester->nama_semester }} · {{ $selectedRombel->semester->tahunAjaran->nama_tahun_ajaran }}
                </p>
            </div>
            <div class="card-body p-3 p-lg-4">
                @if ($rows === [])
                    <div class="py-4 text-center">
                        <h3 class="h6 fw-semibold">Belum ada siswa aktif</h3>
                        <p class="small text-secondary mb-0">Siswa aktif pada rombel ini akan muncul di sini.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Siswa</th>
                                    <th scope="col">Status rapor</th>
                                    <th scope="col">{{ $eReport ? 'Tanda Tangan Digital' : 'Persetujuan Kepsek' }}</th>
                                    <th scope="col"><span class="visually-hidden">Aksi</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    <tr>
                                        <td>
                                            <span class="d-block fw-semibold">{{ $row['member']->siswa->nama }}</span>
                                            <span class="small text-secondary">{{ $row['member']->siswa->nis ?: $row['member']->siswa->nisn ?: 'Identitas belum tersedia' }}</span>
                                        </td>
                                        <td>
                                            <span @class([
                                                'badge',
                                                'text-bg-success' => $row['ready'],
                                                'text-bg-warning' => ! $row['ready'] && $row['rapor']?->status === 'verified_by_wakakur',
                                                'text-bg-secondary' => ! $row['ready'] && $row['rapor']?->status !== 'verified_by_wakakur',
                                            ])>{{ $row['status'] }}</span>
                                        </td>
                                        <td>
                                            @if ($eReport && $row['waliSignature'] !== null)
                                                <span class="d-block">Wali Kelas · {{ $row['waliSignature']->signer->nama }}</span>
                                                @if ($row['approval'] !== null)
                                                    <span class="small text-secondary">Kepsek · {{ $row['approval']->approved_at->copy()->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') }}</span>
                                                @else
                                                    <span class="small text-secondary">Menunggu approval Kepsek</span>
                                                @endif
                                            @elseif ($row['approval'] !== null)
                                                <span class="d-block">{{ $row['approval']->approver->nama }}</span>
                                                <span class="small text-secondary">{{ $row['approval']->approved_at->copy()->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') }}</span>
                                            @else
                                                <span class="small text-secondary">Belum disetujui</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            @if ($row['ready'])
                                                @if ($eReport)
                                                    <a
                                                        href="{{ route('wali-kelas.rapor-e.download', $row['member']) }}"
                                                        class="btn btn-sm btn-primary"
                                                    >
                                                        <i class="fa-solid fa-download me-1" aria-hidden="true"></i>Unduh PDF
                                                    </a>
                                                @else
                                                    <a
                                                        href="{{ route('wali-kelas.rapor-cetak.show', ['anggotaRombel' => $row['member'], 'auto_print' => 1]) }}"
                                                        class="btn btn-sm btn-primary"
                                                        target="_blank"
                                                        rel="noopener"
                                                    >
                                                        <i class="fa-solid fa-print me-1" aria-hidden="true"></i>Cetak Rapor
                                                    </a>
                                                @endif
                                            @elseif ($eReport && $row['canSign'])
                                                <form method="POST" action="{{ route('wali-kelas.rapor-e.sign', $row['member']) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-primary">
                                                        <i class="fa-solid fa-qrcode me-1" aria-hidden="true"></i>Tandatangani QR
                                                    </button>
                                                </form>
                                            @else
                                                <span class="small text-secondary">Belum tersedia</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">{{ $members->links() }}</div>
                @endif
            </div>
        </section>
    @endif
</x-it-support-layout>
