<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Dashboard IT Support</h1>
        <p class="small mb-0 text-secondary">Ringkasan data yang tersedia pada database aktif.</p>
    </x-slot>

    @php
        $statisticIcons = [
            'users' => 'fa-solid fa-users',
            'roles' => 'fa-solid fa-user-shield',
            'positions' => 'fa-solid fa-briefcase',
            'levels' => 'fa-solid fa-layer-group',
            'teachers' => 'fa-solid fa-chalkboard-user',
            'students' => 'fa-solid fa-user-graduate',
        ];
    @endphp

    <section aria-labelledby="welcome-heading" class="it-support-welcome">
        <p class="it-support-eyebrow mb-2">Panel administrasi sistem</p>
        <h2 id="welcome-heading" class="it-support-page-title mb-2">
            Selamat datang, {{ $user->nama }}
        </h2>
        <p class="mb-0 text-secondary">
            Pantau ringkasan pengguna dan data administrasi dari satu tempat.
        </p>
    </section>

    <section aria-label="Statistik sistem" class="row g-3">
        @foreach ($statistics as $key => $statistic)
            <div class="col-12 col-sm-6 col-xl-4">
                <article class="it-support-stat-card card h-100">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-start justify-content-between gap-3">
                            <div>
                                <p class="mb-0 small fw-medium text-secondary">{{ $statistic['label'] }}</p>
                                <p class="it-support-stat-value mb-0">
                                    {{ $statistic['value'] === null ? '—' : number_format($statistic['value'], 0, ',', '.') }}
                                </p>
                            </div>
                            <span class="it-support-stat-icon d-flex align-items-center justify-content-center">
                                <i class="{{ $statisticIcons[$key] }}" aria-hidden="true"></i>
                            </span>
                        </div>
                        <div class="mt-4 border-top pt-3">
                            <span @class([
                                'badge rounded-pill',
                                'text-bg-success' => $statistic['status'] === 'available',
                                'text-bg-warning' => $statistic['status'] !== 'available',
                            ])>
                                {{ $statistic['status'] === 'available' ? 'Data aktif' : 'Belum tersedia' }}
                            </span>
                            <p class="it-support-stat-description mt-2 mb-0">{{ $statistic['description'] }}</p>
                        </div>
                    </div>
                </article>
            </div>
        @endforeach
    </section>

    <section class="it-support-notice alert mt-4 mb-0" role="note">
        <div class="d-flex gap-3">
            <span class="d-flex h-100 align-items-center justify-content-center text-primary"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></span>
            <div>
                <h3 class="h6 mb-1 fw-semibold">Informasi ketersediaan fitur</h3>
                <p class="small mb-0 lh-lg">
                    Menu yang belum memiliki route dan backend tetap nonaktif. Statistik yang sumber tabelnya belum tersedia tidak ditampilkan sebagai angka nol.
                </p>
            </div>
        </div>
    </section>
</x-it-support-layout>
