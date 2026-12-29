<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Data Siswa</h1>
        <p class="small mb-0 text-secondary">Daftar siswa dari rombel yang terdaftar pada penugasan mengajar aktif Anda.</p>
    </x-slot>

    @if ($teacherProfileMissing)
        <div class="alert alert-warning" role="status">
            Profil guru belum terhubung ke akun ini. Hubungi administrator agar data siswa dapat ditampilkan.
        </div>
    @endif

    <section class="card border-0 shadow-sm" aria-labelledby="student-list-heading">
        <div class="card-header bg-white border-bottom p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div>
                    <h2 id="student-list-heading" class="h6 fw-semibold mb-1">Daftar Siswa</h2>
                    <p class="small text-secondary mb-0">
                        @if ($students)
                            {{ $students->total() }} siswa dari rombel yang Anda ajar
                        @else
                            Data siswa sesuai penugasan Anda
                        @endif
                    </p>
                </div>
                @if ($students)
                    <form method="GET" action="{{ route('guru-mapel.data-siswa.index') }}" class="d-flex gap-2">
                        <label for="teacher-student-search" class="visually-hidden">Cari nama, NIS, atau NISN</label>
                        <input
                            id="teacher-student-search"
                            name="q"
                            type="search"
                            value="{{ $filters['q'] ?? '' }}"
                            maxlength="100"
                            class="form-control"
                            placeholder="Cari nama, NIS, atau NISN"
                        >
                        <button type="submit" class="btn btn-outline-primary" aria-label="Cari siswa">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        </button>
                    </form>
                @endif
            </div>
        </div>

        @if (! $students || $students->isEmpty())
            <div class="card-body py-5 text-center">
                <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3">
                    <i class="fa-solid fa-user-graduate" aria-hidden="true"></i>
                </span>
                <h3 class="h6 fw-semibold">
                    {{ $teacherProfileMissing ? 'Profil guru belum tersedia' : 'Belum ada siswa pada penugasan Anda' }}
                </h3>
                <p class="small text-secondary mb-0">
                    {{ $teacherProfileMissing ? 'Hubungi administrator untuk menghubungkan profil guru.' : 'Siswa aktif dari rombel yang Anda ajar akan ditampilkan di sini.' }}
                </p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">No</th>
                            <th scope="col">NIS</th>
                            <th scope="col">NISN</th>
                            <th scope="col">Nama Siswa</th>
                            <th scope="col">L/P</th>
                            <th scope="col">Rombel</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end"><span class="visually-hidden">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($students as $index => $member)
                            <tr>
                                <td>{{ $students->firstItem() + $index }}</td>
                                <td>{{ $member->siswa->nis ?: '—' }}</td>
                                <td>{{ $member->siswa->nisn ?: '—' }}</td>
                                <td class="fw-semibold">
                                    <span class="d-inline-flex align-items-center gap-2">
                                        <span class="it-support-student-avatar d-inline-flex align-items-center justify-content-center rounded-circle">
                                            {{ mb_strtoupper(mb_substr($member->siswa->nama, 0, 1)) }}
                                        </span>
                                        {{ $member->siswa->nama }}
                                    </span>
                                </td>
                                <td>{{ $member->siswa->jenis_kelamin }}</td>
                                <td>
                                    {{ $member->rombel->kelas->nama_kelas }}
                                    {{ $member->rombel->nama_rombel }}
                                </td>
                                <td>
                                    <span class="small text-success fw-semibold">
                                        <i class="fa-solid fa-circle small me-1" aria-hidden="true"></i>Aktif
                                    </span>
                                </td>
                                <td class="text-end">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-primary"
                                        data-bs-toggle="modal"
                                        data-bs-target="#recordDetailModal"
                                        data-record-title="Detail Siswa"
                                        data-record-details="{{ json_encode([
                                            ['label' => 'Nama siswa', 'value' => $member->siswa->nama],
                                            ['label' => 'NIS', 'value' => $member->siswa->nis],
                                            ['label' => 'NISN', 'value' => $member->siswa->nisn],
                                            ['label' => 'Jenis kelamin', 'value' => $member->siswa->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan'],
                                            ['label' => 'Kelas', 'value' => $member->rombel->kelas->nama_kelas],
                                            ['label' => 'Rombel', 'value' => $member->rombel->nama_rombel],
                                            ['label' => 'Semester', 'value' => $member->rombel->semester->nama_semester],
                                            ['label' => 'Tahun ajaran', 'value' => $member->rombel->semester->tahunAjaran->nama_tahun_ajaran],
                                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                        aria-label="Lihat detail {{ $member->siswa->nama }}"
                                    >
                                        <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-body border-top">{{ $students->links('pagination::bootstrap-5') }}</div>
        @endif
    </section>

    @include('Administration._record-detail-popout')
</x-it-support-layout>
