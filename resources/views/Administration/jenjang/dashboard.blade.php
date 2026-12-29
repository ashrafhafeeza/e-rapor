<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Dashboard Admin Jenjang</h1>
        <p class="small mb-0 text-secondary">Ringkasan data sesuai jenjang yang ditugaskan kepada Anda.</p>
    </x-slot>

    <section aria-labelledby="welcome-heading" class="it-support-welcome">
        <p class="it-support-eyebrow mb-2">Panel Admin Jenjang</p>
        <h2 id="welcome-heading" class="it-support-page-title mb-2">
            Selamat datang, {{ $user->nama }}
        </h2>
        <p class="mb-0 text-secondary">
            Informasi pada dashboard ini dibatasi ke jenjang aktif yang ditugaskan kepada akun Anda.
        </p>
    </section>

    @if ($jenjang)
        <section class="card border-0 shadow-sm mb-4" aria-labelledby="assigned-jenjang-heading">
            <div class="card-body d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 p-4">
                <div>
                    <p class="small fw-medium text-secondary mb-1">Jenjang Anda</p>
                    <h2 id="assigned-jenjang-heading" class="h5 fw-semibold mb-1">{{ $jenjang->nama_jenjang }}</h2>
                    <p class="small text-secondary mb-0">
                        {{ $jenjang->deskripsi ?: 'Jenjang yang ditugaskan untuk pengelolaan data.' }}
                    </p>
                </div>
                <span class="badge rounded-pill text-bg-primary align-self-start align-self-sm-center">
                    {{ $jenjang->kode_jenjang }}
                </span>
            </div>
        </section>

        @php
            $statisticIcons = [
                'schools' => 'fa-solid fa-school',
                'teachers' => 'fa-solid fa-chalkboard-user',
                'students' => 'fa-solid fa-user-graduate',
            ];
        @endphp

        <section aria-label="Statistik jenjang" class="row g-3">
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
    @else
        <section class="card border-0 shadow-sm" aria-labelledby="no-jenjang-heading">
            <div class="card-body p-5 text-center">
                <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3">
                    <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                </span>
                <h2 id="no-jenjang-heading" class="h6 fw-semibold">Belum ada jenjang ditugaskan</h2>
                <p class="small text-secondary mb-0">
                    Hubungi IT Support agar akun Anda diberi penugasan jenjang.
                </p>
            </div>
        </section>
    @endif

    <section class="card border-0 shadow-sm mt-4" aria-labelledby="quick-links-heading">
        <div class="card-body p-4">
            <h2 id="quick-links-heading" class="h6 fw-semibold mb-3">Akses cepat</h2>
            <div class="d-flex flex-wrap gap-2">
                @if ($user->can('positions.view'))
                    <a href="{{ route('jabatan.index') }}" class="btn btn-outline-primary">
                        <i class="fa-solid fa-briefcase me-2" aria-hidden="true"></i>
                        Data Jabatan
                    </a>
                @endif
                @if ($user->can('schools.view'))
                    <a href="{{ route('sekolah.index') }}" class="btn btn-outline-primary">
                        <i class="fa-solid fa-school me-2" aria-hidden="true"></i>
                        Data Sekolah
                    </a>
                @endif
                @if ($user->can('teachers.view'))
                    <a href="{{ route('guru.index') }}" class="btn btn-outline-primary">
                        <i class="fa-solid fa-chalkboard-user me-2" aria-hidden="true"></i>
                        Data Guru
                    </a>
                @endif
                @if ($user->can('students.view'))
                    <a href="{{ route('siswa.index') }}" class="btn btn-outline-primary">
                        <i class="fa-solid fa-user-graduate me-2" aria-hidden="true"></i>
                        Data Siswa
                    </a>
                @endif
                @if ($user->can('users.view'))
                    <a href="{{ route('jenjang.users.index') }}" class="btn btn-outline-primary">
                        <i class="fa-solid fa-users me-2" aria-hidden="true"></i>
                        Kelola User
                    </a>
                @endif
                @if ($user->can('roles.view'))
                    <a href="{{ route('jenjang.roles.index') }}" class="btn btn-outline-primary">
                        <i class="fa-solid fa-user-shield me-2" aria-hidden="true"></i>
                        Kelola Role
                    </a>
                @endif
            </div>
        </div>
    </section>

    <section class="it-support-notice alert mt-4 mb-0" role="note">
        <div class="d-flex gap-3">
            <span class="d-flex h-100 align-items-center justify-content-center text-primary">
                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
            </span>
            <div>
                <h2 class="h6 mb-1 fw-semibold">Informasi ketersediaan data</h2>
                <p class="small mb-0 lh-lg">
                    Ringkasan sekolah, guru, dan siswa hanya dihitung dari sumber data yang tersedia dan dalam lingkup jenjang Anda.
                </p>
            </div>
        </div>
    </section>
</x-it-support-layout>
