<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Kategori Mata Pelajaran</h1>
        <p class="small mb-0 text-secondary">
            {{ $jenjang ? 'Kelola kategori mapel untuk jenjang '.$jenjang->nama_jenjang.'.' : 'Kategori tersedia setelah jenjang ditugaskan.' }}
        </p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @error('kategori_mapel')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror
    @if ($errors->hasAny(['kode_kategori', 'nama_kategori', 'deskripsi', 'status']))
        <div class="alert alert-danger" role="alert">
            <p class="mb-1 fw-semibold">Periksa kembali data kategori mapel.</p>
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
                <div>
                    <h2 class="h6 fw-semibold mb-1">Daftar kategori</h2>
                    <p class="small text-secondary mb-0">Kategori dipisahkan per jenjang dan digunakan untuk mengelompokkan mata pelajaran.</p>
                </div>
                @if ($jenjang)
                    <button type="button" class="btn btn-primary flex-shrink-0" data-bs-toggle="modal" data-bs-target="#academicFormModal" data-create-trigger>
                        <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Tambah Kategori
                    </button>
                @endif
            </div>

            @if ($kategoriMapelList->isEmpty())
                <div class="py-5 text-center">
                    <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3"><i class="fa-solid fa-layer-group" aria-hidden="true"></i></span>
                    <h3 class="h6 fw-semibold">Belum ada kategori mapel</h3>
                    <p class="small text-secondary mb-0">Tambahkan kategori untuk jenjang yang ditugaskan sebelum mengelola mata pelajaran.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Kode</th>
                                <th scope="col">Nama Kategori</th>
                                <th scope="col">Jenjang</th>
                                <th scope="col">Mata Pelajaran</th>
                                <th scope="col">Status</th>
                                <th scope="col"><span class="visually-hidden">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($kategoriMapelList as $kategoriMapel)
                                <tr>
                                    <td class="fw-semibold">{{ $kategoriMapel->kode_kategori }}</td>
                                    <td>{{ $kategoriMapel->nama_kategori }}</td>
                                    <td>{{ $kategoriMapel->jenjang->nama_jenjang }}</td>
                                    <td>{{ $kategoriMapel->mapels_count }}</td>
                                    <td><span @class(['badge rounded-pill', 'text-bg-success' => $kategoriMapel->status === 'aktif', 'text-bg-secondary' => $kategoriMapel->status !== 'aktif'])>{{ ucfirst($kategoriMapel->status) }}</span></td>
                                    <td>
                                        <div class="d-flex justify-content-end gap-2">
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#academicFormModal" data-mode="edit" data-record-id="{{ $kategoriMapel->id }}" data-action="{{ route('kategori-mapel.update', $kategoriMapel) }}" data-kode-kategori="{{ $kategoriMapel->kode_kategori }}" data-nama-kategori="{{ $kategoriMapel->nama_kategori }}" data-deskripsi="{{ $kategoriMapel->deskripsi }}" data-status="{{ $kategoriMapel->status }}" aria-label="Ubah kategori {{ $kategoriMapel->nama_kategori }}">
                                                <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                            </button>
                                            @if ($kategoriMapel->mapels_count === 0)
                                                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#academicDeleteModal" data-action="{{ route('kategori-mapel.destroy', $kategoriMapel) }}" data-delete-name="{{ $kategoriMapel->nama_kategori }}" aria-label="Hapus kategori {{ $kategoriMapel->nama_kategori }}">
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
                <div class="pt-3">{{ $kategoriMapelList->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </section>

    @if ($jenjang)
        <div class="modal fade" id="academicFormModal" tabindex="-1" aria-labelledby="academicFormModalLabel" aria-hidden="true"
            data-academic-form-modal data-title-create="Tambah Kategori Mapel" data-title-update="Ubah Kategori Mapel"
            data-submit-create="Tambah Kategori" data-submit-update="Simpan Perubahan"
            data-restore-input="{{ $errors->hasAny(['kategori_mapel', 'kode_kategori', 'nama_kategori', 'deskripsi', 'status']) ? 'true' : 'false' }}"
            data-old-mode="{{ old('_form_mode', 'create') }}" data-old-id="{{ old('_record_id', '') }}"
            data-old-kode-kategori="{{ old('kode_kategori', '') }}" data-old-nama-kategori="{{ old('nama_kategori', '') }}"
            data-old-deskripsi="{{ old('deskripsi', '') }}" data-old-status="{{ old('status', 'aktif') }}">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('kategori-mapel.store') }}" data-academic-form data-store-action="{{ route('kategori-mapel.store') }}">
                        @csrf
                        <input type="hidden" name="_method" value="POST" data-form-method>
                        <input type="hidden" name="_form_mode" value="create" data-form-mode>
                        <input type="hidden" name="_record_id" value="" data-record-id>
                        <div class="modal-header align-items-center gap-3">
                            <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="fa-solid fa-layer-group" aria-hidden="true"></i></span>
                            <div class="flex-grow-1">
                                <h2 class="modal-title fs-5" id="academicFormModalLabel" data-form-title>Tambah Kategori Mapel</h2>
                                <p class="small text-secondary mb-0">Kategori ini hanya tersedia pada {{ $jenjang->nama_jenjang }}.</p>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="subject-category-code" class="form-label">Kode Kategori <span class="text-danger">*</span></label>
                                <input id="subject-category-code" name="kode_kategori" type="text" maxlength="20" class="form-control @error('kode_kategori') is-invalid @enderror" required data-form-field="kode_kategori">
                                @error('kode_kategori')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label for="subject-category-name" class="form-label">Nama Kategori <span class="text-danger">*</span></label>
                                <input id="subject-category-name" name="nama_kategori" type="text" maxlength="100" class="form-control @error('nama_kategori') is-invalid @enderror" required data-form-field="nama_kategori">
                                @error('nama_kategori')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label for="subject-category-description" class="form-label">Deskripsi</label>
                                <textarea id="subject-category-description" name="deskripsi" rows="3" maxlength="1000" class="form-control @error('deskripsi') is-invalid @enderror" data-form-field="deskripsi"></textarea>
                                @error('deskripsi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div>
                                <label for="subject-category-status" class="form-label">Status <span class="text-danger">*</span></label>
                                <select id="subject-category-status" name="status" class="form-select @error('status') is-invalid @enderror" required data-form-field="status">
                                    <option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option>
                                </select>
                                @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary" data-form-submit>Tambah Kategori</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <div class="modal fade" id="academicDeleteModal" tabindex="-1" aria-labelledby="academicDeleteModalLabel" aria-hidden="true" data-academic-delete-modal>
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <form method="POST" action="">@csrf @method('DELETE')
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="academicDeleteModalLabel">Hapus Kategori Mapel</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">Yakin ingin menghapus <strong data-delete-name></strong>?</div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger">Hapus</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-it-support-layout>
