<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Validasi Awal Rapor</h1>
        <p class="small mb-0 text-secondary">Periksa kelengkapan nilai dan data rapor sebelum menerbitkan Validasi Awal.</p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if (session('signatureInfo'))
        <div class="alert alert-info" role="status">
            Validasi Awal diterbitkan oleh {{ session('signatureInfo.signer_name') }}
            ({{ session('signatureInfo.signer_role') }}) pada {{ session('signatureInfo.signed_at') }}.
        </div>
    @endif

    @if ($errors->has('rapor'))
        <div class="alert alert-danger" role="alert">
            <p class="fw-semibold mb-1">Validasi Awal belum dapat diterbitkan:</p>
            <ul class="mb-0">
                @foreach ($errors->get('rapor') as $issue)
                    <li>{{ $issue }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="card border-0 shadow-sm" aria-labelledby="validation-candidates-heading">
        <header class="card-header bg-white border-bottom p-3 p-lg-4">
            <h2 id="validation-candidates-heading" class="h6 fw-semibold mb-1">Siswa pada semester aktif</h2>
            <p class="small text-secondary mb-0">Kriteria berlaku untuk SD, SMP, SMA, dan SMK berdasarkan komponen jenjang masing-masing.</p>
        </header>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Siswa</th>
                        <th scope="col">Rombel / Semester</th>
                        <th scope="col">Status rapor</th>
                        <th scope="col">Kelengkapan</th>
                        <th scope="col"><span class="visually-hidden">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        @php
                            $member = $row['member'];
                            $rapor = $row['rapor'];
                            $signature = $row['signature'];
                            $alreadyVerified = $rapor?->status === 'verified_by_wakakur';
                        @endphp
                        <tr>
                            <th scope="row" class="fw-normal">
                                <span class="d-block fw-semibold">{{ $member->siswa->nama }}</span>
                                <span class="small text-secondary">
                                    {{ $member->siswa->nis ?: $member->siswa->nisn ?: 'Nomor identitas belum tersedia' }}
                                </span>
                            </th>
                            <td>
                                <span class="d-block">{{ $member->rombel->nama_rombel }}</span>
                                <span class="small text-secondary">
                                    {{ $member->rombel->kelas->jenjang->kode_jenjang }} ·
                                    {{ $member->rombel->semester->nama_semester }}
                                    {{ $member->rombel->semester->tahunAjaran->nama_tahun_ajaran }}
                                </span>
                            </td>
                            <td>
                                @if ($alreadyVerified)
                                    <span class="badge text-bg-success">Validasi awal diterbitkan</span>
                                    @if ($signature !== null)
                                        <span class="d-block small text-secondary mt-1">
                                            {{ $signature->signed_at->copy()->setTimezone('Asia/Jakarta')->format('d-m-Y H:i:s') }}
                                        </span>
                                    @endif
                                @elseif ($rapor?->status === 'initial_validation_revoked')
                                    <span class="badge text-bg-warning">Validasi dibatalkan</span>
                                @else
                                    <span class="badge text-bg-secondary">Belum divalidasi</span>
                                @endif
                            </td>
                            <td>
                                @if ($row['issues'] === [])
                                    <span class="text-success">Lengkap dan siap divalidasi</span>
                                @else
                                    <ul class="small mb-0 ps-3">
                                        @foreach ($row['issues'] as $issue)
                                            <li>{{ $issue }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </td>
                            <td class="text-end">
                                @if ($row['issues'] === [] && ! $alreadyVerified)
                                    <form
                                        method="POST"
                                        action="{{ route('report-cards.initial-validation.store', $member) }}"
                                    >
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-primary">
                                            Validasi Awal
                                        </button>
                                    </form>
                                @elseif ($alreadyVerified && $signature !== null)
                                    <span class="badge text-bg-success">Validasi selesai</span>
                                @elseif ($alreadyVerified)
                                    <span class="small text-warning">Validasi signature tidak tersedia</span>
                                @else
                                    <span class="small text-secondary">Lengkapi data</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-5 text-center text-secondary">
                                Belum ada siswa aktif pada jenjang dan semester aktif yang ditugaskan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>


        @if ($members->hasPages())
            <footer class="card-footer bg-white">{{ $members->links() }}</footer>
        @endif
    </section>
</x-it-support-layout>
