<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Tahun Ajaran</h1>
        <p class="small mb-0 text-secondary">Kelola periode akademik untuk seluruh sekolah pada jenjang yang ditugaskan.</p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @error('tahun_ajaran')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror
    @error('sekolah')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror
    @if ($errors->hasAny(['sekolah_id', 'nama_tahun_ajaran', 'tanggal_mulai', 'tanggal_selesai']))
        <div class="alert alert-danger" role="alert">
            <p class="mb-1 fw-semibold">Periksa kembali data tahun ajaran.</p>
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
                <div>
                    <h2 class="h6 fw-semibold mb-1">Daftar tahun ajaran</h2>
                    <p class="small text-secondary mb-0">Satu tahun ajaran dapat aktif untuk setiap sekolah.</p>
                </div>
                @if ($schools->isNotEmpty())
                    <button type="button" class="btn btn-primary flex-shrink-0" data-bs-toggle="modal" data-bs-target="#academicFormModal" data-create-trigger data-sekolah-id="{{ $filters['sekolah_id'] ?? $schools->first()->id }}">
                        <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Tambah Tahun Ajaran
                    </button>
                @endif
            </div>
            <form method="GET" action="{{ route('tahun-ajaran.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-8">
                    <label for="academic-year-school-filter" class="form-label">Sekolah</label>
                    <select id="academic-year-school-filter" name="sekolah_id" class="form-select">
                        <option value="">Semua sekolah</option>
                        @foreach ($schools as $school)
                            <option value="{{ $school->id }}" @selected((string) ($filters['sekolah_id'] ?? '') === (string) $school->id)>{{ $school->nama_sekolah }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-outline-primary flex-grow-1">Tampilkan</button>
                    <a href="{{ route('tahun-ajaran.index') }}" class="btn btn-outline-secondary" aria-label="Reset filter"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i></a>
                </div>
            </form>
        </div>
    </section>

    <section aria-labelledby="academic-year-list-heading">
        <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
            <h2 id="academic-year-list-heading" class="h6 fw-semibold mb-0">Tahun ajaran terdaftar</h2>
            <span class="small text-secondary">{{ $tahunAjarans->total() }} periode</span>
        </div>
        <div class="card border-0 shadow-sm">
            @if ($tahunAjarans->isEmpty())
                <div class="card-body p-5 text-center">
                    <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3"><i class="fa-solid fa-calendar" aria-hidden="true"></i></span>
                    <h3 class="h6 fw-semibold">Belum ada tahun ajaran</h3>
                    <p class="small text-secondary mb-0">Pilih sekolah yang ditugaskan lalu tambahkan periode akademik.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th scope="col">Tahun ajaran</th><th scope="col">Sekolah</th><th scope="col">Rentang tanggal</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Aksi</span></th></tr></thead>
                        <tbody>
                            @foreach ($tahunAjarans as $tahunAjaran)
                                <tr>
                                    <td class="fw-semibold">{{ $tahunAjaran->nama_tahun_ajaran }}</td>
                                    <td>{{ $tahunAjaran->sekolah->nama_sekolah }}</td>
                                    <td>{{ $tahunAjaran->tanggal_mulai->format('d/m/Y') }} – {{ $tahunAjaran->tanggal_selesai->format('d/m/Y') }}</td>
                                    <td><span @class(['badge rounded-pill', 'text-bg-success' => $tahunAjaran->status === 'aktif', 'text-bg-secondary' => $tahunAjaran->status !== 'aktif'])>{{ ucfirst($tahunAjaran->status) }}</span></td>
                                    <td>
                                        <div class="d-flex justify-content-end gap-2">
                                            @if ($tahunAjaran->status !== 'aktif')
                                                <form method="POST" action="{{ route('tahun-ajaran.activate', $tahunAjaran) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-success">Aktifkan</button>
                                                </form>
                                            @endif
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#academicFormModal" data-mode="edit" data-record-id="{{ $tahunAjaran->id }}" data-action="{{ route('tahun-ajaran.update', $tahunAjaran) }}" data-sekolah-nama="{{ $tahunAjaran->sekolah->nama_sekolah }}" data-nama-tahun-ajaran="{{ $tahunAjaran->nama_tahun_ajaran }}" data-tanggal-mulai="{{ $tahunAjaran->tanggal_mulai->toDateString() }}" data-tanggal-selesai="{{ $tahunAjaran->tanggal_selesai->toDateString() }}" aria-label="Ubah tahun ajaran {{ $tahunAjaran->nama_tahun_ajaran }}">
                                                <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                            </button>
                                            @if ($tahunAjaran->status !== 'aktif' && $tahunAjaran->semesters_count === 0)
                                                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#academicDeleteModal" data-action="{{ route('tahun-ajaran.destroy', $tahunAjaran) }}" data-delete-name="{{ $tahunAjaran->nama_tahun_ajaran }}" aria-label="Hapus tahun ajaran {{ $tahunAjaran->nama_tahun_ajaran }}">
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
                <div class="card-body border-top">{{ $tahunAjarans->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </section>

    @if ($schools->isNotEmpty())
        <div class="modal fade" id="academicFormModal" tabindex="-1" aria-labelledby="academicFormModalLabel" aria-hidden="true"
            data-academic-form-modal data-title-create="Tambah Tahun Ajaran" data-title-update="Ubah Tahun Ajaran"
            data-submit-create="Tambah Tahun Ajaran" data-submit-update="Simpan Perubahan"
            data-restore-input="{{ $errors->hasAny(['tahun_ajaran', 'sekolah_id', 'nama_tahun_ajaran', 'tanggal_mulai', 'tanggal_selesai']) ? 'true' : 'false' }}"
            data-old-mode="{{ old('_form_mode', 'create') }}" data-old-id="{{ old('_record_id', '') }}"
            data-old-sekolah-id="{{ old('sekolah_id', '') }}" data-old-nama-tahun-ajaran="{{ old('nama_tahun_ajaran', '') }}"
            data-old-tanggal-mulai="{{ old('tanggal_mulai', '') }}" data-old-tanggal-selesai="{{ old('tanggal_selesai', '') }}">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('tahun-ajaran.store') }}" data-academic-form data-store-action="{{ route('tahun-ajaran.store') }}">
                        @csrf
                        <input type="hidden" name="_method" value="POST" data-form-method>
                        <input type="hidden" name="_form_mode" value="create" data-form-mode>
                        <input type="hidden" name="_record_id" value="" data-record-id>
                        <div class="modal-header"><h2 class="modal-title fs-5" id="academicFormModalLabel" data-form-title>Tambah Tahun Ajaran</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                        <div class="modal-body">
                            <div class="mb-3" data-create-only>
                                <label for="academic-year-school" class="form-label">Sekolah <span class="text-danger">*</span></label>
                                <select id="academic-year-school" name="sekolah_id" class="form-select @error('sekolah_id') is-invalid @enderror" required data-form-field="sekolah_id" data-update-readonly="true">
                                    @foreach ($schools as $school)<option value="{{ $school->id }}" @selected((string) ($filters['sekolah_id'] ?? $schools->first()->id) === (string) $school->id)>{{ $school->nama_sekolah }}</option>@endforeach
                                </select>
                                @error('sekolah_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3" data-edit-only hidden>
                                <span class="form-label d-block">Sekolah</span>
                                <p class="mb-0" data-edit-value="sekolahNama"></p>
                            </div>
                            <div class="mb-3">
                                <label for="academic-year-name" class="form-label">Nama Tahun Ajaran <span class="text-danger">*</span></label>
                                <input id="academic-year-name" name="nama_tahun_ajaran" type="text" maxlength="20" placeholder="2026/2027" class="form-control @error('nama_tahun_ajaran') is-invalid @enderror" required data-form-field="nama_tahun_ajaran">
                                @error('nama_tahun_ajaran')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <label for="academic-year-start" class="form-label">Tanggal Mulai <span class="text-danger">*</span></label>
                                    <input id="academic-year-start" name="tanggal_mulai" type="date" class="form-control @error('tanggal_mulai') is-invalid @enderror" required data-form-field="tanggal_mulai">
                                    @error('tanggal_mulai')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-sm-6">
                                    <label for="academic-year-end" class="form-label">Tanggal Selesai <span class="text-danger">*</span></label>
                                    <input id="academic-year-end" name="tanggal_selesai" type="date" class="form-control @error('tanggal_selesai') is-invalid @enderror" required data-form-field="tanggal_selesai">
                                    @error('tanggal_selesai')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary" data-form-submit>Tambah Tahun Ajaran</button></div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <div class="modal fade" id="academicDeleteModal" tabindex="-1" aria-labelledby="academicDeleteModalLabel" aria-hidden="true" data-academic-delete-modal>
        <div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content">
            <form method="POST" action="">@csrf @method('DELETE')
                <div class="modal-header"><h2 class="modal-title fs-5" id="academicDeleteModalLabel">Hapus Tahun Ajaran</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                <div class="modal-body">Yakin ingin menghapus tahun ajaran <strong data-delete-name></strong>?</div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-danger">Hapus</button></div>
            </form>
        </div></div>
    </div>
</x-it-support-layout>
