<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Penugasan Wali Kelas</h1>
        <p class="small mb-0 text-secondary">Kelola guru yang bertanggung jawab atas setiap rombel.</p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->hasAny(['wali_kelas_user_id', 'tahun_ajaran_id', 'semester_id']))
        <div class="alert alert-danger" role="alert">
            <p class="mb-1 fw-semibold">Periksa kembali data penugasan wali kelas.</p>
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @if ($total > 0 && $waliKelass->isEmpty())
        <div class="alert alert-warning" role="status">Belum ada guru aktif dengan jabatan Wali Kelas pada sekolah dan jenjang yang menjadi wewenang Anda.</div>
    @endif

    <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
        <nav class="nav nav-pills gap-2" aria-label="Jenis penugasan">
            <a class="nav-link" href="{{ route('penugasan-guru.index') }}">Guru Mapel</a>
            <a class="nav-link active" href="{{ route('penugasan-wali-kelas.index') }}" aria-current="page">Wali Kelas</a>
            <a class="nav-link" href="{{ route('penugasan-kepala-sekolah.index') }}">Kepala Sekolah</a>
        </nav>
    </div>

    <section class="row g-3 mb-4" aria-label="Ringkasan penugasan wali kelas">
        <div class="col-12 col-md-6">
            <article class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <span class="it-support-stat-icon d-flex align-items-center justify-content-center flex-shrink-0"><i class="fa-solid fa-people-group" aria-hidden="true"></i></span>
                    <div>
                        <p class="small text-secondary mb-1">Total Rombel</p>
                        <p class="h4 fw-semibold mb-0">{{ $total }}</p>
                        <p class="small text-secondary mb-0">Sesuai semester terpilih</p>
                    </div>
                </div>
            </article>
        </div>
        <div class="col-12 col-md-6">
            <article class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <span class="it-support-stat-icon d-flex align-items-center justify-content-center flex-shrink-0 bg-warning-subtle text-warning-emphasis"><i class="fa-solid fa-user-clock" aria-hidden="true"></i></span>
                    <div>
                        <p class="small text-secondary mb-1">Belum Ditugaskan</p>
                        <p class="h4 fw-semibold mb-0">{{ $unassigned }}</p>
                        <p class="small text-secondary mb-0">Rombel tanpa Wali Kelas aktif</p>
                    </div>
                </div>
            </article>
        </div>
    </section>

    <section class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
                <div>
                    <h2 class="h6 fw-semibold mb-1">Daftar Penugasan</h2>
                    <p class="small text-secondary mb-0">{{ $rombels->total() }} rombel pada semester terpilih</p>
                </div>
                <form method="GET" action="{{ route('penugasan-wali-kelas.index') }}" class="row g-2 align-items-end">
                    <div class="col-12 col-sm-4">
                        <label for="wali-year-filter" class="visually-hidden">Tahun Ajaran</label>
                        <select id="wali-year-filter" name="tahun_ajaran_id" class="form-select" data-wali-year-filter>
                            <option value="">Pilih tahun ajaran</option>
                            @foreach ($tahunAjarans as $tahunAjaran)
                                <option value="{{ $tahunAjaran->id }}" @selected((string) ($filters['tahun_ajaran_id'] ?? '') === (string) $tahunAjaran->id)>
                                    {{ $tahunAjaran->nama_tahun_ajaran }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-sm-3">
                        <label for="wali-semester-filter" class="visually-hidden">Semester</label>
                        <select id="wali-semester-filter" name="semester_id" class="form-select" data-wali-semester-filter>
                            <option value="">Pilih semester</option>
                            @foreach ($semesters as $semester)
                                <option value="{{ $semester->id }}" data-tahun-ajaran-id="{{ $semester->tahun_ajaran_id }}" @selected((string) ($filters['semester_id'] ?? '') === (string) $semester->id)>
                                    {{ $semester->nama_semester }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-sm-3">
                        <label for="wali-search" class="visually-hidden">Cari kelas atau guru</label>
                        <input id="wali-search" name="q" type="search" value="{{ $filters['q'] ?? '' }}" maxlength="100" class="form-control" placeholder="Cari kelas / guru...">
                    </div>
                    <div class="col-12 col-sm-2 d-flex gap-2">
                        <button type="submit" class="btn btn-outline-primary flex-grow-1">Filter</button>
                        <a href="{{ route('penugasan-wali-kelas.index') }}" class="btn btn-outline-secondary" aria-label="Reset filter"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i></a>
                    </div>
                </form>
            </div>

            @if ($rombels->isEmpty())
                <div class="py-5 text-center">
                    <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3"><i class="fa-solid fa-people-group" aria-hidden="true"></i></span>
                    <h3 class="h6 fw-semibold">Belum ada rombel pada periode ini</h3>
                    <p class="small text-secondary mb-0">Pilih semester lain atau siapkan rombel terlebih dahulu.</p>
                </div>
            @else
                <div class="d-flex flex-column gap-3">
                    @foreach ($rombels as $rombel)
                        @php
                            $waliKelasAktif = $rombel->wali_kelas_aktif_count > 0;
                            $currentAssignment = $rombel->userJabatan;
                            $currentTeacher = $currentAssignment?->user?->guru?->nama ?? $currentAssignment?->user?->nama;
                            $schoolTeachers = $waliKelass->where('sekolah_id', $rombel->sekolah_id);
                            $history = $rombel->assignmentHistory ?? collect();
                        @endphp
                        <article class="border rounded-3 p-3 p-md-4">
                            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                                <div>
                                    <h3 class="h6 fw-semibold mb-2">{{ $rombel->kelas->nama_kelas }} {{ $rombel->nama_rombel }}</h3>
                                    <p class="small mb-1 {{ $waliKelasAktif ? 'text-success' : 'text-warning-emphasis' }}">
                                        <i class="fa-solid {{ $waliKelasAktif ? 'fa-circle-check' : 'fa-circle-exclamation' }} me-1" aria-hidden="true"></i>
                                        Wali Kelas: {{ $waliKelasAktif ? ($currentTeacher ?? 'Belum ditugaskan') : 'Belum ditugaskan' }}
                                    </p>
                                    @if (! $waliKelasAktif && $currentTeacher)
                                        <p class="small text-secondary mb-1">Data lama: {{ $currentTeacher }}</p>
                                    @endif
                                    <p class="small text-secondary mb-2">{{ $rombel->sekolah->nama_sekolah }}</p>
                                    <details class="small">
                                        <summary class="text-primary">Riwayat penugasan ({{ $history->count() }})</summary>
                                        @if ($history->isNotEmpty())
                                            <ul class="mt-2 mb-0 ps-3">
                                                @foreach ($history as $historyRombel)
                                                    <li>
                                                        {{ $historyRombel->semester->tahunAjaran->nama_tahun_ajaran }} / {{ $historyRombel->semester->nama_semester }}:
                                                        {{ $historyRombel->userJabatan?->user?->guru?->nama ?? $historyRombel->userJabatan?->user?->nama ?? 'Belum ditugaskan' }}
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @else
                                            <p class="text-secondary mt-2 mb-0">Belum ada riwayat dari periode sebelumnya.</p>
                                        @endif
                                    </details>
                                </div>
                                <div class="flex-shrink-0">
                                    @if ($schoolTeachers->isNotEmpty())
                                        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#waliClassModal{{ $rombel->id }}">
                                            <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>{{ $waliKelasAktif ? 'Ubah Wali Kelas' : 'Tugaskan' }}
                                        </button>
                                    @else
                                        <button type="button" class="btn btn-outline-secondary" disabled>Tidak ada guru tersedia</button>
                                    @endif
                                </div>
                            </div>
                        </article>

                        @if ($schoolTeachers->isNotEmpty())
                            <div class="modal fade" id="waliClassModal{{ $rombel->id }}" tabindex="-1" aria-labelledby="waliClassModalLabel{{ $rombel->id }}" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <form method="POST" action="{{ route('penugasan-wali-kelas.store', $rombel) }}">
                                            @csrf
                                            <div class="modal-header">
                                                <div>
                                                    <h2 class="modal-title fs-5" id="waliClassModalLabel{{ $rombel->id }}">Tugaskan Wali Kelas</h2>
                                                    <p class="small text-secondary mb-0">{{ $rombel->kelas->nama_kelas }} {{ $rombel->nama_rombel }} — {{ $rombel->semester->nama_semester }}</p>
                                                </div>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                            </div>
                                            <div class="modal-body">
                                                <label for="wali-teacher-{{ $rombel->id }}" class="form-label">Guru <span class="text-danger">*</span></label>
                                                <select id="wali-teacher-{{ $rombel->id }}" name="wali_kelas_user_id" class="form-select" required>
                                                    <option value="">Pilih wali kelas</option>
                                                    @foreach ($schoolTeachers as $teacher)
                                                        <option value="{{ $teacher->user_id }}" @selected((int) $currentAssignment?->user_id === (int) $teacher->user_id)>
                                                            {{ trim($teacher->gelar_depan.' '.$teacher->nama.' '.$teacher->gelar_belakang) }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>Simpan Penugasan</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
                <div class="pt-3">{{ $rombels->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </section>
</x-it-support-layout>
