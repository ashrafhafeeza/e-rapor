<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Dashboard Kepala Sekolah</h1>
        <p class="small mb-0 text-secondary">Pantau rapor, berikan Validasi Akhir, dan terbitkan e-Rapor.</p>
    </x-slot>

    <section class="it-support-welcome mb-4" aria-labelledby="kepsek-welcome-heading">
        <p class="it-support-eyebrow mb-2">Panel Kepala Sekolah</p>
        <div class="d-flex flex-column flex-lg-row align-items-lg-end justify-content-between gap-3">
            <div>
                <h2 id="kepsek-welcome-heading" class="it-support-page-title mb-2">
                    Selamat datang, {{ $user->nama }}
                </h2>
                <p class="mb-0 text-secondary">
                    Kelola rapor untuk sekolah dan semester yang menjadi penugasan Anda.
                </p>
            </div>
            <span class="badge rounded-pill text-bg-primary align-self-start align-self-lg-center px-3 py-2">
                <i class="fa-solid fa-user-tie me-2" aria-hidden="true"></i>Kepala Sekolah
            </span>
        </div>
    </section>

    <section class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 mb-4" aria-label="Ringkasan rapor">
        <div class="col">
            <article class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <p class="small text-secondary mb-2">Data rapor</p>
                    <p class="h3 fw-semibold mb-0">{{ $statistics['reports'] }}</p>
                </div>
            </article>
        </div>
        <div class="col">
            <article class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <p class="small text-secondary mb-2">Menunggu Validasi Akhir</p>
                    <p class="h3 fw-semibold mb-0">{{ $statistics['awaiting_final_validation'] }}</p>
                </div>
            </article>
        </div>
        <div class="col">
            <article class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <p class="small text-secondary mb-2">Menunggu penerbitan e-Rapor</p>
                    <p class="h3 fw-semibold mb-0">{{ $statistics['awaiting_publication'] }}</p>
                </div>
            </article>
        </div>
        <div class="col">
            <article class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <p class="small text-secondary mb-2">e-Rapor diterbitkan</p>
                    <p class="h3 fw-semibold mb-0">{{ $statistics['published'] }}</p>
                </div>
            </article>
        </div>
    </section>

    <section aria-labelledby="kepsek-actions-heading">
        <div class="mb-3">
            <h2 id="kepsek-actions-heading" class="h6 fw-semibold mb-1">Menu Kepala Sekolah</h2>
            <p class="small text-secondary mb-0">Pilih proses rapor yang ingin Anda buka.</p>
        </div>
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
            <div class="col">
                <a href="{{ route('kepsek.report-cards.index') }}" class="text-decoration-none">
                    <article class="card h-100 border-0 shadow-sm">
                        <div class="card-body d-flex gap-3">
                            <span class="text-primary fs-4"><i class="fa-solid fa-file-lines" aria-hidden="true"></i></span>
                            <div>
                                <h3 class="h6 fw-semibold text-dark">Lihat Data Rapor</h3>
                                <p class="small text-secondary mb-0">Lihat daftar siswa dan detail nilai rapor.</p>
                            </div>
                        </div>
                    </article>
                </a>
            </div>
            <div class="col">
                <a href="{{ route('kepsek.report-cards.approvals.index') }}" class="text-decoration-none">
                    <article class="card h-100 border-0 shadow-sm">
                        <div class="card-body d-flex gap-3">
                            <span class="text-primary fs-4"><i class="fa-solid fa-file-signature" aria-hidden="true"></i></span>
                            <div>
                                <h3 class="h6 fw-semibold text-dark">Validasi Akhir</h3>
                                <p class="small text-secondary mb-0">Setujui rapor yang sudah divalidasi Wakakur.</p>
                            </div>
                        </div>
                    </article>
                </a>
            </div>
            <div class="col">
                <a href="{{ route('kepsek.report-cards.publications.index') }}" class="text-decoration-none">
                    <article class="card h-100 border-0 shadow-sm">
                        <div class="card-body d-flex gap-3">
                            <span class="text-primary fs-4"><i class="fa-solid fa-file-export" aria-hidden="true"></i></span>
                            <div>
                                <h3 class="h6 fw-semibold text-dark">Terbitkan e-Rapor</h3>
                                <p class="small text-secondary mb-0">Izinkan Wali Kelas mengunduh e-Rapor setelah Validasi Akhir.</p>
                            </div>
                        </div>
                    </article>
                </a>
            </div>
        </div>
    </section>
</x-it-support-layout>
