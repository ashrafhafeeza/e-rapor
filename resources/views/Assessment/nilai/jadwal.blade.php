<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Mengajar Saya</h1>
        <p class="small mb-0 text-secondary">Daftar mata pelajaran dan rombel yang ditugaskan kepada Anda.</p>
    </x-slot>

    @if ($teacherProfileMissing)
        <div class="alert alert-warning" role="status">
            Profil guru belum terhubung ke akun ini. Hubungi administrator agar penugasan mengajar dapat ditampilkan.
        </div>
    @endif

    <section class="card border-0 shadow-sm" aria-labelledby="teaching-list-heading">
        <div class="card-header bg-white border-bottom p-4">
            <h2 id="teaching-list-heading" class="h6 fw-semibold mb-1">Daftar Mengajar</h2>
            <p class="small text-secondary mb-0">{{ $assignments->count() }} penugasan terdaftar</p>
        </div>

        @if ($assignments->isEmpty())
            <div class="card-body py-5 text-center">
                <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3">
                    <i class="fa-solid fa-calendar-xmark" aria-hidden="true"></i>
                </span>
                <h3 class="h6 fw-semibold">Belum ada penugasan mengajar</h3>
                <p class="small text-secondary mb-0">Penugasan aktif dari Waka Kurikulum akan muncul di sini.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Mata Pelajaran</th>
                            <th scope="col">Rombel</th>
                            <th scope="col">Semester</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($assignments as $mengajar)
                            <tr>
                                <td class="fw-semibold">{{ $mengajar->mapelRombel->mapel->nama_mapel }}</td>
                                <td>
                                    {{ $mengajar->mapelRombel->rombel->kelas->nama_kelas }}
                                    {{ $mengajar->mapelRombel->rombel->nama_rombel }}
                                </td>
                                <td>
                                    {{ $mengajar->mapelRombel->semester->nama_semester }}
                                    <span class="d-block small text-secondary">
                                        {{ $mengajar->mapelRombel->semester->tahunAjaran->nama_tahun_ajaran }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge rounded-pill text-bg-success">Aktif</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-it-support-layout>
