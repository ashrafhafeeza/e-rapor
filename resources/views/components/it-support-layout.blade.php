@props(['user'])

@php
    $isWakaPanel = $user->hasRole('Waka Kurikulum')
        && ! $user->hasRole('IT Support Yayasan')
        && ! $user->hasRole('Admin Jenjang');
    $isGuruMapelPanel = $user->hasRole('Guru Mapel')
        && ! $user->hasRole('IT Support Yayasan')
        && ! $user->hasRole('Admin Jenjang')
        && ! $user->hasRole('Waka Kurikulum');
    $isWaliKelasPanel = $user->hasRole('Wali Kelas')
        && ! $user->hasRole('IT Support Yayasan')
        && ! $user->hasRole('Admin Jenjang')
        && ! $user->hasRole('Waka Kurikulum')
        && ! $user->hasRole('Guru Mapel');
    $panelTitle = $user->hasRole('IT Support Yayasan')
        ? 'IT Support'
        : ($user->hasRole('Yayasan')
            ? 'Yayasan'
            : ($user->hasRole('Admin Jenjang')
                ? 'Admin Jenjang'
                : ($isWakaPanel
                    ? 'Waka Kurikulum'
                    : ($isGuruMapelPanel
                        ? 'Guru Mapel'
                        : ($isWaliKelasPanel ? 'Wali Kelas' : ($user->hasRole('Kepsek') ? 'Kepala Sekolah' : 'IT Support'))))));
    $usersRoute = $user->hasRole('Admin Jenjang') ? 'jenjang.users.index' : 'users.index';
    $rolesRoute = $user->hasRole('Admin Jenjang') ? 'jenjang.roles.index' : 'roles.index';
    $wakaNavigationGroups = [
        [
            'label' => 'Periode & kelas',
            'items' => [
                ['label' => 'Tahun Ajaran', 'icon' => 'fa-solid fa-calendar', 'route' => 'tahun-ajaran.index', 'active' => 'tahun-ajaran.*', 'permission' => 'academic-years.manage'],
                ['label' => 'Semester', 'icon' => 'fa-solid fa-calendar-days', 'route' => 'semester.index', 'active' => 'semester.*', 'permission' => 'semesters.manage'],
                ['label' => 'Kelas', 'icon' => 'fa-solid fa-chalkboard', 'route' => 'kelas.index', 'active' => 'kelas.*', 'permission' => 'classes.manage'],
                ['label' => 'Rombel', 'icon' => 'fa-solid fa-people-group', 'route' => 'rombel.index', 'active' => 'rombel.*', 'permission' => 'rombels.manage'],
            ],
        ],
        [
            'label' => 'Mapel & penugasan',
            'items' => [
                ['label' => 'Penugasan Guru Mapel', 'icon' => 'fa-solid fa-user-check', 'route' => 'penugasan-guru.index', 'active' => 'penugasan-guru.*', 'permission' => 'assignments.manage'],
                ['label' => 'Penugasan Wali Kelas', 'icon' => 'fa-solid fa-user-group', 'route' => 'penugasan-wali-kelas.index', 'active' => 'penugasan-wali-kelas.*', 'permission' => 'assignments.manage'],
                ['label' => 'Penugasan Kepala Sekolah', 'icon' => 'fa-solid fa-user-tie', 'route' => 'penugasan-kepala-sekolah.index', 'active' => 'penugasan-kepala-sekolah.*', 'permission' => 'assignments.manage'],
                ['label' => 'Kategori Mapel', 'icon' => 'fa-solid fa-layer-group', 'route' => 'kategori-mapel.index', 'active' => 'kategori-mapel.*', 'permission' => 'subject-categories.manage'],
                ['label' => 'Mata Pelajaran', 'icon' => 'fa-solid fa-book-open', 'route' => 'mapel.index', 'active' => 'mapel.*', 'permission' => 'subjects.manage'],
            ],
        ],
        [
            'label' => 'Penilaian & rapor',
            'items' => [
                ['label' => 'Pengaturan Rapor', 'icon' => 'fa-solid fa-file-lines', 'route' => 'pengaturan-rapor.index', 'active' => 'pengaturan-rapor.*', 'permission' => 'assignments.manage'],
                ['label' => 'Kelola KKM', 'icon' => 'fa-solid fa-bullseye', 'route' => 'kkm.index', 'active' => 'kkm.*', 'permission' => 'assignments.manage'],
                ['label' => 'Komponen Penilaian', 'icon' => 'fa-solid fa-list-check', 'route' => 'komponen-penilaian.index', 'active' => 'komponen-penilaian.*', 'permission' => 'assignments.manage'],
                ['label' => 'Validasi Awal Rapor', 'icon' => 'fa-solid fa-qrcode', 'route' => 'report-cards.initial-validation.index', 'active' => 'report-cards.initial-validation.*', 'permission' => 'report-cards.initial-validate'],
            ],
        ],
    ];
    $waliNavigationGroups = [
        [
            'label' => 'Pengelolaan Kelas',
            'items' => [
                ['label' => 'Data Nilai Siswa', 'icon' => 'fa-solid fa-user-graduate', 'route' => 'wali-kelas.data-nilai.index', 'active' => 'wali-kelas.data-nilai.*', 'permission' => 'grades.view'],
                ['label' => 'Verifikasi Kelengkapan Nilai', 'icon' => 'fa-solid fa-clipboard-check', 'route' => 'wali-kelas.verifikasi-nilai.index', 'active' => 'wali-kelas.verifikasi-nilai.*', 'permission' => 'grades.view'],
                ['label' => 'Input Absensi', 'icon' => 'fa-solid fa-calendar-check', 'route' => 'wali-kelas.absensi.index', 'active' => 'wali-kelas.absensi.*', 'permission' => 'attendance.view'],
                ['label' => 'Nilai Ekstrakurikuler', 'icon' => 'fa-solid fa-star', 'route' => 'wali-kelas.nilai-ekstrakurikuler.index', 'active' => 'wali-kelas.nilai-ekstrakurikuler.*', 'permission' => 'student-records.view'],
                ['label' => 'Data Prestasi Siswa', 'icon' => 'fa-solid fa-trophy', 'route' => 'wali-kelas.prestasi.index', 'active' => 'wali-kelas.prestasi.*', 'permission' => 'student-records.view'],
            ],
        ],
        [
            'label' => 'Sikap & Catatan',
            'items' => [
                ['label' => 'Input Sikap', 'icon' => 'fa-solid fa-heart', 'route' => 'wali-kelas.sikap.index', 'active' => 'wali-kelas.sikap.*', 'permission' => 'student-records.view'],
                ['label' => 'Catatan Wali Kelas', 'icon' => 'fa-solid fa-note-sticky', 'route' => 'wali-kelas.catatan-wali.index', 'active' => 'wali-kelas.catatan-wali.*', 'permission' => 'student-records.view'],
            ],
        ],
        [
            'label' => 'Rapor',
            'items' => [
                ['label' => 'Manual Rapor', 'icon' => 'fa-solid fa-file-lines', 'route' => 'wali-kelas.rapor-cetak.index', 'active' => 'wali-kelas.rapor-cetak.*', 'permission' => 'student-records.view'],
                ['label' => 'Generate e-Rapor', 'icon' => 'fa-solid fa-file-export', 'route' => 'wali-kelas.rapor-e.index', 'active' => 'wali-kelas.rapor-e.*', 'permission' => 'student-records.view'],
            ],
        ],
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'e-Rapor') }} - {{ $panelTitle }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
        @vite(['resources/css/it-support.css', 'resources/js/it-support.js'])
    </head>
    <body>
        <div class="it-support-shell d-flex min-vh-100 flex-column flex-md-row">
            <aside @class([
                'it-support-sidebar flex-shrink-0 text-white',
                'it-support-guru-sidebar' => $isGuruMapelPanel,
                'it-support-wali-sidebar' => $isWaliKelasPanel,
            ])>
                <div class="it-support-brand">
                    <a href="{{ route('dashboard') }}" class="d-flex align-items-center gap-3 text-decoration-none text-white">
                        <span class="it-support-brand-mark d-flex align-items-center justify-content-center rounded-3">
                            @if ($isGuruMapelPanel || $isWaliKelasPanel)
                                <i class="fa-solid fa-bolt" aria-hidden="true"></i>
                            @else
                                eR
                            @endif
                        </span>
                        <span>
                            <span class="d-block fs-5 fw-semibold">e-Rapor</span>
                            <span class="d-block small text-white-50">{{ $isGuruMapelPanel || $isWaliKelasPanel ? 'Kurikulum Merdeka' : 'Panel '.$panelTitle }}</span>
                        </span>
                    </a>
                </div>

                <nav aria-label="Navigasi {{ $panelTitle }}" class="it-support-nav d-flex flex-row flex-nowrap overflow-x-auto flex-md-column">
                    @if ($isGuruMapelPanel || $isWaliKelasPanel)
                        <div class="it-support-nav-group-label flex-shrink-0">Menu Utama</div>
                    @endif
                    @unless ($user->hasRole('Kepsek'))
                        <a href="{{ route('dashboard') }}" @class([
                            'it-support-nav-link d-flex flex-shrink-0 align-items-center gap-3 text-decoration-none',
                            'active' => request()->routeIs('dashboard'),
                        ]) @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                            <span class="it-support-nav-mark d-flex align-items-center justify-content-center"><i class="fa-solid fa-gauge-high" aria-hidden="true"></i></span>
                            <span>Dashboard</span>
                        </a>
                    @endunless

                    @if ($user->hasRole('Kepsek') && $user->can('report-cards.view'))
                        <div class="it-support-nav-group-label flex-shrink-0">Menu Kepala Sekolah</div>
                        <a href="{{ route('kepsek.report-cards.index') }}" @class([
                            'it-support-nav-link d-flex flex-shrink-0 align-items-center gap-3 text-decoration-none',
                            'active' => request()->routeIs('kepsek.report-cards.index', 'kepsek.report-cards.show'),
                        ]) @if (request()->routeIs('kepsek.report-cards.index', 'kepsek.report-cards.show')) aria-current="page" @endif>
                            <span class="it-support-nav-mark d-flex align-items-center justify-content-center"><i class="fa-solid fa-file-lines" aria-hidden="true"></i></span>
                            <span>Lihat Data Rapor</span>
                        </a>
                        @if ($user->can('report-cards.validate'))
                            <a href="{{ route('kepsek.report-cards.approvals.index') }}" @class([
                                'it-support-nav-link d-flex flex-shrink-0 align-items-center gap-3 text-decoration-none',
                                'active' => request()->routeIs('kepsek.report-cards.approvals.*'),
                            ]) @if (request()->routeIs('kepsek.report-cards.approvals.*')) aria-current="page" @endif>
                                <span class="it-support-nav-mark d-flex align-items-center justify-content-center"><i class="fa-solid fa-file-signature" aria-hidden="true"></i></span>
                                <span>Validasi Akhir</span>
                            </a>
                            <a href="{{ route('kepsek.report-cards.publications.index') }}" @class([
                                'it-support-nav-link d-flex flex-shrink-0 align-items-center gap-3 text-decoration-none',
                                'active' => request()->routeIs('kepsek.report-cards.publications.*'),
                            ]) @if (request()->routeIs('kepsek.report-cards.publications.*')) aria-current="page" @endif>
                                <span class="it-support-nav-mark d-flex align-items-center justify-content-center"><i class="fa-solid fa-file-export" aria-hidden="true"></i></span>
                                <span>Terbitkan e-Rapor</span>
                            </a>
                        @endif
                    @endif

                    @if ($isGuruMapelPanel)
                        <div class="it-support-nav-group-label flex-shrink-0">Kegiatan Mengajar</div>
                        <a href="{{ route('guru-mapel.jadwal.index') }}" @class([
                            'it-support-nav-link d-flex flex-shrink-0 align-items-center gap-3 text-decoration-none',
                            'active' => request()->routeIs('guru-mapel.jadwal.index'),
                        ]) @if (request()->routeIs('guru-mapel.jadwal.index')) aria-current="page" @endif>
                            <span class="it-support-nav-mark d-flex align-items-center justify-content-center"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i></span>
                            <span>Mengajar Saya</span>
                        </a>
                        <a href="{{ route('guru-mapel.data-siswa.index') }}" @class([
                            'it-support-nav-link d-flex flex-shrink-0 align-items-center gap-3 text-decoration-none',
                            'active' => request()->routeIs('guru-mapel.data-siswa.*'),
                        ]) @if (request()->routeIs('guru-mapel.data-siswa.*')) aria-current="page" @endif>
                            <span class="it-support-nav-mark d-flex align-items-center justify-content-center"><i class="fa-solid fa-users" aria-hidden="true"></i></span>
                            <span>Data Siswa</span>
                        </a>
                        <a href="{{ route('guru-mapel.input-nilai.index') }}" @class([
                            'it-support-nav-link d-flex flex-shrink-0 align-items-center gap-3 text-decoration-none',
                            'active' => request()->routeIs('guru-mapel.input-nilai.*'),
                        ]) @if (request()->routeIs('guru-mapel.input-nilai.*')) aria-current="page" @endif>
                            <span class="it-support-nav-mark d-flex align-items-center justify-content-center"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></span>
                            <span>Kelola Nilai</span>
                        </a>
                        <a href="{{ route('guru-mapel.kkm.index') }}" @class([
                            'it-support-nav-link d-flex flex-shrink-0 align-items-center gap-3 text-decoration-none',
                            'active' => request()->routeIs('guru-mapel.kkm.*'),
                        ]) @if (request()->routeIs('guru-mapel.kkm.*')) aria-current="page" @endif>
                            <span class="it-support-nav-mark d-flex align-items-center justify-content-center"><i class="fa-solid fa-bullseye" aria-hidden="true"></i></span>
                            <span>Kelola KKM</span>
                        </a>
                        <a href="{{ route('guru-mapel.data-nilai.index') }}" @class([
                            'it-support-nav-link d-flex flex-shrink-0 align-items-center gap-3 text-decoration-none',
                            'active' => request()->routeIs('guru-mapel.data-nilai.*'),
                        ]) @if (request()->routeIs('guru-mapel.data-nilai.*')) aria-current="page" @endif>
                            <span class="it-support-nav-mark d-flex align-items-center justify-content-center"><i class="fa-solid fa-chart-column" aria-hidden="true"></i></span>
                            <span>Data Nilai Siswa</span>
                        </a>
                    @endif

                    @if ($isWaliKelasPanel)
                        @foreach ($waliNavigationGroups as $group)
                            <div class="it-support-nav-group-label flex-shrink-0">{{ $group['label'] }}</div>
                            @foreach ($group['items'] as $item)
                                @if (isset($item['route']) && $user->can($item['permission']))
                                    <a href="{{ route($item['route']) }}" @class([
                                        'it-support-nav-link d-flex flex-shrink-0 align-items-center gap-3 text-decoration-none',
                                        'active' => request()->routeIs($item['active'] ?? $item['route']),
                                    ]) @if (request()->routeIs($item['active'] ?? $item['route'])) aria-current="page" @endif>
                                        <span class="it-support-nav-mark d-flex align-items-center justify-content-center">
                                            <i class="{{ $item['icon'] }}" aria-hidden="true"></i>
                                        </span>
                                        <span>{{ $item['label'] }}</span>
                                    </a>
                                @else
                                    <span
                                        class="it-support-nav-link disabled d-flex flex-shrink-0 align-items-center gap-3"
                                        aria-disabled="true"
                                        title="{{ $item['label'] }} segera tersedia"
                                    >
                                        <span class="it-support-nav-mark d-flex align-items-center justify-content-center">
                                            <i class="{{ $item['icon'] }}" aria-hidden="true"></i>
                                        </span>
                                        <span>{{ $item['label'] }}</span>
                                        <span class="badge rounded-pill it-support-nav-badge ms-auto">Segera</span>
                                    </span>
                                @endif
                            @endforeach
                        @endforeach
                    @endif

                    @if ($isWakaPanel)
                        @foreach ($wakaNavigationGroups as $group)
                            <div class="it-support-nav-group-label flex-shrink-0">{{ $group['label'] }}</div>
                            @foreach ($group['items'] as $item)
                                @if (isset($item['route']) && $user->can($item['permission']))
                                    <a href="{{ route($item['route']) }}" @class([
                                        'it-support-nav-link d-flex flex-shrink-0 align-items-center gap-3 text-decoration-none',
                                        'active' => request()->routeIs($item['active'] ?? $item['route']),
                                    ]) @if (request()->routeIs($item['active'] ?? $item['route'])) aria-current="page" @endif>
                                        <span class="it-support-nav-mark d-flex align-items-center justify-content-center">
                                            <i class="{{ $item['icon'] }}" aria-hidden="true"></i>
                                        </span>
                                        <span>{{ $item['label'] }}</span>
                                    </a>
                                @else
                                    <span
                                        class="it-support-nav-link disabled d-flex flex-shrink-0 align-items-center gap-3"
                                        aria-disabled="true"
                                        title="{{ $item['label'] }} segera tersedia"
                                    >
                                        <span class="it-support-nav-mark d-flex align-items-center justify-content-center">
                                            <i class="{{ $item['icon'] }}" aria-hidden="true"></i>
                                        </span>
                                        <span>{{ $item['label'] }}</span>
                                        <span class="badge rounded-pill it-support-nav-badge ms-auto">Segera</span>
                                    </span>
                                @endif
                            @endforeach
                        @endforeach
                    @endif

                    @if (! $isWakaPanel && $user->can('users.view'))
                        <a href="{{ route($usersRoute) }}" @class([
                            'it-support-nav-link d-flex flex-shrink-0 align-items-center gap-3 text-decoration-none',
                            'active' => request()->routeIs($user->hasRole('Admin Jenjang') ? 'jenjang.users.*' : 'users.*'),
                        ]) @if (request()->routeIs($user->hasRole('Admin Jenjang') ? 'jenjang.users.*' : 'users.*')) aria-current="page" @endif>
                            <span class="it-support-nav-mark d-flex align-items-center justify-content-center"><i class="fa-solid fa-users" aria-hidden="true"></i></span>
                            <span>{{ $user->hasRole('Admin Jenjang') ? 'Kelola User' : 'Data User' }}</span>
                        </a>
                    @endif

                    @if (! $isWakaPanel && $user->can('roles.view'))
                        <a href="{{ route($rolesRoute) }}" @class([
                            'it-support-nav-link d-flex flex-shrink-0 align-items-center gap-3 text-decoration-none',
                            'active' => request()->routeIs($user->hasRole('Admin Jenjang') ? 'jenjang.roles.*' : 'roles.*'),
                        ]) @if (request()->routeIs($user->hasRole('Admin Jenjang') ? 'jenjang.roles.*' : 'roles.*')) aria-current="page" @endif>
                            <span class="it-support-nav-mark d-flex align-items-center justify-content-center"><i class="fa-solid fa-user-shield" aria-hidden="true"></i></span>
                            <span>{{ $user->hasRole('Admin Jenjang') ? 'Kelola Role' : 'Data Role' }}</span>
                        </a>
                    @endif

                    @if (! $isWakaPanel && $user->can('positions.view'))
                        <a href="{{ route('jabatan.index') }}" @class([
                            'it-support-nav-link d-flex flex-shrink-0 align-items-center gap-3 text-decoration-none',
                            'active' => request()->routeIs('jabatan.*'),
                        ]) @if (request()->routeIs('jabatan.*')) aria-current="page" @endif>
                            <span class="it-support-nav-mark d-flex align-items-center justify-content-center"><i class="fa-solid fa-briefcase" aria-hidden="true"></i></span>
                            <span>Data Jabatan</span>
                        </a>
                    @endif

                    @if (! $isWakaPanel && $user->hasRole('Admin Jenjang') && $user->can('schools.view'))
                        <a href="{{ route('sekolah.index') }}" @class([
                            'it-support-nav-link d-flex flex-shrink-0 align-items-center gap-3 text-decoration-none',
                            'active' => request()->routeIs('sekolah.*'),
                        ]) @if (request()->routeIs('sekolah.*')) aria-current="page" @endif>
                            <span class="it-support-nav-mark d-flex align-items-center justify-content-center"><i class="fa-solid fa-school" aria-hidden="true"></i></span>
                            <span>Data Sekolah</span>
                        </a>
                    @endif

                    @if (! $isWakaPanel && $user->can('teachers.view'))
                        <a href="{{ route('guru.index') }}" @class([
                            'it-support-nav-link d-flex flex-shrink-0 align-items-center gap-3 text-decoration-none',
                            'active' => request()->routeIs('guru.*'),
                        ]) @if (request()->routeIs('guru.*')) aria-current="page" @endif>
                            <span class="it-support-nav-mark d-flex align-items-center justify-content-center"><i class="fa-solid fa-chalkboard-user" aria-hidden="true"></i></span>
                            <span>Data Guru</span>
                        </a>
                    @endif

                    @if (! $isWakaPanel && ! $isWaliKelasPanel && $user->can('students.view'))
                        <a href="{{ route('siswa.index') }}" @class([
                            'it-support-nav-link d-flex flex-shrink-0 align-items-center gap-3 text-decoration-none',
                            'active' => request()->routeIs('siswa.*'),
                        ]) @if (request()->routeIs('siswa.*')) aria-current="page" @endif>
                            <span class="it-support-nav-mark d-flex align-items-center justify-content-center"><i class="fa-solid fa-user-graduate" aria-hidden="true"></i></span>
                            <span>Data Siswa</span>
                        </a>
                    @endif

                    @if (! $isWakaPanel && $user->can('levels.view'))
                        <a href="{{ route('jenjang.index') }}" @class([
                            'it-support-nav-link d-flex flex-shrink-0 align-items-center gap-3 text-decoration-none',
                            'active' => request()->routeIs('jenjang.*'),
                        ]) @if (request()->routeIs('jenjang.*')) aria-current="page" @endif>
                            <span class="it-support-nav-mark d-flex align-items-center justify-content-center"><i class="fa-solid fa-layer-group" aria-hidden="true"></i></span>
                            <span>Data Jenjang</span>
                        </a>
                    @endif

                    @if (! $isWakaPanel && $user->can('backups.view'))
                        <a href="{{ route('maintenance.backups.index') }}" @class([
                            'it-support-nav-link d-flex flex-shrink-0 align-items-center gap-3 text-decoration-none',
                            'active' => request()->routeIs('maintenance.backups.*'),
                        ]) @if (request()->routeIs('maintenance.backups.*')) aria-current="page" @endif>
                            <span class="it-support-nav-mark d-flex align-items-center justify-content-center"><i class="fa-solid fa-database" aria-hidden="true"></i></span>
                            <span>Backup</span>
                        </a>
                    @endif
                    @if (! $isGuruMapelPanel && ! $isWaliKelasPanel)
                        <button
                            type="button"
                            class="it-support-nav-link d-flex w-100 flex-shrink-0 align-items-center gap-3 border-0 bg-transparent text-start"
                            data-bs-toggle="modal"
                            data-bs-target="#profileSettingsModal"
                            aria-haspopup="dialog"
                            aria-controls="profileSettingsModal"
                        >
                            <span class="it-support-nav-mark d-flex align-items-center justify-content-center"><i class="fa-solid fa-user" aria-hidden="true"></i></span>
                            <span>Profil akun</span>
                        </button>
                    @endif
                </nav>

                @if ($isGuruMapelPanel || $isWaliKelasPanel)
                    <div @class([
                        'it-support-guru-sidebar-footer' => $isGuruMapelPanel,
                        'it-support-wali-sidebar-footer' => $isWaliKelasPanel,
                    ])>
                        <div class="d-flex align-items-center gap-2 px-2 pb-2">
                            <span class="it-support-avatar d-flex flex-shrink-0 align-items-center justify-content-center rounded-circle">
                                {{ mb_strtoupper(mb_substr($user->nama, 0, 1)) }}
                            </span>
                            <span class="it-support-nav-label d-flex flex-column text-truncate">
                                <span class="small fw-semibold text-truncate">{{ $user->nama }}</span>
                                <span class="small text-white-50 text-truncate">{{ $isWaliKelasPanel ? 'Wali Kelas' : 'Guru Mata Pelajaran' }}</span>
                            </span>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="it-support-nav-link d-flex w-100 align-items-center gap-3 border-0 bg-transparent text-start">
                                <span class="it-support-nav-mark d-flex align-items-center justify-content-center"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i></span>
                                <span>Logout</span>
                            </button>
                        </form>
                    </div>
                @else
                    <div class="it-support-logout">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="it-support-nav-link d-flex w-100 align-items-center gap-3 border-0 bg-transparent text-start">
                                <span class="it-support-nav-mark d-flex align-items-center justify-content-center"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i></span>
                                <span>Logout</span>
                            </button>
                        </form>
                    </div>
                @endif

                @if (! $isGuruMapelPanel && ! $isWaliKelasPanel)
                    <div class="it-support-sidebar-note d-none d-md-block">
                    @if ($isWakaPanel)
                        Kelola periode, kelas, mata pelajaran, penugasan, dan pengaturan akademik sekolah.
                    @else
                        Kelola data dan akses akun sesuai permission Anda.
                    @endif
                    </div>
                @endif
            </aside>

            <div class="it-support-content flex-grow-1">
                <header class="it-support-topbar d-flex align-items-center justify-content-between gap-3">
                    <x-academic-period-indicator :context="$academicContext ?? []" />
                    <button
                        type="button"
                        class="d-none d-sm-flex flex-shrink-0 align-items-center gap-3 border-0 bg-transparent p-0 text-start"
                        data-bs-toggle="modal"
                        data-bs-target="#profileSettingsModal"
                        aria-label="Kelola profil akun"
                        aria-haspopup="dialog"
                        aria-controls="profileSettingsModal"
                    >
                        @if ($user->foto_profil)
                            <img
                                src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($user->foto_profil) }}"
                                alt=""
                                class="it-support-avatar rounded-circle object-fit-cover"
                            >
                        @else
                            <span class="it-support-avatar d-flex align-items-center justify-content-center rounded-circle">
                                {{ mb_strtoupper(mb_substr($user->nama, 0, 1)) }}
                            </span>
                        @endif
                        <span class="it-support-user-name">
                            <span class="d-block text-truncate fw-semibold">{{ $user->nama }}</span>
                            <span class="d-block small text-secondary">Profil akun</span>
                        </span>
                    </button>
                </header>

                <main class="it-support-main container-fluid">
                    <div class="it-support-page-heading mb-4">{{ $header }}</div>
                    {{ $slot }}
                </main>
            </div>
        </div>
        @include('profile.partials.settings-popout', ['user' => $user])
    </body>
</html>
