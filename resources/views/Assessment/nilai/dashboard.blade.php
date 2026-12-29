<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Dashboard Guru Mapel</h1>
        <p class="small mb-0 text-secondary">Kelola siswa, nilai, dan KKM untuk setiap penugasan mengajar Anda.</p>
    </x-slot>

    @php
        $subjectCount = $assignments->pluck('mapelRombel.mapel_id')->filter()->unique()->count();
        $activeKkmCount = $assignments->filter(fn ($mengajar) => $mengajar->mapelRombel->nilai_kkm !== null
            && $mengajar->mapelRombel->status_kkm === 'aktif')->count();
    @endphp

    <section class="it-support-welcome" aria-labelledby="guru-mapel-welcome-heading">
        <p class="it-support-eyebrow mb-2">Panel penilaian akademik</p>
        <div class="d-flex flex-column flex-lg-row align-items-lg-end justify-content-between gap-3">
            <div>
                <h2 id="guru-mapel-welcome-heading" class="it-support-page-title mb-2">
                    Selamat datang, {{ $user->nama }}
                </h2>
                <p class="mb-0 text-secondary">
                    Akses daftar siswa, pengelolaan nilai, dan pengaturan KKM sesuai mata pelajaran yang Anda ampu.
                </p>
            </div>
            <span class="badge rounded-pill text-bg-primary align-self-start align-self-lg-center px-3 py-2">
                <i class="fa-solid fa-chalkboard-user me-2" aria-hidden="true"></i>Guru Mapel
            </span>
        </div>
    </section>

    @if ($teacherProfileMissing)
        <div class="alert alert-warning" role="status">
            Profil guru belum terhubung ke akun ini. Hubungi administrator agar penugasan mengajar dapat ditampilkan.
        </div>
    @endif

    <section aria-label="Ringkasan penugasan" class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-4">
            <article class="it-support-stat-card card h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start justify-content-between gap-3">
                        <div>
                            <p class="mb-0 small fw-medium text-secondary">Penugasan aktif</p>
                            <p class="it-support-stat-value mb-0">{{ $assignments->count() }}</p>
                        </div>
                        <span class="it-support-stat-icon d-flex align-items-center justify-content-center">
                            <i class="fa-solid fa-book-open" aria-hidden="true"></i>
                        </span>
                    </div>
                    <p class="it-support-stat-description mt-3 mb-0">Mapel dan rombel yang ditugaskan kepada Anda.</p>
                </div>
            </article>
        </div>
        <div class="col-12 col-sm-6 col-xl-4">
            <article class="it-support-stat-card card h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start justify-content-between gap-3">
                        <div>
                            <p class="mb-0 small fw-medium text-secondary">Mata pelajaran</p>
                            <p class="it-support-stat-value mb-0">{{ $subjectCount }}</p>
                        </div>
                        <span class="it-support-stat-icon d-flex align-items-center justify-content-center">
                            <i class="fa-solid fa-book" aria-hidden="true"></i>
                        </span>
                    </div>
                    <p class="it-support-stat-description mt-3 mb-0">Mapel berbeda dalam penugasan aktif Anda.</p>
                </div>
            </article>
        </div>
        <div class="col-12 col-sm-6 col-xl-4">
            <article class="it-support-stat-card card h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start justify-content-between gap-3">
                        <div>
                            <p class="mb-0 small fw-medium text-secondary">KKM aktif</p>
                            <p class="it-support-stat-value mb-0">{{ $activeKkmCount }}</p>
                        </div>
                        <span class="it-support-stat-icon d-flex align-items-center justify-content-center">
                            <i class="fa-solid fa-bullseye" aria-hidden="true"></i>
                        </span>
                    </div>
                    <p class="it-support-stat-description mt-3 mb-0">KKM yang sudah ditetapkan pada penugasan Anda.</p>
                </div>
            </article>
        </div>
    </section>

    <section id="teacher-assignments" aria-labelledby="teacher-assignments-heading">
        <div class="d-flex flex-column flex-sm-row align-items-sm-end justify-content-between gap-2 mb-3">
            <div>
                <h2 id="teacher-assignments-heading" class="h6 fw-semibold mb-1">Penugasan Mengajar</h2>
                <p class="small text-secondary mb-0">Pilih penugasan untuk melihat siswa, mengelola nilai, atau mengatur KKM.</p>
            </div>
            <span class="small text-secondary">{{ $assignments->count() }} penugasan</span>
        </div>

        @forelse ($assignments as $mengajar)
            <article class="card border-0 shadow-sm mb-3">
                <div class="card-body p-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between gap-3">
                        <div class="d-flex align-items-start gap-3">
                            <span class="waka-feature-icon d-flex flex-shrink-0 align-items-center justify-content-center">
                                <i class="fa-solid fa-book-open" aria-hidden="true"></i>
                            </span>
                            <div>
                                <h3 class="h6 fw-semibold mb-1">{{ $mengajar->mapelRombel->mapel->nama_mapel }}</h3>
                                <p class="small text-secondary mb-1">
                                    Rombel {{ $mengajar->mapelRombel->rombel->nama_rombel }}
                                </p>
                                <p class="small text-secondary mb-0">
                                    {{ $mengajar->mapelRombel->semester->nama_semester }}
                                    · {{ $mengajar->mapelRombel->semester->tahunAjaran->nama_tahun_ajaran }}
                                </p>
                            </div>
                        </div>
                        <div class="text-md-end">
                            <p class="small text-secondary mb-1">KKM</p>
                            @if ($mengajar->mapelRombel->nilai_kkm !== null && $mengajar->mapelRombel->status_kkm === 'aktif')
                                <span class="badge rounded-pill text-bg-success">
                                    {{ number_format((float) $mengajar->mapelRombel->nilai_kkm, 2, ',', '.') }}
                                </span>
                            @else
                                <span class="badge rounded-pill text-bg-secondary">Belum diatur</span>
                            @endif
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-4 border-top pt-3">
                        <a href="{{ route('guru-mapel.data-siswa.index') }}" class="btn btn-sm btn-outline-primary">
                            <i class="fa-solid fa-users me-2" aria-hidden="true"></i>Daftar Siswa
                        </a>
                        <a href="{{ route('guru-mapel.input-nilai.index', ['penugasan' => $mengajar->id]) }}" class="btn btn-sm btn-primary">
                            <i class="fa-solid fa-pen-to-square me-2" aria-hidden="true"></i>Kelola Nilai
                        </a>
                        <a href="{{ route('guru-mapel.kkm.index') }}" class="btn btn-sm btn-outline-primary">
                            <i class="fa-solid fa-bullseye me-2" aria-hidden="true"></i>Kelola KKM
                        </a>
                    </div>
                </div>
            </article>
        @empty
            <div class="card border-0 shadow-sm">
                <div class="card-body py-5 text-center">
                    <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3">
                        <i class="fa-solid fa-calendar-xmark" aria-hidden="true"></i>
                    </span>
                    <h3 class="h6 fw-semibold">Belum ada penugasan mengajar aktif</h3>
                    <p class="small text-secondary mb-0">Hubungi Waka Kurikulum untuk mengatur penugasan mata pelajaran Anda.</p>
                </div>
            </div>
        @endforelse
    </section>
</x-it-support-layout>
