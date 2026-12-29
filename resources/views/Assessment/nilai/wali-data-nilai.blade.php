<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Data Nilai Siswa</h1>
        <p class="small mb-0 text-secondary">Pantau nilai siswa dari mata pelajaran yang aktif pada rombel yang Anda ampu.</p>
    </x-slot>

    <section class="card border-0 shadow-sm mb-3" aria-labelledby="wali-grade-filter-heading">
        <div class="card-body p-3 p-lg-4">
            <form method="GET" action="{{ route('wali-kelas.data-nilai.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-lg-5">
                    <label id="wali-grade-filter-heading" for="wali-grade-rombel" class="form-label small fw-semibold">Rombel</label>
                    <select id="wali-grade-rombel" name="rombel_id" class="form-select" @disabled($rombels->isEmpty())>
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
                    <label for="wali-grade-search" class="visually-hidden">Cari nama, NIS, atau NISN</label>
                    <input
                        id="wali-grade-search"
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

            @if ($selectedRombel)
                <div class="row g-3 mt-2 border-top pt-3">
                    <div class="col-6 col-xl-3">
                        <span class="d-block small text-secondary">Tahun Ajaran</span>
                        <strong>{{ $selectedRombel->semester->tahunAjaran->nama_tahun_ajaran }}</strong>
                    </div>
                    <div class="col-6 col-xl-3">
                        <span class="d-block small text-secondary">Semester</span>
                        <strong>{{ $selectedRombel->semester->nama_semester }}</strong>
                    </div>
                    <div class="col-6 col-xl-3">
                        <span class="d-block small text-secondary">Kelas</span>
                        <strong>{{ $selectedRombel->kelas->nama_kelas }} · {{ $selectedRombel->nama_rombel }}</strong>
                    </div>
                    <div class="col-6 col-xl-3">
                        <span class="d-block small text-secondary">Siswa Aktif</span>
                        <strong>{{ number_format($selectedRombel->siswa_aktif_count, 0, ',', '.') }}</strong>
                    </div>
                </div>
            @endif
        </div>
    </section>

    @if (! $selectedRombel)
        <div class="card border-0 shadow-sm">
            <div class="card-body py-5 text-center">
                <h2 class="h6 fw-semibold">Belum ada rombel untuk ditampilkan</h2>
                <p class="small text-secondary mb-0">Rombel aktif yang ditugaskan kepada Anda akan muncul di sini.</p>
            </div>
        </div>
    @elseif ($assignments->isEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-body py-5 text-center">
                <h2 class="h6 fw-semibold">Belum ada penugasan mata pelajaran aktif</h2>
                <p class="small text-secondary mb-0">Data nilai akan tampil setelah mata pelajaran dan guru pada rombel ini ditugaskan.</p>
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
        <section class="card border-0 shadow-sm" aria-labelledby="wali-grade-results-heading">
            <div class="card-header bg-white border-bottom p-3 p-lg-4">
                <h2 id="wali-grade-results-heading" class="h6 fw-semibold mb-1">Rekap Nilai per Mata Pelajaran</h2>
                <p class="small text-secondary mb-0">
                    {{ $members->total() }} siswa aktif · {{ $assignments->count() }} penugasan mata pelajaran
                    · {{ $selectedRombel->nama_rombel }}
                </p>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">No</th>
                            <th scope="col">NIS / NISN</th>
                            <th scope="col">Nama Siswa</th>
                            <th scope="col">Mata Pelajaran</th>
                            <th scope="col">Nilai Komponen</th>
                            <th scope="col">Nilai Akhir</th>
                            <th scope="col">KKM</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($members as $member)
                            @foreach ($assignments as $assignment)
                                @php
                                    $row = $gradeRows[$member->id][$assignment->id];
                                    $components = $componentsByJenjang->get($assignment->mapelRombel->mapel->jenjang_id, collect());
                                @endphp
                                <tr>
                                    <td>
                                        {{ (($members->firstItem() ?? 1) - 1) * $assignments->count()
                                            + ($loop->parent->index * $assignments->count())
                                            + $loop->index + 1 }}
                                    </td>
                                    <td>
                                        {{ $member->siswa->nis ?: '—' }}
                                        <span class="d-block small text-secondary">{{ $member->siswa->nisn ?: '—' }}</span>
                                    </td>
                                    <th scope="row">{{ $member->siswa->nama }}</th>
                                    <td>{{ $assignment->mapelRombel->mapel->nama_mapel }}</td>
                                    <td>
                                        @forelse ($components as $component)
                                            <span class="badge text-bg-light text-dark me-1 mb-1">
                                                {{ $component->nama_komponen }}:
                                                {{ $row['scores'][$component->id] === null ? '—' : number_format((float) $row['scores'][$component->id], 2, ',', '.') }}
                                            </span>
                                        @empty
                                            <span class="small text-secondary">Komponen belum diatur</span>
                                        @endforelse
                                    </td>
                                    <td class="fw-semibold">
                                        {{ $row['final'] === null ? '—' : number_format($row['final'], 2, ',', '.') }}
                                        <span class="d-block small text-secondary">{{ $row['predicate'] ?? '—' }}</span>
                                    </td>
                                    <td>{{ $assignment->mapelRombel->nilai_kkm ?? '—' }}</td>
                                    <td>
                                        <span @class([
                                            'badge rounded-pill',
                                            'text-bg-success' => $row['status'] === 'Tuntas',
                                            'text-bg-danger' => $row['status'] === 'Belum Tuntas',
                                            'text-bg-warning' => ! in_array($row['status'], ['Tuntas', 'Belum Tuntas'], true),
                                        ])>
                                            {{ $row['status'] }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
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
