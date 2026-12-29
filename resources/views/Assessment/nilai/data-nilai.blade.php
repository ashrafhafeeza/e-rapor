<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Data Nilai Siswa</h1>
        <p class="small mb-0 text-secondary">Lihat rekap dan rincian nilai siswa pada penugasan mengajar Anda.</p>
    </x-slot>

    @if ($teacherProfileMissing)
        <div class="alert alert-warning" role="status">
            Profil guru belum terhubung ke akun ini. Hubungi administrator agar data nilai dapat ditampilkan.
        </div>
    @endif

    <section class="card border-0 shadow-sm mb-3" aria-labelledby="grade-results-filter-heading">
        <div class="card-body p-3 p-lg-4">
            <form method="GET" action="{{ route('guru-mapel.data-nilai.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-lg-5">
                    <label id="grade-results-filter-heading" for="results-assignment" class="form-label small fw-semibold">
                        Penugasan Mengajar
                    </label>
                    <select id="results-assignment" name="penugasan" class="form-select" @disabled($assignments->isEmpty())>
                        @forelse ($assignments as $assignment)
                            <option value="{{ $assignment->id }}" @selected((string) $selectedAssignment?->id === (string) $assignment->id)>
                                {{ $assignment->mapelRombel->mapel->nama_mapel }}
                                · {{ $assignment->mapelRombel->rombel->nama_rombel }}
                                · {{ $assignment->mapelRombel->semester->nama_semester }}
                                · {{ $assignment->mapelRombel->semester->tahunAjaran->nama_tahun_ajaran }}
                            </option>
                        @empty
                            <option value="">Belum ada penugasan mengajar aktif</option>
                        @endforelse
                    </select>
                </div>
                <div class="col-12 col-lg-5">
                    <label for="results-student-search" class="visually-hidden">Cari nama, NIS, atau NISN</label>
                    <input
                        id="results-student-search"
                        name="q"
                        type="search"
                        value="{{ $filters['q'] ?? '' }}"
                        maxlength="100"
                        class="form-control"
                        placeholder="Cari nama, NIS, atau NISN"
                    >
                </div>
                <div class="col-12 col-lg-2 d-grid">
                    <button type="submit" class="btn btn-primary" @disabled($assignments->isEmpty())>
                        <i class="fa-solid fa-filter me-2" aria-hidden="true"></i>Tampilkan
                    </button>
                </div>
            </form>

            @if ($selectedAssignment)
                <div class="row g-3 mt-2 border-top pt-3">
                    <div class="col-6 col-xl-3">
                        <span class="d-block small text-secondary">Tahun Ajaran</span>
                        <strong>{{ $selectedAssignment->mapelRombel->semester->tahunAjaran->nama_tahun_ajaran }}</strong>
                    </div>
                    <div class="col-6 col-xl-3">
                        <span class="d-block small text-secondary">Semester</span>
                        <strong>{{ $selectedAssignment->mapelRombel->semester->nama_semester }}</strong>
                    </div>
                    <div class="col-6 col-xl-3">
                        <span class="d-block small text-secondary">Rombel</span>
                        <strong>{{ $selectedAssignment->mapelRombel->rombel->nama_rombel }}</strong>
                    </div>
                    <div class="col-6 col-xl-3">
                        <span class="d-block small text-secondary">Mata Pelajaran</span>
                        <strong>{{ $selectedAssignment->mapelRombel->mapel->nama_mapel }}</strong>
                    </div>
                </div>
            @endif
        </div>
    </section>

    @if (! $selectedAssignment)
        <div class="card border-0 shadow-sm">
            <div class="card-body py-5 text-center">
                <h2 class="h6 fw-semibold">Belum ada penugasan untuk ditampilkan</h2>
                <p class="small text-secondary mb-0">Pilih penugasan aktif untuk melihat data nilai siswa.</p>
            </div>
        </div>
    @else
        <section class="card border-0 shadow-sm" aria-labelledby="grade-results-heading">
            <div class="card-header bg-white border-bottom p-3 p-lg-4">
                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                    <div>
                        <h2 id="grade-results-heading" class="h6 fw-semibold mb-1">Rekap Nilai</h2>
                        <p class="small text-secondary mb-0">
                            {{ $members->count() }} siswa dengan nilai
                            · {{ $selectedAssignment->mapelRombel->mapel->nama_mapel }}
                            · {{ $selectedAssignment->mapelRombel->rombel->nama_rombel }}
                        </p>
                    </div>
                    <span class="badge rounded-pill text-bg-light text-primary">
                        KKM {{ $selectedAssignment->mapelRombel->nilai_kkm ?? 'Belum diatur' }}
                    </span>
                </div>
            </div>

            @if ($members->isEmpty())
                <div class="card-body py-5 text-center">
                    <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3">
                        <i class="fa-solid fa-chart-column" aria-hidden="true"></i>
                    </span>
                    <h3 class="h6 fw-semibold">Belum ada nilai siswa</h3>
                    <p class="small text-secondary mb-0">Nilai yang sudah dimasukkan pada penugasan ini akan muncul di sini.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">No</th>
                                <th scope="col">NIS / NISN</th>
                                <th scope="col">Nama Siswa</th>
                                @foreach ($components as $component)
                                    <th scope="col" class="text-center">
                                        {{ $component->nama_komponen }}
                                        <span class="d-block small text-secondary">
                                            ({{ number_format((float) $component->bobot, 0, ',', '.') }}%)
                                        </span>
                                    </th>
                                @endforeach
                                <th scope="col">Nilai Akhir</th>
                                <th scope="col">KKM</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-end"><span class="visually-hidden">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($members as $index => $member)
                                @php
                                    $row = $gradeRows[$member->id];
                                    $details = [];
                                    foreach ($components as $component) {
                                        $details[] = [
                                            'label' => $component->nama_komponen,
                                            'value' => $row['scores'][$component->id] ?? '—',
                                        ];
                                    }
                                    $details[] = ['label' => 'Nilai akhir', 'value' => $row['final'] === null ? 'Belum lengkap' : number_format($row['final'], 2, ',', '.')];
                                    $details[] = ['label' => 'Predikat', 'value' => $row['predicate'] ?? '—'];
                                    $details[] = ['label' => 'KKM', 'value' => $selectedAssignment->mapelRombel->nilai_kkm ?? 'Belum diatur'];
                                    $details[] = ['label' => 'Status', 'value' => $row['status']];
                                @endphp
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>
                                        {{ $member->siswa->nis ?: '—' }}
                                        <span class="d-block small text-secondary">{{ $member->siswa->nisn ?: '—' }}</span>
                                    </td>
                                    <th scope="row">{{ $member->siswa->nama }}</th>
                                    @foreach ($components as $component)
                                        <td class="text-center">
                                            {{ $row['scores'][$component->id] === null ? '—' : number_format((float) $row['scores'][$component->id], 2, ',', '.') }}
                                        </td>
                                    @endforeach
                                    <td class="fw-semibold">
                                        {{ $row['final'] === null ? '—' : number_format($row['final'], 2, ',', '.') }}
                                        <span class="d-block small text-secondary">{{ $row['predicate'] ?? '—' }}</span>
                                    </td>
                                    <td>{{ $selectedAssignment->mapelRombel->nilai_kkm ?? '—' }}</td>
                                    <td>
                                        <span @class([
                                            'badge rounded-pill',
                                            'text-bg-success' => $row['status'] === 'Tuntas',
                                            'text-bg-warning' => $row['status'] !== 'Tuntas',
                                        ])>
                                            {{ $row['status'] }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-link text-decoration-none"
                                            data-bs-toggle="modal"
                                            data-bs-target="#recordDetailModal"
                                            data-record-title="Rincian Nilai — {{ $member->siswa->nama }}"
                                            data-record-details="{{ json_encode($details, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                        >
                                            Detail
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif

    @include('Administration._record-detail-popout')
</x-it-support-layout>
