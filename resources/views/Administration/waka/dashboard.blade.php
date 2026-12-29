<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Dashboard Waka Kurikulum</h1>
        <p class="small mb-0 text-secondary">Kelola persiapan akademik dan konfigurasi rapor sekolah.</p>
    </x-slot>

    @php
        $featureGroups = [
            [
                'id' => 'periode-rombel',
                'label' => 'Periode dan rombongan belajar',
                'description' => 'Siapkan periode akademik dan susunan kelas sekolah.',
                'features' => [
                    [
                        'label' => 'Tahun Ajaran',
                        'icon' => 'fa-solid fa-calendar',
                        'description' => 'Atur periode tahun ajaran yang digunakan sekolah.',
                        'route' => 'tahun-ajaran.index',
                        'permission' => 'academic-years.manage',
                    ],
                    [
                        'label' => 'Semester',
                        'icon' => 'fa-solid fa-calendar-days',
                        'description' => 'Kelola semester dalam tahun ajaran.',
                        'route' => 'semester.index',
                        'permission' => 'semesters.manage',
                    ],
                    [
                        'label' => 'Kelas',
                        'icon' => 'fa-solid fa-chalkboard',
                        'description' => 'Kelola nama kelas dan tingkat sesuai jenjang yang ditugaskan.',
                        'route' => 'kelas.index',
                        'permission' => 'classes.manage',
                    ],
                    [
                        'label' => 'Rombel',
                        'icon' => 'fa-solid fa-people-group',
                        'description' => 'Atur rombel, periode, dan wali kelas.',
                        'route' => 'rombel.index',
                        'permission' => 'rombels.manage',
                    ],
                ],
            ],
            [
                'id' => 'mapel-penugasan',
                'label' => 'Mata pelajaran dan penugasan',
                'description' => 'Atur daftar mapel dan pembagian tanggung jawab guru.',
                'features' => [
                    [
                        'label' => 'Penugasan Guru Mapel',
                        'icon' => 'fa-solid fa-user-check',
                        'description' => 'Tetapkan guru mata pelajaran pada rombel dan semester.',
                        'route' => 'penugasan-guru.index',
                        'permission' => 'assignments.manage',
                    ],
                    [
                        'label' => 'Penugasan Wali Kelas',
                        'icon' => 'fa-solid fa-user-group',
                        'description' => 'Tetapkan wali kelas untuk setiap rombel dan lihat riwayatnya.',
                        'route' => 'penugasan-wali-kelas.index',
                        'permission' => 'assignments.manage',
                    ],
                    [
                        'label' => 'Kategori Mapel',
                        'icon' => 'fa-solid fa-layer-group',
                        'description' => 'Kelompokkan mata pelajaran sesuai kurikulum sekolah.',
                        'route' => 'kategori-mapel.index',
                        'permission' => 'subject-categories.manage',
                    ],
                    [
                        'label' => 'Mata Pelajaran',
                        'icon' => 'fa-solid fa-book-open',
                        'description' => 'Kelola daftar mata pelajaran yang digunakan.',
                        'route' => 'mapel.index',
                        'permission' => 'subjects.manage',
                    ],
                ],
            ],
            [
                'id' => 'penilaian-rapor',
                'label' => 'Penilaian dan rapor',
                'description' => 'Siapkan aturan penilaian dan format rapor sekolah.',
                'features' => [
                    [
                        'label' => 'Pengaturan Rapor',
                        'icon' => 'fa-solid fa-file-lines',
                        'description' => 'Atur identitas kepala sekolah dan penerbitan rapor per sekolah.',
                        'route' => 'pengaturan-rapor.index',
                        'permission' => 'assignments.manage',
                    ],
                    [
                        'label' => 'Kelola KKM',
                        'icon' => 'fa-solid fa-bullseye',
                        'description' => 'Atur KKM mata pelajaran pada rombel dan semester.',
                        'route' => 'kkm.index',
                        'permission' => 'assignments.manage',
                    ],
                    [
                        'label' => 'Komponen Penilaian',
                        'icon' => 'fa-solid fa-list-check',
                        'description' => 'Atur komponen yang digunakan dalam penilaian.',
                        'route' => 'komponen-penilaian.index',
                        'permission' => 'assignments.manage',
                    ],
                    [
                        'label' => 'Validasi Awal Rapor',
                        'icon' => 'fa-solid fa-qrcode',
                        'description' => 'Periksa kelengkapan rapor dan terbitkan QR Signature Awal.',
                        'route' => 'report-cards.initial-validation.index',
                        'permission' => 'report-cards.initial-validate',
                    ],
                ],
            ],
        ];
    @endphp

    <section class="it-support-welcome" aria-labelledby="waka-welcome-heading">
        <p class="it-support-eyebrow mb-2">Panel pengelolaan akademik</p>
        <div class="d-flex flex-column flex-lg-row align-items-lg-end justify-content-between gap-3">
            <div>
                <h2 id="waka-welcome-heading" class="it-support-page-title mb-2">
                    Selamat datang, {{ $user->nama }}
                </h2>
                <p class="mb-0 text-secondary">
                    Siapkan data akademik sekolah sebagai dasar penugasan guru, penilaian, dan rapor.
                </p>
            </div>
            <span class="badge rounded-pill text-bg-primary align-self-start align-self-lg-center px-3 py-2">
                <i class="fa-solid fa-user-tie me-2" aria-hidden="true"></i>Waka Kurikulum
            </span>
        </div>
    </section>

    <section class="it-support-notice alert mb-4" role="note" aria-label="Status ketersediaan fitur">
        <div class="d-flex gap-3">
            <span class="d-flex h-100 align-items-center justify-content-center text-primary">
                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
            </span>
            <div>
                <h2 class="h6 mb-1 fw-semibold">Pengelolaan akademik tersedia</h2>
                <p class="small mb-0 lh-lg">
                    Kelola periode, rombel, penugasan guru, KKM, dan identitas penerbitan rapor untuk sekolah pada jenjang yang ditugaskan.
                </p>
            </div>
        </div>
    </section>

    @foreach ($featureGroups as $featureGroup)
        <section class="mb-4" aria-labelledby="{{ $featureGroup['id'] }}-heading">
            <div class="d-flex flex-column flex-sm-row align-items-sm-end justify-content-between gap-2 mb-3">
                <div>
                    <h2 id="{{ $featureGroup['id'] }}-heading" class="h6 fw-semibold mb-1">
                        {{ $featureGroup['label'] }}
                    </h2>
                    <p class="small text-secondary mb-0">{{ $featureGroup['description'] }}</p>
                </div>
                <span class="small text-secondary">{{ count($featureGroup['features']) }} fitur</span>
            </div>

            <div class="row g-3">
                @foreach ($featureGroup['features'] as $feature)
                    <div class="col-12 col-md-6 col-xl-4">
                        @if (isset($feature['route']) && $user->can($feature['permission']))
                            <a href="{{ route($feature['route']) }}" class="waka-feature-link text-decoration-none">
                        @endif
                        <article class="waka-feature-card card h-100">
                            <div class="card-body d-flex flex-column p-4">
                                <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                                    <span class="waka-feature-icon d-flex align-items-center justify-content-center">
                                        <i class="{{ $feature['icon'] }}" aria-hidden="true"></i>
                                    </span>
                                    @if (isset($feature['route']) && $user->can($feature['permission']))
                                        <span class="badge rounded-pill text-bg-success">Kelola</span>
                                    @else
                                        <span class="badge rounded-pill text-bg-secondary">Belum tersedia</span>
                                    @endif
                                </div>
                                <h3 class="h6 fw-semibold mb-2">{{ $feature['label'] }}</h3>
                                <p class="small text-secondary mb-0">{{ $feature['description'] }}</p>
                            </div>
                        </article>
                        @if (isset($feature['route']) && $user->can($feature['permission']))
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach
</x-it-support-layout>
