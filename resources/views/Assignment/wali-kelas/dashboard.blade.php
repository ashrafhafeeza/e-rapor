<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Dashboard Wali Kelas</h1>
        <p class="small mb-0 text-secondary">Kelola informasi kelas dan siswa pada periode akademik aktif.</p>
    </x-slot>

    @php
        $menuItems = [
            [
                'label' => 'Dashboard',
                'description' => 'Ringkasan ruang kerja.',
                'icon' => 'fa-solid fa-house',
                'tone' => 'blue',
                'route' => 'dashboard',
            ],
            [
                'label' => 'Data Nilai Siswa',
                'description' => 'Lihat nilai siswa pada rombel yang diampu.',
                'icon' => 'fa-solid fa-user-graduate',
                'tone' => 'purple',
                'route' => 'wali-kelas.data-nilai.index',
            ],
            [
                'label' => 'Verifikasi Kelengkapan Nilai',
                'description' => 'Pantau kelengkapan nilai rombel.',
                'icon' => 'fa-solid fa-clipboard-check',
                'tone' => 'green',
                'route' => 'wali-kelas.verifikasi-nilai.index',
            ],
            [
                'label' => 'Input Absensi',
                'description' => 'Rekap kehadiran siswa pada rombel.',
                'icon' => 'fa-solid fa-calendar-check',
                'tone' => 'orange',
                'route' => 'wali-kelas.absensi.index',
            ],
            [
                'label' => 'Nilai Ekstrakurikuler',
                'description' => 'Kelola kegiatan dan penilaian siswa.',
                'icon' => 'fa-solid fa-star',
                'tone' => 'pink',
                'route' => 'wali-kelas.nilai-ekstrakurikuler.index',
            ],
            [
                'label' => 'Data Prestasi Siswa',
                'description' => 'Catat pencapaian siswa.',
                'icon' => 'fa-solid fa-trophy',
                'tone' => 'amber',
                'route' => 'wali-kelas.prestasi.index',
            ],
            [
                'label' => 'Input Sikap',
                'description' => 'Nilai spiritual dan sosial siswa.',
                'icon' => 'fa-solid fa-heart',
                'tone' => 'teal',
                'route' => 'wali-kelas.sikap.index',
            ],
            [
                'label' => 'Catatan Wali Kelas',
                'description' => 'Catatan perkembangan siswa.',
                'icon' => 'fa-solid fa-note-sticky',
                'tone' => 'cyan',
                'route' => 'wali-kelas.catatan-wali.index',
            ],
            [
                'label' => 'Manual Rapor',
                'description' => 'Pantau persetujuan dan cetak rapor yang sudah disahkan.',
                'icon' => 'fa-solid fa-file-lines',
                'tone' => 'indigo',
                'route' => 'wali-kelas.rapor-cetak.index',
            ],
            [
                'label' => 'Generate e-Rapor',
                'description' => 'Unduh e-Rapor PDF per siswa yang sudah disahkan.',
                'icon' => 'fa-solid fa-file-export',
                'tone' => 'slate',
                'route' => 'wali-kelas.rapor-e.index',
            ],
        ];
    @endphp

    <section class="wali-dashboard-welcome mb-3" aria-labelledby="wali-welcome-heading">
        <span class="wali-dashboard-welcome-icon" aria-hidden="true">
            <i class="fa-solid fa-house-user"></i>
        </span>
        <div>
            <h2 id="wali-welcome-heading" class="h6 fw-semibold mb-1">Selamat datang di ruang kerja Wali Kelas</h2>
            @if ($totalRombels > 0)
                <p class="small mb-0">
                    Anda mendampingi {{ number_format($totalRombels, 0, ',', '.') }} rombel dengan
                    {{ number_format($totalStudents, 0, ',', '.') }} siswa aktif. Pantau kelas yang Anda ampu
                    dan lihat ringkasan nilai siswa.
                </p>
            @else
                <p class="small mb-0">Belum ada rombel aktif yang ditugaskan kepada Anda pada periode ini. Hubungi Waka Kurikulum untuk informasi penugasan.</p>
            @endif
        </div>
    </section>

    <section class="wali-dashboard-menu card border-0 shadow-sm" aria-labelledby="wali-menu-heading">
        <header class="card-header bg-white border-bottom p-3 p-lg-4">
            <h2 id="wali-menu-heading" class="h6 fw-semibold mb-1">Menu Wali Kelas</h2>
            <p class="small text-secondary mb-0">Pilih menu yang ingin Anda gunakan.</p>
        </header>

        <div class="card-body p-3">
            <div class="row g-2">
                @foreach ($menuItems as $menuItem)
                    <div class="col-12 col-md-6">
                        @if (isset($menuItem['route']))
                            <a
                                href="{{ route($menuItem['route']) }}"
                                class="wali-dashboard-menu-link text-decoration-none"
                                aria-current="page"
                            >
                        @else
                            <div
                                class="wali-dashboard-menu-link is-disabled"
                                aria-disabled="true"
                                title="Fitur ini belum tersedia"
                            >
                        @endif
                        <article class="wali-dashboard-menu-item d-flex align-items-center gap-3">
                            <span @class(['wali-dashboard-menu-icon', 'wali-dashboard-menu-icon--'.$menuItem['tone']])>
                                <i class="{{ $menuItem['icon'] }}" aria-hidden="true"></i>
                            </span>
                            <div class="flex-grow-1">
                                <h3 class="small fw-semibold mb-1">
                                    {{ $menuItem['label'] }}
                                    @if (! isset($menuItem['route']))
                                        <span class="visually-hidden">, belum tersedia</span>
                                    @endif
                                </h3>
                                <p class="small text-secondary mb-0">{{ $menuItem['description'] }}</p>
                            </div>
                            @if (isset($menuItem['route']))
                                <i class="fa-solid fa-chevron-right small text-secondary" aria-hidden="true"></i>
                            @else
                                <i class="fa-solid fa-lock small text-secondary" aria-hidden="true"></i>
                            @endif
                        </article>
                        @if (isset($menuItem['route']))
                            </a>
                        @else
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </section>
</x-it-support-layout>
