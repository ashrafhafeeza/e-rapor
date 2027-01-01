<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Penugasan Guru Mapel</h1>
        <p class="small mb-0 text-secondary">Atur guru, rombel, mata pelajaran, dan semester mengajar.</p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->hasAny(['mengajar', 'guru_id', 'tahun_ajaran_id', 'semester_id', 'rombel_id', 'mapel_id', 'status']))
        <div class="alert alert-danger" role="alert">
            <p class="mb-1 fw-semibold">Periksa kembali data penugasan.</p>
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
        <nav class="nav nav-pills gap-2" aria-label="Jenis penugasan">
            <a class="nav-link active" href="{{ route('penugasan-guru.index') }}" aria-current="page">Guru Mapel</a>
            <a class="nav-link" href="{{ route('penugasan-wali-kelas.index') }}">Wali Kelas</a>
            <a class="nav-link" href="{{ route('penugasan-kepala-sekolah.index') }}">Kepala Sekolah</a>
        </nav>
        <button type="button" class="btn btn-primary flex-shrink-0" data-bs-toggle="modal" data-bs-target="#teacherAssignmentModal" data-create-trigger>
            <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Tambah Penugasan
        </button>
    </div>

    @if (! $canCreate)
        <div class="alert alert-info" role="status">
            Lengkapi data guru, tahun ajaran, semester, rombel, dan mata pelajaran yang aktif agar penugasan dapat disimpan.
        </div>
    @endif

    <section class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <form method="GET" action="{{ route('penugasan-guru.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-4">
                    <label for="assignment-year-filter" class="form-label">Tahun Ajaran</label>
                    <select id="assignment-year-filter" name="tahun_ajaran_id" class="form-select">
                        <option value="">Semua tahun ajaran</option>
                        @foreach ($tahunAjarans as $tahunAjaran)
                            <option value="{{ $tahunAjaran->id }}" @selected((string) ($filters['tahun_ajaran_id'] ?? '') === (string) $tahunAjaran->id)>
                                {{ $tahunAjaran->nama_tahun_ajaran }} — {{ $tahunAjaran->sekolah->nama_sekolah }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label for="assignment-semester-filter" class="form-label">Semester</label>
                    <select id="assignment-semester-filter" name="semester_id" class="form-select">
                        <option value="">Semua semester</option>
                        @foreach ($semesters as $semester)
                            <option value="{{ $semester->id }}" data-tahun-ajaran-id="{{ $semester->tahun_ajaran_id }}" @selected((string) ($filters['semester_id'] ?? '') === (string) $semester->id)>
                                {{ $semester->nama_semester }} — {{ $semester->tahunAjaran->nama_tahun_ajaran }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label for="assignment-search" class="form-label">Cari guru / rombel / mapel</label>
                    <input id="assignment-search" name="q" type="search" value="{{ $filters['q'] ?? '' }}" maxlength="100" class="form-control" placeholder="Ketik kata kunci">
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-outline-primary flex-grow-1">Filter</button>
                    <a href="{{ route('penugasan-guru.index') }}" class="btn btn-outline-secondary" aria-label="Reset filter">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    </a>
                </div>
            </form>
        </div>
    </section>

    <section class="card border-0 shadow-sm" aria-labelledby="teacher-assignment-list-heading">
        <div class="card-body p-4">
            <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
                <div>
                    <h2 id="teacher-assignment-list-heading" class="h6 fw-semibold mb-1">Daftar Penugasan</h2>
                    <p class="small text-secondary mb-0">{{ $mengajars->total() }} penugasan pada filter ini</p>
                </div>
            </div>
            @if ($mengajars->isEmpty())
                <div class="py-5 text-center">
                    <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3"><i class="fa-solid fa-user-check" aria-hidden="true"></i></span>
                    <h3 class="h6 fw-semibold">Belum ada penugasan guru mapel</h3>
                    <p class="small text-secondary mb-0">Pilih Tambah Penugasan untuk membagi mata pelajaran ke guru dan rombel.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Guru</th>
                                <th scope="col">Rombel</th>
                                <th scope="col">Mata Pelajaran</th>
                                <th scope="col">Periode</th>
                                <th scope="col">Status</th>
                                <th scope="col"><span class="visually-hidden">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($mengajars as $mengajar)
                                <tr>
                                    <td class="fw-semibold">{{ $mengajar->penugasanGuru->guru->nama }}</td>
                                    <td>{{ $mengajar->mapelRombel->rombel->nama_rombel }}</td>
                                    <td>{{ $mengajar->mapelRombel->mapel->nama_mapel }}</td>
                                    <td>
                                        {{ $mengajar->mapelRombel->semester->nama_semester }}
                                        <span class="d-block small text-secondary">
                                            {{ $mengajar->mapelRombel->semester->tahunAjaran->nama_tahun_ajaran }}
                                        </span>
                                    </td>
                                    <td>
                                        <span @class(['badge rounded-pill', 'text-bg-success' => $mengajar->status === 'aktif', 'text-bg-secondary' => $mengajar->status !== 'aktif'])>
                                            {{ ucfirst($mengajar->status) }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-2">
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-primary"
                                                data-bs-toggle="modal"
                                                data-bs-target="#teacherAssignmentModal"
                                                data-mode="edit"
                                                data-record-id="{{ $mengajar->id }}"
                                                data-action="{{ route('mengajar.update', $mengajar) }}"
                                                data-guru-id="{{ $mengajar->penugasanGuru->guru_id }}"
                                                data-tahun-ajaran-id="{{ $mengajar->mapelRombel->semester->tahun_ajaran_id }}"
                                                data-semester-id="{{ $mengajar->mapelRombel->semester_id }}"
                                                data-rombel-id="{{ $mengajar->mapelRombel->rombel_id }}"
                                                data-mapel-id="{{ $mengajar->mapelRombel->mapel_id }}"
                                                data-status="{{ $mengajar->status }}"
                                                aria-label="Ubah penugasan {{ $mengajar->penugasanGuru->guru->nama }} — {{ $mengajar->mapelRombel->mapel->nama_mapel }} — {{ $mengajar->mapelRombel->rombel->nama_rombel }}"
                                            >
                                                <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                            </button>
                                            <form method="POST" action="{{ route('mengajar.status', $mengajar) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="{{ $mengajar->status === 'aktif' ? 'nonaktif' : 'aktif' }}">
                                                <button type="submit" class="btn btn-sm {{ $mengajar->status === 'aktif' ? 'btn-outline-secondary' : 'btn-outline-success' }}">
                                                    {{ $mengajar->status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="modal"
                                                data-bs-target="#teacherAssignmentDeleteModal"
                                                data-action="{{ route('mengajar.destroy', $mengajar) }}"
                                                data-delete-name="{{ $mengajar->penugasanGuru->guru->nama }} — {{ $mengajar->mapelRombel->mapel->nama_mapel }} — {{ $mengajar->mapelRombel->rombel->nama_rombel }}"
                                                aria-label="Hapus penugasan {{ $mengajar->penugasanGuru->guru->nama }} — {{ $mengajar->mapelRombel->mapel->nama_mapel }} — {{ $mengajar->mapelRombel->rombel->nama_rombel }}"
                                            >
                                                <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="pt-3">{{ $mengajars->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </section>

    <div
        class="modal fade"
        id="teacherAssignmentModal"
        tabindex="-1"
        aria-labelledby="teacherAssignmentModalLabel"
        aria-hidden="true"
        data-teacher-assignment-modal
        data-can-create="{{ $canCreate ? 'true' : 'false' }}"
        data-restore-input="{{ $errors->hasAny(['guru_id', 'tahun_ajaran_id', 'semester_id', 'rombel_id', 'mapel_id', 'status']) || ($errors->has('mengajar') && old('_mode') === 'edit') ? 'true' : 'false' }}"
        data-old-mode="{{ old('_mode', 'create') }}"
        data-old-id="{{ old('_record_id', '') }}"
        data-old-guru-id="{{ old('guru_id', '') }}"
        data-old-tahun-ajaran-id="{{ old('tahun_ajaran_id', '') }}"
        data-old-semester-id="{{ old('semester_id', '') }}"
        data-old-rombel-id="{{ old('rombel_id', '') }}"
        data-old-mapel-id="{{ old('mapel_id', '') }}"
        data-old-status="{{ old('status', 'aktif') }}"
    >
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                    <form method="POST" action="{{ route('penugasan-guru.store') }}" data-teacher-assignment-form data-store-action="{{ route('penugasan-guru.store') }}" data-update-action-template="{{ route('mengajar.update', '__MENGAJAR_ID__') }}">
                        @csrf
                        <input type="hidden" name="_method" value="POST" data-assignment-method>
                        <input type="hidden" name="_mode" value="create" data-assignment-mode>
                        <input type="hidden" name="_record_id" value="" data-assignment-record-id>
                        <div class="modal-header align-items-center gap-3">
                            <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="fa-solid fa-chalkboard-user" aria-hidden="true"></i></span>
                            <div class="flex-grow-1">
                                <h2 class="modal-title fs-5" id="teacherAssignmentModalLabel" data-assignment-title>Tambah Penugasan Guru</h2>
                                <p class="small text-secondary mb-0">Pilih guru dan periode penugasan mengajar.</p>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            @if (! $canCreate)
                                <div class="alert alert-info" role="status">
                                    Data master belum lengkap. Lengkapi guru, tahun ajaran, semester, rombel, dan mata pelajaran aktif sebelum menyimpan penugasan.
                                </div>
                            @endif
                            <div class="row g-3">
                                <div class="col-12">
                                    <label for="assignment-guru" class="form-label">Guru <span class="text-danger">*</span></label>
                                    <select id="assignment-guru" name="guru_id" class="form-select @error('guru_id') is-invalid @enderror" required data-assignment-guru>
                                        <option value="">Pilih guru</option>
                                        @foreach ($guruList as $guru)
                                            <option value="{{ $guru->id }}" data-sekolah-id="{{ $guru->sekolah_id }}" data-jenjang-id="{{ $guru->sekolah->jenjang_id }}" data-status="{{ $guru->user->status === 'aktif' && $guru->user->roles->contains('name', 'Guru Mapel') ? 'aktif' : 'nonaktif' }}">
                                                                {{ trim($guru->gelar_depan.' '.$guru->nama.' '.$guru->gelar_belakang) }} — {{ $guru->sekolah->nama_sekolah }}{{ $guru->user->status !== 'aktif' ? ' (Nonaktif)' : (! $guru->user->roles->contains('name', 'Guru Mapel') ? ' (Role tidak sesuai)' : '') }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('guru_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="assignment-year" class="form-label">Tahun Ajaran <span class="text-danger">*</span></label>
                                    <select id="assignment-year" name="tahun_ajaran_id" class="form-select @error('tahun_ajaran_id') is-invalid @enderror" required data-assignment-year>
                                        <option value="">Pilih tahun ajaran</option>
                                        @foreach ($tahunAjarans as $tahunAjaran)
                                            <option value="{{ $tahunAjaran->id }}" data-sekolah-id="{{ $tahunAjaran->sekolah_id }}">
                                                {{ $tahunAjaran->nama_tahun_ajaran }} — {{ $tahunAjaran->sekolah->nama_sekolah }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('tahun_ajaran_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="assignment-semester" class="form-label">Semester <span class="text-danger">*</span></label>
                                    <select id="assignment-semester" name="semester_id" class="form-select @error('semester_id') is-invalid @enderror" required data-assignment-semester>
                                        <option value="">Pilih semester</option>
                                        @foreach ($semesters as $semester)
                                            <option value="{{ $semester->id }}" data-tahun-ajaran-id="{{ $semester->tahun_ajaran_id }}">
                                                {{ $semester->nama_semester }} — {{ $semester->tahunAjaran->nama_tahun_ajaran }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('semester_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="assignment-rombel" class="form-label">Rombel <span class="text-danger">*</span></label>
                                    <select id="assignment-rombel" name="rombel_id" class="form-select @error('rombel_id') is-invalid @enderror" required data-assignment-rombel>
                                        <option value="">Pilih rombel</option>
                                        @foreach ($rombels as $rombel)
                                            <option value="{{ $rombel->id }}" data-sekolah-id="{{ $rombel->sekolah_id }}" data-semester-id="{{ $rombel->semester_id }}" data-status="{{ $rombel->status }}">
                                                {{ $rombel->nama_rombel }} — {{ $rombel->sekolah->nama_sekolah }}{{ $rombel->status !== 'aktif' ? ' (Nonaktif)' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('rombel_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="assignment-mapel" class="form-label">Mata Pelajaran <span class="text-danger">*</span></label>
                                    <select id="assignment-mapel" name="mapel_id" class="form-select @error('mapel_id') is-invalid @enderror" required data-assignment-mapel>
                                        <option value="">Pilih mata pelajaran</option>
                                        @foreach ($mapels as $mapel)
                                            <option value="{{ $mapel->id }}" data-jenjang-id="{{ $mapel->jenjang_id }}" data-status="{{ $mapel->status }}">
                                                {{ $mapel->nama_mapel }}{{ $mapel->status !== 'aktif' ? ' (Nonaktif)' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('mapel_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="assignment-status" class="form-label">Status <span class="text-danger">*</span></label>
                                    <select id="assignment-status" name="status" class="form-select @error('status') is-invalid @enderror" required data-assignment-status>
                                        <option value="aktif">Aktif</option>
                                        <option value="nonaktif">Nonaktif</option>
                                    </select>
                                    @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary" data-assignment-submit @disabled(! $canCreate)>
                                <i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i><span data-assignment-submit-label>Simpan Penugasan</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
    </div>

    <div class="modal fade" id="teacherAssignmentDeleteModal" tabindex="-1" aria-labelledby="teacherAssignmentDeleteModalLabel" aria-hidden="true" data-teacher-assignment-delete-modal>
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <form method="POST" action="">
                    @csrf
                    @method('DELETE')
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="teacherAssignmentDeleteModalLabel">Hapus Penugasan</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        Hapus penugasan <strong data-assignment-delete-name></strong>?
                        <p class="small text-secondary mb-0 mt-2">Penghapusan ditolak jika penugasan sudah dipakai oleh data akademik.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger">Hapus</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-it-support-layout>
