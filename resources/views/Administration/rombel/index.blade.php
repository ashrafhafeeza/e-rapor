<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Rombel</h1>
        <p class="small mb-0 text-secondary">Kelola rombongan belajar per sekolah, kelas, dan semester.</p>
    </x-slot>

    @php
        $filteredSemester = $semesters->first(
            fn ($semester) => (string) $semester->id === (string) ($filters['semester_id'] ?? '')
        );
        $defaultSchoolId = (string) ($filters['sekolah_id'] ?? $filteredSemester?->tahunAjaran->sekolah_id ?? $schools->first()?->id ?? '');
        $defaultYear = $filteredSemester?->tahunAjaran
            ?? $tahunAjarans->first(fn ($year) => (string) $year->sekolah_id === $defaultSchoolId && $year->status === 'aktif')
            ?? $tahunAjarans->first(fn ($year) => (string) $year->sekolah_id === $defaultSchoolId);
        $defaultSemester = $filteredSemester
            ?? $semesters->first(fn ($semester) => $semester->tahun_ajaran_id === $defaultYear?->id && $semester->status === 'aktif')
            ?? $semesters->first(fn ($semester) => $semester->tahun_ajaran_id === $defaultYear?->id);
        $defaultSemesterId = (string) ($filters['semester_id'] ?? $defaultSemester?->id ?? '');
        $defaultYearId = (string) ($defaultYear?->id ?? '');
        $defaultWaliKelasUserId = (string) ($waliKelass->first(fn ($guru) => (string) $guru->sekolah_id === $defaultSchoolId)?->user_id ?? '');
    @endphp

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @error('rombel')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror
    @if ($errors->hasAny(['sekolah_id', 'kelas_id', 'tahun_ajaran_id', 'semester_id', 'wali_kelas_user_id', 'nama_rombel', 'status']))
        <div class="alert alert-danger" role="alert">
            <p class="mb-1 fw-semibold">Periksa kembali data rombel.</p>
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @if ($tahunAjarans->isNotEmpty() && $waliKelass->isEmpty())
        <div class="alert alert-info" role="note">Belum ada profil guru aktif dengan role Wali Kelas pada sekolah di jenjang ini.</div>
    @endif

    <section class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
                <div>
                    <h2 class="h6 fw-semibold mb-1">Daftar rombel</h2>
                    <p class="small text-secondary mb-0">Pilih kelas, periode, dan wali kelas dari sekolah yang sesuai.</p>
                </div>
                @if ($schools->isNotEmpty() && $kelass->isNotEmpty() && $tahunAjarans->isNotEmpty() && $semesters->isNotEmpty() && $waliKelass->isNotEmpty())
                    <button type="button" class="btn btn-primary flex-shrink-0" data-bs-toggle="modal" data-bs-target="#academicFormModal" data-create-trigger data-tahun-ajaran-id="{{ $defaultYearId }}" data-semester-id="{{ $defaultSemesterId }}" data-wali-kelas-user-id="{{ $defaultWaliKelasUserId }}">
                        <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Tambah Rombel
                    </button>
                @endif
            </div>
            <form method="GET" action="{{ route('rombel.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-5">
                    <label for="rombel-school-filter" class="form-label">Sekolah</label>
                    <select id="rombel-school-filter" name="sekolah_id" class="form-select">
                        <option value="">Semua sekolah</option>
                        @foreach ($schools as $school)<option value="{{ $school->id }}" @selected((string) ($filters['sekolah_id'] ?? '') === (string) $school->id)>{{ $school->nama_sekolah }}</option>@endforeach
                    </select>
                </div>
                <div class="col-12 col-md-5">
                    <label for="rombel-semester-filter" class="form-label">Semester</label>
                    <select id="rombel-semester-filter" name="semester_id" class="form-select">
                        <option value="">Semua semester</option>
                        @foreach ($semesters as $semester)
                            <option value="{{ $semester->id }}" @selected((string) ($filters['semester_id'] ?? '') === (string) $semester->id)>{{ $semester->tahunAjaran->sekolah->nama_sekolah }} — {{ $semester->tahunAjaran->nama_tahun_ajaran }} / {{ $semester->nama_semester }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-outline-primary flex-grow-1">Filter</button>
                    <a href="{{ route('rombel.index') }}" class="btn btn-outline-secondary" aria-label="Reset filter"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i></a>
                </div>
            </form>
        </div>
    </section>

    <section aria-labelledby="rombel-list-heading">
        <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
            <h2 id="rombel-list-heading" class="h6 fw-semibold mb-0">Rombel terdaftar</h2>
            <span class="small text-secondary">{{ $rombels->total() }} rombel</span>
        </div>
        <div class="card border-0 shadow-sm">
            @if ($rombels->isEmpty())
                <div class="card-body p-5 text-center">
                    <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3"><i class="fa-solid fa-people-group" aria-hidden="true"></i></span>
                    <h3 class="h6 fw-semibold">Belum ada rombel</h3>
                    <p class="small text-secondary mb-0">Siapkan sekolah, kelas, tahun ajaran, semester, dan akun guru ber-role Wali Kelas sebelum menambah rombel.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th scope="col">Rombel</th><th scope="col">Sekolah</th><th scope="col">Kelas</th><th scope="col">Semester</th><th scope="col">Wali Kelas</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Aksi</span></th></tr></thead>
                        <tbody>
                            @foreach ($rombels as $rombel)
                                <tr>
                                    <td class="fw-semibold">{{ $rombel->nama_rombel }}</td>
                                    <td>{{ $rombel->sekolah->nama_sekolah }}</td>
                                    <td>{{ $rombel->kelas->nama_kelas }}</td>
                                    <td>{{ $rombel->semester->nama_semester }}<span class="d-block small text-secondary">{{ $rombel->semester->tahunAjaran->nama_tahun_ajaran }}</span></td>
                                    <td>{{ $rombel->userJabatan?->user?->guru?->nama ?? $rombel->userJabatan?->user?->nama ?? 'Belum ditetapkan' }}</td>
                                    <td><span @class(['badge rounded-pill', 'text-bg-success' => $rombel->status === 'aktif', 'text-bg-secondary' => $rombel->status !== 'aktif'])>{{ ucfirst($rombel->status) }}</span></td>
                                    <td>
                                        <div class="d-flex justify-content-end gap-2">
                                            <a href="{{ route('rombel.anggota.index', $rombel) }}" class="btn btn-sm btn-outline-success" aria-label="Kelola siswa {{ $rombel->nama_rombel }}">
                                                <i class="fa-solid fa-user-group" aria-hidden="true"></i>
                                            </a>
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#academicFormModal" data-mode="edit" data-record-id="{{ $rombel->id }}" data-action="{{ route('rombel.update', $rombel) }}" data-kelas-id="{{ $rombel->kelas_id }}" data-tahun-ajaran-id="{{ $rombel->semester->tahun_ajaran_id }}" data-semester-id="{{ $rombel->semester_id }}" data-wali-kelas-user-id="{{ $rombel->userJabatan?->user_id }}" data-nama-rombel="{{ $rombel->nama_rombel }}" data-status="{{ $rombel->status }}" aria-label="Ubah rombel {{ $rombel->nama_rombel }}">
                                                <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#academicDeleteModal" data-action="{{ route('rombel.destroy', $rombel) }}" data-delete-name="{{ $rombel->nama_rombel }}" aria-label="Hapus rombel {{ $rombel->nama_rombel }}">
                                                <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card-body border-top">{{ $rombels->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </section>

    @if ($schools->isNotEmpty() && $kelass->isNotEmpty() && $tahunAjarans->isNotEmpty() && $semesters->isNotEmpty())
        <div class="modal fade" id="academicFormModal" tabindex="-1" aria-labelledby="academicFormModalLabel" aria-hidden="true"
            data-academic-form-modal data-title-create="Tambah Rombel" data-title-update="Ubah Rombel"
            data-submit-create="Tambah Rombel" data-submit-update="Simpan Perubahan"
            data-restore-input="{{ $errors->hasAny(['rombel', 'kelas_id', 'tahun_ajaran_id', 'semester_id', 'wali_kelas_user_id', 'nama_rombel', 'status']) ? 'true' : 'false' }}"
            data-old-mode="{{ old('_form_mode', 'create') }}" data-old-id="{{ old('_record_id', '') }}"
            data-old-kelas-id="{{ old('kelas_id', '') }}" data-old-tahun-ajaran-id="{{ old('tahun_ajaran_id', $defaultYearId) }}"
            data-old-semester-id="{{ old('semester_id', $defaultSemesterId) }}" data-old-wali-kelas-user-id="{{ old('wali_kelas_user_id', $defaultWaliKelasUserId) }}"
            data-old-nama-rombel="{{ old('nama_rombel', '') }}" data-old-status="{{ old('status', 'aktif') }}">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                    <form method="POST" action="{{ route('rombel.store') }}" data-academic-form data-store-action="{{ route('rombel.store') }}">
                        @csrf
                        <input type="hidden" name="_method" value="POST" data-form-method>
                        <input type="hidden" name="_form_mode" value="create" data-form-mode>
                        <input type="hidden" name="_record_id" value="" data-record-id>
                        <div class="modal-header align-items-center gap-3">
                            <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="fa-solid fa-people-group" aria-hidden="true"></i></span>
                            <div class="flex-grow-1">
                                <h2 class="modal-title fs-5" id="academicFormModalLabel" data-form-title>Tambah Rombel</h2>
                                <p class="small text-secondary mb-0">Atur informasi rombongan belajar dan wali kelas.</p>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label for="rombel-class" class="form-label">Kelas <span class="text-danger">*</span></label>
                                    <select id="rombel-class" name="kelas_id" class="form-select @error('kelas_id') is-invalid @enderror" required data-form-field="kelas_id">
                                        <option value="">Pilih kelas</option>
                                        @foreach ($kelass as $kelas)<option value="{{ $kelas->id }}"> {{ $kelas->nama_kelas }} — {{ $kelas->jenjang->kode_jenjang }} Tingkat {{ $kelas->tingkat }}</option>@endforeach
                                    </select>
                                    @error('kelas_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="rombel-name" class="form-label">Nama Rombel <span class="text-danger">*</span></label>
                                    <input id="rombel-name" name="nama_rombel" type="text" maxlength="100" placeholder="VII-A" class="form-control @error('nama_rombel') is-invalid @enderror" required data-form-field="nama_rombel">
                                    @error('nama_rombel')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="rombel-year" class="form-label">Tahun Ajaran <span class="text-danger">*</span></label>
                                    <select id="rombel-year" name="tahun_ajaran_id" class="form-select @error('tahun_ajaran_id') is-invalid @enderror" required data-form-field="tahun_ajaran_id" data-rombel-year-select>
                                        <option value="">Pilih tahun ajaran</option>
                                        @foreach ($tahunAjarans as $tahunAjaran)
                                            <option value="{{ $tahunAjaran->id }}" data-sekolah-id="{{ $tahunAjaran->sekolah_id }}">{{ $tahunAjaran->nama_tahun_ajaran }} — {{ $tahunAjaran->sekolah->nama_sekolah }}</option>
                                        @endforeach
                                    </select>
                                    @error('tahun_ajaran_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="rombel-semester" class="form-label">Semester <span class="text-danger">*</span></label>
                                    <select id="rombel-semester" name="semester_id" class="form-select @error('semester_id') is-invalid @enderror" required data-form-field="semester_id" data-rombel-semester-select>
                                        <option value="">Pilih semester</option>
                                        @foreach ($semesters as $semester)
                                            <option value="{{ $semester->id }}" data-tahun-ajaran-id="{{ $semester->tahun_ajaran_id }}">{{ $semester->nama_semester }} ({{ ucfirst($semester->status) }})</option>
                                        @endforeach
                                    </select>
                                    @error('semester_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="rombel-wali-kelas" class="form-label">Wali Kelas @if ($waliKelass->isNotEmpty())<span class="text-danger">*</span>@endif</label>
                                    <select id="rombel-wali-kelas" name="wali_kelas_user_id" class="form-select @error('wali_kelas_user_id') is-invalid @enderror" @if ($waliKelass->isNotEmpty()) required @endif data-form-field="wali_kelas_user_id" data-rombel-teacher-select>
                                        <option value="">Pilih wali kelas</option>
                                        @foreach ($waliKelass as $guru)
                                            <option value="{{ $guru->user_id }}" data-sekolah-id="{{ $guru->sekolah_id }}">{{ trim($guru->gelar_depan.' '.$guru->nama.' '.$guru->gelar_belakang) }}</option>
                                        @endforeach
                                    </select>
                                    @error('wali_kelas_user_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="rombel-status" class="form-label">Status <span class="text-danger">*</span></label>
                                    <select id="rombel-status" name="status" class="form-select @error('status') is-invalid @enderror" required data-form-field="status">
                                        <option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option>
                                    </select>
                                    @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <p class="form-text mb-0 mt-3">Sekolah mengikuti tahun ajaran yang dipilih. Kapasitas awal rombel diatur 36 siswa.</p>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary" data-form-submit>Tambah Rombel</button></div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <div class="modal fade" id="academicDeleteModal" tabindex="-1" aria-labelledby="academicDeleteModalLabel" aria-hidden="true" data-academic-delete-modal>
        <div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content">
            <form method="POST" action="">@csrf @method('DELETE')
                <div class="modal-header"><h2 class="modal-title fs-5" id="academicDeleteModalLabel">Hapus Rombel</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                <div class="modal-body">Yakin ingin menghapus rombel <strong data-delete-name></strong>?</div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-danger">Hapus</button></div>
            </form>
        </div></div>
    </div>
</x-it-support-layout>
