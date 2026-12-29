<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Verifikasi Kelengkapan Nilai</h1>
        <p class="small mb-0 text-secondary">Periksa kelengkapan nilai setiap siswa pada seluruh mata pelajaran di rombel.</p>
    </x-slot>

    <section class="card border-0 shadow-sm mb-3" aria-labelledby="wali-verification-filter-heading">
        <div class="card-body p-3 p-lg-4">
            <form method="GET" action="{{ route('wali-kelas.verifikasi-nilai.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-lg-5">
                    <label id="wali-verification-filter-heading" for="wali-verification-rombel" class="form-label small fw-semibold">Rombel</label>
                    <select id="wali-verification-rombel" name="rombel_id" class="form-select" @disabled($rombels->isEmpty())>
                        @forelse ($rombels as $rombel)
                            <option value="{{ $rombel->id }}" @selected((string) $selectedRombel?->id === (string) $rombel->id)>
                                {{ $rombel->kelas->nama_kelas }} · {{ $rombel->nama_rombel }}
                                · {{ $rombel->semester->nama_semester }} {{ $rombel->semester->tahunAjaran->nama_tahun_ajaran }}
                            </option>
                        @empty
                            <option value="">Belum ada rombel aktif yang ditugaskan</option>
                        @endforelse
                    </select>
                </div>
                <div class="col-12 col-lg-5">
                    <label for="wali-verification-search" class="visually-hidden">Cari nama, NIS, atau NISN</label>
                    <input
                        id="wali-verification-search"
                        name="q"
                        type="search"
                        value="{{ $filters['q'] ?? '' }}"
                        maxlength="100"
                        class="form-control"
                        placeholder="Cari nama, NIS, atau NISN"
                    >
                </div>
                <div class="col-12 col-lg-2 d-grid">
                    <button type="submit" class="btn btn-primary" @disabled($rombels->isEmpty())>
                        <i class="fa-solid fa-filter me-2" aria-hidden="true"></i>Tampilkan
                    </button>
                </div>
            </form>
        </div>
    </section>

    @if (! $selectedRombel)
        <div class="card border-0 shadow-sm">
            <div class="card-body py-5 text-center">
                <h2 class="h6 fw-semibold">Belum ada rombel untuk diverifikasi</h2>
                <p class="small text-secondary mb-0">Rombel aktif yang ditugaskan kepada Anda akan muncul di sini.</p>
            </div>
        </div>
    @elseif ($assignments->isEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-body py-5 text-center">
                <h2 class="h6 fw-semibold">Belum ada penugasan mata pelajaran aktif</h2>
                <p class="small text-secondary mb-0">Kelengkapan nilai dapat diverifikasi setelah mata pelajaran ditugaskan ke rombel.</p>
            </div>
        </div>
    @elseif ($members->isEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-body py-5 text-center">
                <h2 class="h6 fw-semibold">Tidak ada siswa aktif yang cocok</h2>
                <p class="small text-secondary mb-0">Periksa kata pencarian atau data anggota rombel.</p>
            </div>
        </div>
    @else
        <section class="card border-0 shadow-sm" aria-labelledby="wali-verification-heading">
            <div class="card-header bg-white border-bottom p-3 p-lg-4">
                <h2 id="wali-verification-heading" class="h6 fw-semibold mb-1">Status Kelengkapan Nilai</h2>
                <p class="small text-secondary mb-0">
                    {{ $members->total() }} siswa aktif · {{ $assignments->count() }} penugasan mata pelajaran
                    · {{ $selectedRombel->nama_rombel }} · Nilai lengkap jika seluruh komponen sudah diisi.
                </p>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">No</th>
                            <th scope="col">NIS / NISN</th>
                            <th scope="col">Nama Siswa</th>
                            <th scope="col">Kelengkapan</th>
                            <th scope="col">Mata Pelajaran Belum Lengkap</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($members as $member)
                            @php($row = $verificationRows[$member->id])
                            <tr>
                                <td>{{ ($members->firstItem() ?? 1) + $loop->index }}</td>
                                <td>
                                    {{ $member->siswa->nis ?: '—' }}
                                    <span class="d-block small text-secondary">{{ $member->siswa->nisn ?: '—' }}</span>
                                </td>
                                <th scope="row">{{ $member->siswa->nama }}</th>
                                <td>
                                    @if ($row['total'] > 0)
                                        <span class="d-block fw-semibold">{{ $row['complete'] }} dari {{ $row['total'] }} mata pelajaran lengkap</span>
                                        <div
                                            class="progress mt-2"
                                            role="progressbar"
                                            aria-label="Kelengkapan nilai {{ $member->siswa->nama }}"
                                            aria-valuenow="{{ $row['percentage'] }}"
                                            aria-valuemin="0"
                                            aria-valuemax="100"
                                            style="height: 6px"
                                        >
                                            <div class="progress-bar" style="width: {{ $row['percentage'] }}%"></div>
                                        </div>
                                    @else
                                        <span class="small text-secondary">Belum ada mata pelajaran</span>
                                    @endif
                                </td>
                                <td>
                                    @forelse ($row['missingSubjects'] as $subject)
                                        <span class="badge text-bg-warning me-1 mb-1">{{ $subject }}</span>
                                    @empty
                                        <span class="small text-secondary">—</span>
                                    @endforelse
                                </td>
                                <td>
                                    <span @class([
                                        'badge rounded-pill',
                                        'text-bg-success' => $row['status'] === 'Lengkap',
                                        'text-bg-warning' => $row['status'] === 'Belum lengkap',
                                        'text-bg-secondary' => $row['status'] === 'Belum ada mapel',
                                    ])>
                                        {{ $row['status'] }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($members->hasPages())
                <div class="card-footer bg-white border-top">
                    {{ $members->links() }}
                </div>
            @endif
        </section>
    @endif
</x-it-support-layout>
