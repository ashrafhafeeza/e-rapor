<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Kelola Nilai Siswa</h1>
        <p class="small mb-0 text-secondary">Pilih penugasan mengajar untuk mengisi atau memperbarui nilai siswa.</p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <p class="mb-1 fw-semibold">Periksa kembali penugasan dan nilai yang dimasukkan.</p>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @if ($teacherProfileMissing)
        <div class="alert alert-warning" role="status">
            Profil guru belum terhubung ke akun ini. Hubungi administrator agar penugasan dan nilai dapat ditampilkan.
        </div>
    @endif

    <section class="card border-0 shadow-sm mb-3" aria-labelledby="grade-assignment-filter-heading">
        <div class="card-body p-3 p-lg-4">
            <form method="GET" action="{{ route('guru-mapel.input-nilai.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-lg-5">
                    <label id="grade-assignment-filter-heading" for="grade-assignment" class="form-label small fw-semibold">
                        Penugasan Mengajar
                    </label>
                    <select id="grade-assignment" name="penugasan" class="form-select" @disabled($assignments->isEmpty())>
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
                    <label for="grade-student-search" class="visually-hidden">Cari nama, NIS, atau NISN</label>
                    <input
                        id="grade-student-search"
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
                <div class="row g-2 mt-2">
                    <div class="col-6 col-xl-3">
                        <div class="teacher-assessment-context">
                            <span>Tahun Ajaran</span>
                            <strong>{{ $selectedAssignment->mapelRombel->semester->tahunAjaran->nama_tahun_ajaran }}</strong>
                        </div>
                    </div>
                    <div class="col-6 col-xl-3">
                        <div class="teacher-assessment-context">
                            <span>Semester</span>
                            <strong>{{ $selectedAssignment->mapelRombel->semester->nama_semester }}</strong>
                        </div>
                    </div>
                    <div class="col-6 col-xl-3">
                        <div class="teacher-assessment-context">
                            <span>Mata Pelajaran</span>
                            <strong>{{ $selectedAssignment->mapelRombel->mapel->nama_mapel }}</strong>
                        </div>
                    </div>
                    <div class="col-6 col-xl-3">
                        <div class="teacher-assessment-context">
                            <span>Rombel</span>
                            <strong>{{ $selectedAssignment->mapelRombel->rombel->nama_rombel }}</strong>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </section>

    @if (! $selectedAssignment)
        <div class="card border-0 shadow-sm">
            <div class="card-body py-5 text-center">
                <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3">
                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                </span>
                <h2 class="h6 fw-semibold">Belum ada penugasan untuk dikelola</h2>
                <p class="small text-secondary mb-0">Penugasan aktif dari Waka Kurikulum akan muncul pada pilihan di atas.</p>
            </div>
        </div>
    @else
        <section class="teacher-assessment-components mb-3" aria-labelledby="assessment-components-heading">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-2">
                <div>
                    <h2 id="assessment-components-heading" class="h6 fw-semibold mb-1">Komponen Penilaian</h2>
                    <p class="small text-secondary mb-0">Nilai akhir dihitung otomatis berdasarkan bobot setiap komponen.</p>
                </div>
                <span @class([
                    'badge rounded-pill px-3 py-2',
                    'text-bg-primary' => $weightsValid,
                    'text-bg-warning' => ! $weightsValid,
                ])>
                    Total bobot {{ number_format($weightsTotal, 2, ',', '.') }}%
                </span>
            </div>

            <div class="row g-2">
                @foreach ($components as $component)
                    <div class="col-6 col-xl">
                        <article class="card h-100 border-0 shadow-sm">
                            <div class="card-body p-3">
                                <span class="badge rounded-pill text-bg-info mb-2">
                                    Bobot {{ number_format((float) $component->bobot, 0, ',', '.') }}%
                                </span>
                                <h3 class="small fw-semibold mb-1">{{ $component->nama_komponen }}</h3>
                                <p class="small text-secondary mb-0">{{ $component->keterangan ?: 'Komponen penilaian' }}</p>
                            </div>
                        </article>
                    </div>
                @endforeach
                <div class="col-6 col-xl">
                    <article class="card h-100 border-0 bg-light">
                        <div class="card-body p-3">
                            <span class="badge rounded-pill text-bg-secondary mb-2">
                                Total {{ number_format($weightsTotal, 0, ',', '.') }}%
                            </span>
                            <h3 class="small fw-semibold mb-1">Nilai Akhir</h3>
                            <p class="small text-secondary mb-0">
                                {{ $weightsValid ? 'Kalkulasi otomatis dari bobot komponen.' : 'Total bobot harus tepat 100%.' }}
                            </p>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        @if (! $weightsValid)
            <div class="alert alert-warning" role="status">
                Total bobot komponen harus tepat 100% sebelum nilai dapat disimpan. Hubungi Waka Kurikulum untuk menyesuaikan komponen.
            </div>
        @endif

        <section class="card border-0 shadow-sm" aria-labelledby="input-grade-list-heading">
            <div class="card-header bg-white border-bottom p-3 p-lg-4">
                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                    <div>
                        <h2 id="input-grade-list-heading" class="h6 fw-semibold mb-1">Daftar Nilai Siswa</h2>
                        <p class="small text-secondary mb-0">
                            {{ $members->count() }} siswa
                            · {{ $components->count() }} komponen
                            · KKM {{ $selectedAssignment->mapelRombel->nilai_kkm ?? 'belum diatur' }}
                        </p>
                    </div>
                </div>
            </div>

            @if ($components->isEmpty())
                <div class="card-body py-5 text-center">
                    <h3 class="h6 fw-semibold">Komponen penilaian belum tersedia</h3>
                    <p class="small text-secondary mb-0">Waka Kurikulum perlu mengatur komponen untuk jenjang mata pelajaran ini.</p>
                </div>
            @elseif ($members->isEmpty())
                <div class="card-body py-5 text-center">
                    <h3 class="h6 fw-semibold">Tidak ada siswa yang cocok</h3>
                    <p class="small text-secondary mb-0">Pastikan siswa sudah terdaftar pada rombel ini atau ubah pencarian.</p>
                </div>
            @else
                <form method="POST" action="{{ route('guru-mapel.input-nilai.store') }}">
                    @csrf
                    <input type="hidden" name="penugasan" value="{{ $selectedAssignment->id }}">
                    <input type="hidden" name="q" value="{{ $filters['q'] ?? '' }}">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">No</th>
                                    <th scope="col">NIS</th>
                                    <th scope="col">Siswa</th>
                                    @foreach ($components as $component)
                                        <th scope="col" class="text-nowrap">
                                            {{ $component->nama_komponen }}
                                            <span class="d-block small text-secondary">
                                                {{ number_format((float) $component->bobot, 0, ',', '.') }}%
                                            </span>
                                        </th>
                                    @endforeach
                                    <th scope="col" class="text-nowrap">Nilai Akhir</th>
                                    <th scope="col">Predikat</th>
                                    <th scope="col">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($members as $index => $member)
                                    @php
                                        $row = $gradeRows[$member->id];
                                        $isActiveMember = $member->status === 'aktif';
                                    @endphp
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>{{ $member->siswa->nis ?: '—' }}</td>
                                        <th scope="row">
                                            {{ $member->siswa->nama }}
                                            @if (! $isActiveMember)
                                                <span class="d-block small text-secondary">Riwayat rombel</span>
                                            @endif
                                        </th>
                                        @foreach ($components as $component)
                                            <td>
                                                @if ($isActiveMember)
                                                    <input
                                                        name="nilai[{{ $member->id }}][{{ $component->id }}]"
                                                        type="number"
                                                        min="0"
                                                        max="100"
                                                        step="0.01"
                                                        class="form-control form-control-sm teacher-grade-input"
                                                        value="{{ old('nilai.'.$member->id.'.'.$component->id, $row['scores'][$component->id]) }}"
                                                        aria-label="{{ $component->nama_komponen }} {{ $member->siswa->nama }}"
                                                    >
                                                @else
                                                    {{ $row['scores'][$component->id] ?? '—' }}
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="fw-semibold">
                                            {{ $row['final'] === null ? '—' : number_format($row['final'], 2, ',', '.') }}
                                        </td>
                                        <td>{{ $row['predicate'] ?? '—' }}</td>
                                        <td>
                                            <span @class([
                                                'badge rounded-pill',
                                                'text-bg-success' => $row['status'] === 'Tuntas',
                                                'text-bg-warning' => $row['status'] !== 'Tuntas',
                                            ])>
                                                {{ $row['status'] }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 p-3 border-top">
                        <p class="small text-secondary mb-0">
                            Nilai akhir = jumlah nilai komponen dikalikan bobot masing-masing. Predikat: A (90–100), B (80–&lt;90), C (70–&lt;80), D (&lt;70).
                        </p>
                        <button type="submit" class="btn btn-primary flex-shrink-0" @disabled(! $weightsValid)>
                            <i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>Simpan Nilai
                        </button>
                    </div>
                </form>
            @endif
        </section>
    @endif
</x-it-support-layout>
