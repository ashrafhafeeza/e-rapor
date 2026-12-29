<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Kelas</h1>
        <p class="small mb-0 text-secondary">
            {{ $jenjang ? 'Kelola tingkat kelas untuk jenjang '.$jenjang->nama_jenjang.'.' : 'Kelas akan tersedia setelah jenjang ditugaskan.' }}
        </p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @error('kelas')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror
    @if ($errors->hasAny(['nama_kelas', 'jenjang_id', 'tingkat', 'status']))
        <div class="alert alert-danger" role="alert">
            <p class="mb-1 fw-semibold">Periksa kembali data kelas.</p>
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
                <div>
                    <h2 class="h6 fw-semibold mb-1">Tingkat kelas</h2>
                    <p class="small text-secondary mb-0">Atur nama kelas, jenjang, tingkat, dan statusnya.</p>
                </div>
                @if ($jenjang && count($allowedLevels) > 0)
                    <button type="button" class="btn btn-primary flex-shrink-0" data-bs-toggle="modal" data-bs-target="#academicFormModal" data-create-trigger>
                        <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Tambah Kelas
                    </button>
                @endif
            </div>

            @if ($kelasList->isEmpty())
                <div class="py-5 text-center">
                    <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3"><i class="fa-solid fa-chalkboard" aria-hidden="true"></i></span>
                    <h3 class="h6 fw-semibold">Belum ada tingkat kelas</h3>
                    <p class="small text-secondary mb-0">Tambahkan tingkat kelas yang sesuai dengan jenjang yang ditugaskan.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th scope="col">Nama Kelas</th><th scope="col">Jenjang</th><th scope="col">Tingkat</th><th scope="col">Rombel</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Aksi</span></th></tr></thead>
                        <tbody>
                            @foreach ($kelasList as $kelas)
                                <tr>
                                    <td class="fw-semibold">{{ $kelas->nama_kelas }}</td>
                                    <td>{{ $kelas->jenjang->nama_jenjang }}</td>
                                    <td>{{ $kelas->tingkat }}</td>
                                    <td>{{ $kelas->rombels_count }}</td>
                                    <td><span @class(['badge rounded-pill', 'text-bg-success' => $kelas->status === 'aktif', 'text-bg-secondary' => $kelas->status !== 'aktif'])>{{ ucfirst($kelas->status) }}</span></td>
                                    <td>
                                        <div class="d-flex justify-content-end gap-2">
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#academicFormModal" data-mode="edit" data-record-id="{{ $kelas->id }}" data-action="{{ route('kelas.update', $kelas) }}" data-nama-kelas="{{ $kelas->nama_kelas }}" data-jenjang-id="{{ $kelas->jenjang_id }}" data-tingkat="{{ $kelas->tingkat }}" data-status="{{ $kelas->status }}" aria-label="Ubah {{ $kelas->nama_kelas }}">
                                                <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                            </button>
                                            @if ($kelas->rombels_count === 0)
                                                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#academicDeleteModal" data-action="{{ route('kelas.destroy', $kelas) }}" data-delete-name="{{ $kelas->nama_kelas }}" aria-label="Hapus {{ $kelas->nama_kelas }}">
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
                <div class="pt-3">{{ $kelasList->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </section>

    @if ($jenjang && count($allowedLevels) > 0)
        <div class="modal fade" id="academicFormModal" tabindex="-1" aria-labelledby="academicFormModalLabel" aria-hidden="true"
            data-academic-form-modal data-title-create="Tambah Kelas" data-title-update="Ubah Kelas"
            data-submit-create="Tambah Kelas" data-submit-update="Simpan Perubahan"
            data-restore-input="{{ $errors->hasAny(['kelas', 'nama_kelas', 'jenjang_id', 'tingkat', 'status']) ? 'true' : 'false' }}"
            data-old-mode="{{ old('_form_mode', 'create') }}" data-old-id="{{ old('_record_id', '') }}"
            data-old-nama-kelas="{{ old('nama_kelas', '') }}" data-old-jenjang-id="{{ old('jenjang_id', $jenjang?->id ?? '') }}"
            data-old-tingkat="{{ old('tingkat', '') }}" data-old-status="{{ old('status', 'aktif') }}">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('kelas.store') }}" data-academic-form data-store-action="{{ route('kelas.store') }}">
                        @csrf
                        <input type="hidden" name="_method" value="POST" data-form-method>
                        <input type="hidden" name="_form_mode" value="create" data-form-mode>
                        <input type="hidden" name="_record_id" value="" data-record-id>
                        <div class="modal-header align-items-center gap-3">
                            <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="fa-solid fa-chalkboard" aria-hidden="true"></i></span>
                            <div class="flex-grow-1">
                                <h2 class="modal-title fs-5" id="academicFormModalLabel" data-form-title>Tambah Kelas</h2>
                                <p class="small text-secondary mb-0">Atur informasi kelas sesuai jenjang yang ditugaskan.</p>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="class-name" class="form-label">Nama Kelas <span class="text-danger">*</span></label>
                                <input id="class-name" name="nama_kelas" type="text" maxlength="100" class="form-control @error('nama_kelas') is-invalid @enderror" required data-form-field="nama_kelas">
                                @error('nama_kelas')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label for="class-jenjang" class="form-label">Jenjang <span class="text-danger">*</span></label>
                                <select id="class-jenjang" name="jenjang_id" class="form-select @error('jenjang_id') is-invalid @enderror" required data-form-field="jenjang_id">
                                    <option value="">Pilih jenjang</option>
                                    @foreach ($jenjangs as $jenjangOption)
                                        <option value="{{ $jenjangOption->id }}">{{ $jenjangOption->kode_jenjang }} — {{ $jenjangOption->nama_jenjang }}</option>
                                    @endforeach
                                </select>
                                @error('jenjang_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label for="class-level" class="form-label">Tingkat <span class="text-danger">*</span></label>
                                <select id="class-level" name="tingkat" class="form-select @error('tingkat') is-invalid @enderror" required data-form-field="tingkat">
                                    <option value="">Pilih tingkat kelas</option>
                                    @foreach ($allowedLevels as $level)<option value="{{ $level }}">Kelas {{ $level }}</option>@endforeach
                                </select>
                                @error('tingkat')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">Nama dan tingkat kelas harus unik dalam jenjang.</div>
                            </div>
                            <div>
                                <label for="class-status" class="form-label">Status <span class="text-danger">*</span></label>
                                <select id="class-status" name="status" class="form-select @error('status') is-invalid @enderror" required data-form-field="status">
                                    <option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option>
                                </select>
                                @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary" data-form-submit>Tambah Kelas</button></div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <div class="modal fade" id="academicDeleteModal" tabindex="-1" aria-labelledby="academicDeleteModalLabel" aria-hidden="true" data-academic-delete-modal>
        <div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content">
            <form method="POST" action="">@csrf @method('DELETE')
                <div class="modal-header"><h2 class="modal-title fs-5" id="academicDeleteModalLabel">Hapus Kelas</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                <div class="modal-body">Yakin ingin menghapus <strong data-delete-name></strong>?</div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-danger">Hapus</button></div>
            </form>
        </div></div>
    </div>
</x-it-support-layout>
