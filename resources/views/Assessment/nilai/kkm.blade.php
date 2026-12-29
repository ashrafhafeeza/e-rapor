<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Pengaturan KKM</h1>
        <p class="small mb-0 text-secondary">Atur batas ketuntasan untuk mata pelajaran dan rombel yang ditugaskan kepada Anda.</p>
    </x-slot>

    @php
        $unconfiguredAssignments = $assignments
            ->filter(fn ($assignment) => $assignment->mapelRombel->nilai_kkm === null)
            ->values();
    @endphp

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <p class="mb-1 fw-semibold">Periksa kembali pengaturan KKM.</p>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @if ($teacherProfileMissing)
        <div class="alert alert-warning" role="status">
            Profil guru belum terhubung ke akun ini. Hubungi administrator agar KKM penugasan dapat ditampilkan.
        </div>
    @endif

    <section class="card border-0 shadow-sm mb-3" aria-labelledby="add-teacher-kkm-heading">
        <div class="card-body p-3 p-lg-4">
            <div class="d-flex align-items-center gap-3 mb-3">
                <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center flex-shrink-0">
                    <i class="fa-solid fa-bullseye" aria-hidden="true"></i>
                </span>
                <div>
                    <h2 id="add-teacher-kkm-heading" class="h6 fw-semibold mb-1">Tambah Pengaturan KKM</h2>
                    <p class="small text-secondary mb-0">Sekolah, semester, mapel, dan rombel mengikuti penugasan Anda.</p>
                </div>
            </div>

            @if ($unconfiguredAssignments->isEmpty())
                <p class="small text-secondary mb-0">
                    Semua penugasan aktif Anda sudah memiliki pengaturan KKM.
                </p>
            @else
                <form method="POST" action="{{ route('guru-mapel.kkm.store') }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-12 col-lg-6">
                        <label for="new-kkm-assignment" class="form-label small fw-semibold">Penugasan Mengajar</label>
                        <select id="new-kkm-assignment" name="penugasan" class="form-select" required>
                            <option value="">Pilih mapel dan rombel</option>
                            @foreach ($unconfiguredAssignments as $assignment)
                                <option value="{{ $assignment->id }}" @selected((string) old('penugasan') === (string) $assignment->id)>
                                    {{ $assignment->mapelRombel->mapel->nama_mapel }}
                                    · {{ $assignment->mapelRombel->rombel->nama_rombel }}
                                    · {{ $assignment->mapelRombel->semester->nama_semester }}
                                    · {{ $assignment->mapelRombel->semester->tahunAjaran->nama_tahun_ajaran }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <label for="new-kkm-value" class="form-label small fw-semibold">Nilai KKM</label>
                        <input
                            id="new-kkm-value"
                            name="nilai_kkm"
                            type="number"
                            min="0"
                            max="100"
                            step="0.01"
                            value="{{ old('nilai_kkm') }}"
                            class="form-control"
                            placeholder="Contoh: 75"
                            required
                        >
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3 d-grid">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Tambah KKM
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </section>

    <section class="card border-0 shadow-sm" aria-labelledby="teacher-kkm-list-heading">
        <div class="card-header bg-white border-bottom p-3 p-lg-4">
            <h2 id="teacher-kkm-list-heading" class="h6 fw-semibold mb-1">Daftar KKM</h2>
            <p class="small text-secondary mb-0">{{ $assignments->count() }} penugasan aktif</p>
        </div>

        @if ($assignments->isEmpty())
            <div class="card-body py-5 text-center">
                <h3 class="h6 fw-semibold">Belum ada penugasan aktif</h3>
                <p class="small text-secondary mb-0">Penugasan mengajar Anda akan muncul setelah diatur Waka Kurikulum.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">No</th>
                            <th scope="col">Tahun Ajaran</th>
                            <th scope="col">Semester</th>
                            <th scope="col">Kelas / Rombel</th>
                            <th scope="col">Mata Pelajaran</th>
                            <th scope="col">Nilai KKM</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end"><span class="visually-hidden">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($assignments as $index => $assignment)
                            @php
                                $mapelRombel = $assignment->mapelRombel;
                                $kkmIsActive = $mapelRombel->nilai_kkm !== null && $mapelRombel->status_kkm === 'aktif';
                            @endphp
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $mapelRombel->semester->tahunAjaran->nama_tahun_ajaran }}</td>
                                <td>{{ $mapelRombel->semester->nama_semester }}</td>
                                <td>
                                    {{ $mapelRombel->rombel->kelas->nama_kelas }}
                                    {{ $mapelRombel->rombel->nama_rombel }}
                                </td>
                                <th scope="row">{{ $mapelRombel->mapel->nama_mapel }}</th>
                                <td>
                                    <form method="POST" action="{{ route('guru-mapel.kkm.update', $assignment) }}" class="d-flex align-items-center gap-1">
                                        @csrf
                                        @method('PUT')
                                        <label for="kkm-value-{{ $assignment->id }}" class="visually-hidden">
                                            Nilai KKM {{ $mapelRombel->mapel->nama_mapel }}
                                        </label>
                                        <input
                                            id="kkm-value-{{ $assignment->id }}"
                                            name="nilai_kkm"
                                            type="number"
                                            min="0"
                                            max="100"
                                            step="0.01"
                                            value="{{ $mapelRombel->nilai_kkm }}"
                                            class="form-control form-control-sm teacher-kkm-input"
                                            required
                                        >
                                        <button type="submit" class="btn btn-sm btn-outline-primary" aria-label="Simpan KKM {{ $mapelRombel->mapel->nama_mapel }}">
                                            <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    @if ($mapelRombel->nilai_kkm === null)
                                        <span class="badge rounded-pill text-bg-secondary">Belum diatur</span>
                                    @else
                                        <span @class([
                                            'badge rounded-pill',
                                            'text-bg-success' => $kkmIsActive,
                                            'text-bg-secondary' => ! $kkmIsActive,
                                        ])>
                                            {{ $kkmIsActive ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('guru-mapel.kkm.status', $assignment) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status_kkm" value="{{ $kkmIsActive ? 'nonaktif' : 'aktif' }}">
                                        <button
                                            type="submit"
                                            class="btn btn-sm {{ $kkmIsActive ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                            aria-label="{{ $kkmIsActive ? 'Nonaktifkan' : 'Aktifkan' }} KKM {{ $mapelRombel->mapel->nama_mapel }}"
                                            @disabled($mapelRombel->nilai_kkm === null)
                                        >
                                            <i class="fa-solid {{ $kkmIsActive ? 'fa-ban' : 'fa-check' }}" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-it-support-layout>
