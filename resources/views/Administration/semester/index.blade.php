<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Semester</h1>
        <p class="small mb-0 text-secondary">Kelola semester di dalam tahun ajaran setiap sekolah.</p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @error('semester')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror
    @if ($errors->hasAny(['tahun_ajaran_id', 'nama_semester', 'tanggal_mulai', 'tanggal_selesai']))
        <div class="alert alert-danger" role="alert">
            <p class="mb-1 fw-semibold">Periksa kembali data semester.</p>
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
                <div>
                    <h2 class="h6 fw-semibold mb-1">Daftar semester</h2>
                    <p class="small text-secondary mb-0">Rentang semester harus berada di dalam tahun ajaran induknya.</p>
                </div>
                @if ($tahunAjarans->isNotEmpty())
                    <button type="button" class="btn btn-primary flex-shrink-0" data-bs-toggle="modal" data-bs-target="#academicFormModal" data-create-trigger data-tahun-ajaran-id="{{ $filters['tahun_ajaran_id'] ?? $tahunAjarans->first()->id }}">
                        <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Tambah Semester
                    </button>
                @endif
            </div>
            <form method="GET" action="{{ route('semester.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-8">
                    <label for="semester-year-filter" class="form-label">Tahun Ajaran</label>
                    <select id="semester-year-filter" name="tahun_ajaran_id" class="form-select">
                        <option value="">Semua tahun ajaran</option>
                        @foreach ($tahunAjarans as $tahunAjaran)
                            <option value="{{ $tahunAjaran->id }}" @selected((string) ($filters['tahun_ajaran_id'] ?? '') === (string) $tahunAjaran->id)>{{ $tahunAjaran->sekolah->nama_sekolah }} — {{ $tahunAjaran->nama_tahun_ajaran }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-outline-primary flex-grow-1">Tampilkan</button>
                    <a href="{{ route('semester.index') }}" class="btn btn-outline-secondary" aria-label="Reset filter"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i></a>
                </div>
            </form>
        </div>
    </section>

    <section aria-labelledby="semester-list-heading">
        <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
            <h2 id="semester-list-heading" class="h6 fw-semibold mb-0">Semester terdaftar</h2>
            <span class="small text-secondary">{{ $semesters->total() }} semester</span>
        </div>
        <div class="card border-0 shadow-sm">
            @if ($semesters->isEmpty())
                <div class="card-body p-5 text-center">
                    <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i></span>
                    <h3 class="h6 fw-semibold">Belum ada semester</h3>
                    <p class="small text-secondary mb-0">Buat tahun ajaran terlebih dahulu, lalu tambahkan semester.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th scope="col">Semester</th><th scope="col">Sekolah / Tahun Ajaran</th><th scope="col">Rentang tanggal</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Aksi</span></th></tr></thead>
                        <tbody>
                            @foreach ($semesters as $semester)
                                <tr>
                                    <td class="fw-semibold">{{ $semester->nama_semester }}</td>
                                    <td>{{ $semester->tahunAjaran->sekolah->nama_sekolah }}<span class="d-block small text-secondary">{{ $semester->tahunAjaran->nama_tahun_ajaran }}</span></td>
                                    <td>{{ $semester->tanggal_mulai->format('d/m/Y') }} – {{ $semester->tanggal_selesai->format('d/m/Y') }}</td>
                                    <td><span @class(['badge rounded-pill', 'text-bg-success' => $semester->status === 'aktif', 'text-bg-secondary' => $semester->status !== 'aktif'])>{{ ucfirst($semester->status) }}</span></td>
                                    <td>
                                        <div class="d-flex justify-content-end gap-2">
                                            @if ($semester->status !== 'aktif' && $semester->tahunAjaran->status === 'aktif')
                                                <form method="POST" action="{{ route('semester.activate', $semester) }}">@csrf<button type="submit" class="btn btn-sm btn-outline-success">Aktifkan</button></form>
                                            @endif
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#academicFormModal" data-mode="edit" data-record-id="{{ $semester->id }}" data-action="{{ route('semester.update', $semester) }}" data-tahun-ajaran-label="{{ $semester->tahunAjaran->sekolah->nama_sekolah }} — {{ $semester->tahunAjaran->nama_tahun_ajaran }}" data-nama-semester="{{ $semester->nama_semester }}" data-tanggal-mulai="{{ $semester->tanggal_mulai->toDateString() }}" data-tanggal-selesai="{{ $semester->tanggal_selesai->toDateString() }}" aria-label="Ubah {{ $semester->nama_semester }}">
                                                <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                            </button>
                                            @if ($semester->status !== 'aktif' && $semester->rombels_count === 0 && $semester->user_jabatans_count === 0)
                                                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#academicDeleteModal" data-action="{{ route('semester.destroy', $semester) }}" data-delete-name="{{ $semester->nama_semester }}" aria-label="Hapus {{ $semester->nama_semester }}">
                                                    <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card-body border-top">{{ $semesters->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </section>

    @if ($tahunAjarans->isNotEmpty())
        <div class="modal fade" id="academicFormModal" tabindex="-1" aria-labelledby="academicFormModalLabel" aria-hidden="true"
            data-academic-form-modal data-title-create="Tambah Semester" data-title-update="Ubah Semester"
            data-submit-create="Tambah Semester" data-submit-update="Simpan Perubahan"
            data-restore-input="{{ $errors->hasAny(['tahun_ajaran_id', 'nama_semester', 'tanggal_mulai', 'tanggal_selesai']) ? 'true' : 'false' }}"
            data-old-mode="{{ old('_form_mode', 'create') }}" data-old-id="{{ old('_record_id', '') }}"
            data-old-tahun-ajaran-id="{{ old('tahun_ajaran_id', '') }}" data-old-nama-semester="{{ old('nama_semester', '') }}"
            data-old-tanggal-mulai="{{ old('tanggal_mulai', '') }}" data-old-tanggal-selesai="{{ old('tanggal_selesai', '') }}">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('semester.store') }}" data-academic-form data-store-action="{{ route('semester.store') }}">
                        @csrf
                        <input type="hidden" name="_method" value="POST" data-form-method>
                        <input type="hidden" name="_form_mode" value="create" data-form-mode>
                        <input type="hidden" name="_record_id" value="" data-record-id>
                        <div class="modal-header"><h2 class="modal-title fs-5" id="academicFormModalLabel" data-form-title>Tambah Semester</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                        <div class="modal-body">
                            <div class="mb-3" data-create-only>
                                <label for="semester-year" class="form-label">Tahun Ajaran <span class="text-danger">*</span></label>
                                <select id="semester-year" name="tahun_ajaran_id" class="form-select @error('tahun_ajaran_id') is-invalid @enderror" required data-form-field="tahun_ajaran_id" data-update-readonly="true">
                                    @foreach ($tahunAjarans as $tahunAjaran)<option value="{{ $tahunAjaran->id }}" @selected((string) ($filters['tahun_ajaran_id'] ?? $tahunAjarans->first()->id) === (string) $tahunAjaran->id)>{{ $tahunAjaran->sekolah->nama_sekolah }} — {{ $tahunAjaran->nama_tahun_ajaran }}</option>@endforeach
                                </select>
                                @error('tahun_ajaran_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">Tahun ajaran tidak dapat diubah setelah semester dibuat.</div>
                            </div>
                            <div class="mb-3" data-edit-only hidden>
                                <span class="form-label d-block">Tahun Ajaran</span>
                                <p class="mb-0" data-edit-value="tahunAjaranLabel"></p>
                            </div>
                            <div class="mb-3">
                                <label for="semester-name" class="form-label">Nama Semester <span class="text-danger">*</span></label>
                                <input id="semester-name" name="nama_semester" type="text" maxlength="50" placeholder="Ganjil" class="form-control @error('nama_semester') is-invalid @enderror" required data-form-field="nama_semester">
                                @error('nama_semester')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <label for="semester-start" class="form-label">Tanggal Mulai <span class="text-danger">*</span></label>
                                    <input id="semester-start" name="tanggal_mulai" type="date" class="form-control @error('tanggal_mulai') is-invalid @enderror" required data-form-field="tanggal_mulai">
                                    @error('tanggal_mulai')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-sm-6">
                                    <label for="semester-end" class="form-label">Tanggal Selesai <span class="text-danger">*</span></label>
                                    <input id="semester-end" name="tanggal_selesai" type="date" class="form-control @error('tanggal_selesai') is-invalid @enderror" required data-form-field="tanggal_selesai">
                                    @error('tanggal_selesai')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary" data-form-submit>Tambah Semester</button></div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <div class="modal fade" id="academicDeleteModal" tabindex="-1" aria-labelledby="academicDeleteModalLabel" aria-hidden="true" data-academic-delete-modal>
        <div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content">
            <form method="POST" action="">@csrf @method('DELETE')
                <div class="modal-header"><h2 class="modal-title fs-5" id="academicDeleteModalLabel">Hapus Semester</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                <div class="modal-body">Yakin ingin menghapus semester <strong data-delete-name></strong>?</div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-danger">Hapus</button></div>
            </form>
        </div></div>
    </div>
</x-it-support-layout>
