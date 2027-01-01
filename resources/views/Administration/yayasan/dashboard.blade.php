<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Dashboard Yayasan</h1>
        <p class="small mb-0 text-secondary">Pemantauan data akademik seluruh sekolah di bawah naungan yayasan.</p>
    </x-slot>

    @php
        $features = [
            [
                'label' => 'Monitoring Dashboard',
                'description' => 'Ringkasan kondisi data yayasan.',
                'icon' => 'fa-solid fa-gauge-high',
                'href' => '#ringkasan-dashboard',
            ],
            [
                'label' => 'Monitoring Data Sekolah',
                'description' => 'Lihat daftar sekolah yang terdaftar.',
                'icon' => 'fa-solid fa-school',
                'href' => $user->can('schools.view') ? route('sekolah.index') : null,
            ],
            [
                'label' => 'Monitoring Data Guru',
                'description' => 'Lihat data guru dari seluruh sekolah.',
                'icon' => 'fa-solid fa-chalkboard-user',
                'href' => $user->can('teachers.view') ? route('guru.index') : null,
            ],
            [
                'label' => 'Monitoring Data Siswa',
                'description' => 'Lihat data siswa dari seluruh sekolah.',
                'icon' => 'fa-solid fa-user-graduate',
                'href' => $user->can('students.view') ? route('siswa.index') : null,
            ],
            [
                'label' => 'Monitoring Nilai',
                'description' => 'Pantau jumlah data nilai yang tersimpan.',
                'icon' => 'fa-solid fa-chart-column',
                'href' => '#monitoring-nilai',
            ],
            [
                'label' => 'Monitoring e-Rapor',
                'description' => 'Pantau rapor dan penerbitan e-Rapor.',
                'icon' => 'fa-solid fa-file-circle-check',
                'href' => '#monitoring-erapor',
            ],
            [
                'label' => 'Lihat Laporan',
                'description' => 'Lihat rekapitulasi data yayasan.',
                'icon' => 'fa-solid fa-file-lines',
                'href' => '#laporan',
            ],
        ];
        $statisticIcons = [
            'schools' => 'fa-solid fa-school',
            'teachers' => 'fa-solid fa-chalkboard-user',
            'students' => 'fa-solid fa-user-graduate',
            'grades' => 'fa-solid fa-chart-column',
            'report_cards' => 'fa-solid fa-file-lines',
            'published_erapor' => 'fa-solid fa-file-circle-check',
        ];
    @endphp

    <section id="ringkasan-dashboard" aria-labelledby="welcome-heading" class="it-support-welcome">
        <p class="it-support-eyebrow mb-2">Panel pemantauan yayasan</p>
        <h2 id="welcome-heading" class="it-support-page-title mb-2">
            Selamat datang, {{ $user->nama }}
        </h2>
        <p class="mb-0 text-secondary">
            Pantau sekolah, tenaga pendidik, peserta didik, nilai, dan e-Rapor dari satu tempat.
        </p>
    </section>

    <section aria-label="Fitur monitoring yayasan" class="row g-3 mb-4">
        @foreach ($features as $feature)
            <div class="col-12 col-sm-6 col-xl-4">
                @if ($feature['href'])
                    <a href="{{ $feature['href'] }}" class="waka-feature-link text-decoration-none">
                @else
                    <div class="waka-feature-link text-decoration-none">
                @endif
                    <article class="waka-feature-card card h-100">
                        <div class="card-body d-flex align-items-center gap-3 p-3">
                            <span class="waka-feature-icon d-flex align-items-center justify-content-center">
                                <i class="{{ $feature['icon'] }}" aria-hidden="true"></i>
                            </span>
                            <span>
                                <span class="d-block fw-semibold text-dark">{{ $feature['label'] }}</span>
                                <span class="small text-secondary">{{ $feature['description'] }}</span>
                            </span>
                        </div>
                    </article>
                @if ($feature['href'])
                    </a>
                @else
                    </div>
                @endif
            </div>
        @endforeach
    </section>

    <section id="monitoring-nilai" aria-labelledby="grades-heading" class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="d-flex align-items-start justify-content-between gap-3">
                <div>
                    <p class="it-support-eyebrow mb-1">Assessment</p>
                    <h2 id="grades-heading" class="h5 fw-semibold mb-1">Monitoring Nilai</h2>
                    <p class="small text-secondary mb-0">Jumlah data nilai siswa yang tersimpan.</p>
                </div>
                <span class="it-support-stat-icon d-flex align-items-center justify-content-center">
                    <i class="{{ $statisticIcons['grades'] }}" aria-hidden="true"></i>
                </span>
            </div>
            <p class="it-support-stat-value mb-0">
                {{ $statistics['grades']['value'] === null ? '—' : number_format($statistics['grades']['value'], 0, ',', '.') }}
            </p>
            <p class="it-support-stat-description mt-2 mb-0">{{ $statistics['grades']['description'] }}</p>
        </div>
    </section>

    <section id="monitoring-erapor" aria-labelledby="erapor-heading" class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                <div>
                    <p class="it-support-eyebrow mb-1">ReportCard</p>
                    <h2 id="erapor-heading" class="h5 fw-semibold mb-1">Monitoring e-Rapor</h2>
                    <p class="small text-secondary mb-0">Ringkasan rapor dan penerbitan e-Rapor.</p>
                </div>
                <span class="it-support-stat-icon d-flex align-items-center justify-content-center">
                    <i class="{{ $statisticIcons['published_erapor'] }}" aria-hidden="true"></i>
                </span>
            </div>
            <div class="row g-3">
                @foreach (['report_cards', 'published_erapor'] as $key)
                    <div class="col-12 col-sm-6">
                        <article class="it-support-stat-card card h-100">
                            <div class="card-body p-3">
                                <p class="small fw-medium text-secondary mb-1">{{ $statistics[$key]['label'] }}</p>
                                <p class="it-support-stat-value mt-2 mb-0">
                                    {{ $statistics[$key]['value'] === null ? '—' : number_format($statistics[$key]['value'], 0, ',', '.') }}
                                </p>
                                <p class="it-support-stat-description mt-2 mb-0">{{ $statistics[$key]['description'] }}</p>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section id="laporan" aria-labelledby="report-heading" class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h2 id="report-heading" class="h5 fw-semibold mb-1">Laporan Ringkasan Yayasan</h2>
            <p class="small text-secondary mb-3">Rekapitulasi dihitung dari data yang tersedia dan dapat diakses.</p>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Data</th>
                            <th scope="col">Jumlah</th>
                            <th scope="col">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($statistics as $statistic)
                            <tr>
                                <th scope="row">{{ $statistic['label'] }}</th>
                                <td class="fw-semibold">
                                    {{ $statistic['value'] === null ? '—' : number_format($statistic['value'], 0, ',', '.') }}
                                </td>
                                <td class="small text-secondary">{{ $statistic['description'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</x-it-support-layout>
