<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Mata Pelajaran</h1>
        <p class="small mb-0 text-secondary">
            {{ $jenjang ? 'Kelola mata pelajaran untuk jenjang '.$jenjang->nama_jenjang.'.' : 'Mata pelajaran tersedia setelah jenjang ditugaskan.' }}
        </p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @error('mapel')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror
    @if ($errors->hasAny(['kategori_mapel_id', 'kode_mapel', 'nama_mapel', 'deskripsi', 'status']))
        <div class="alert alert-danger" role="alert">
            <p class="mb-1 fw-semibold">Periksa kembali data mata pelajaran.</p>
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
                <div>
                    <h2 class="h6 fw-semibold mb-1">Daftar mata pelajaran</h2>
                    <p class="small text-secondary mb-0">Setiap mata pelajaran harus terhubung ke kategori dari jenjang yang sama.</p>
                </div>
                @if ($jenjang && $kategoriMapels->isNotEmpty())
                    <button type="button" class="btn btn-primary flex-shrink-0" data-bs-toggle="modal" data-bs-target="#academicFormModal" data-create-trigger>
                        <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Tambah Mata Pelajaran
                    </button>
                @endif
            </div>

            @if ($kategoriMapels->isEmpty())
                <div class="alert alert-info mb-0" role="status">
                    Buat kategori mapel untuk jenjang ini terlebih dahulu.
                    <a href="{{ route('kategori-mapel.index') }}" class="alert-link">Kelola kategori mapel</a>
                </div>
            @elseif ($mapelList->isEmpty())
                <div class="py-5 text-center">
                    <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3"><i class="fa-solid fa-book-open" aria-hidden="true"></i></span>
                    <h3 class="h6 fw-semibold">Belum ada mata pelajaran</h3>
                    <p class="small text-secondary mb-0">Tambahkan mata pelajaran dan pilih kategori yang sesuai.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Kode</th>
                                <th scope="col">Mata Pelajaran</th>
                                <th scope="col">Kategori</th>
                                <th scope="col">Jenjang</th>
                                <th scope="col">Status</th>
                                <th scope="col"><span class="visually-hidden">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($mapelList as $mapel)
                                <tr>
                                    <td class="fw-semibold">{{ $mapel->kode_mapel }}</td>
                                    <td>{{ $mapel->nama_mapel }}</td>
                                    <td>{{ $mapel->kategoriMapel->nama_kategori }}</td>
                                    <td>{{ $mapel->jenjang->nama_jenjang }}</td>
                                    <td><span @class(['badge rounded-pill', 'text-bg-success' => $mapel->status === 'aktif', 'text-bg-secondary' => $mapel->status !== 'aktif'])>{{ ucfirst($mapel->status) }}</span></td>
                                    <td>
                                        <div class="d-flex justify-content-end gap-2">
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#academicFormModal" data-mode="edit" data-record-id="{{ $mapel->id }}" data-action="{{ route('mapel.update', $mapel) }}" data-kategori-mapel-id="{{ $mapel->kategori_mapel_id }}" data-kode-mapel="{{ $mapel->kode_mapel }}" data-nama-mapel="{{ $mapel->nama_mapel }}" data-deskripsi="{{ $mapel->deskripsi }}" data-status="{{ $mapel->status }}" aria-label="Ubah {{ $mapel->nama_mapel }}">
                                                <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#academicDeleteModal" data-action="{{ route('mapel.destroy', $mapel) }}" data-delete-name="{{ $mapel->nama_mapel }}" aria-label="Hapus {{ $mapel->nama_mapel }}">
                                                <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="pt-3">{{ $mapelList->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </section>

    @if ($jenjang && $kategoriMapels->isNotEmpty())
        <div class="modal fade" id="academicFormModal" tabindex="-1" aria-labelledby="academicFormModalLabel" aria-hidden="true"
            data-academic-form-modal data-title-create="Tambah Mata Pelajaran" data-title-update="Ubah Mata Pelajaran"
            data-submit-create="Tambah Mata Pelajaran" data-submit-update="Simpan Perubahan"
            data-restore-input="{{ $errors->hasAny(['mapel', 'kategori_mapel_id', 'kode_mapel', 'nama_mapel', 'deskripsi', 'status']) ? 'true' : 'false' }}"
            data-old-mode="{{ old('_form_mode', 'create') }}" data-old-id="{{ old('_record_id', '') }}"
            data-old-kategori-mapel-id="{{ old('kategori_mapel_id', '') }}" data-old-kode-mapel="{{ old('kode_mapel', '') }}"
            data-old-nama-mapel="{{ old('nama_mapel', '') }}" data-old-deskripsi="{{ old('deskripsi', '') }}"
            data-old-status="{{ old('status', 'aktif') }}">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('mapel.store') }}" data-academic-form data-store-action="{{ route('mapel.store') }}">
                        @csrf
                        <input type="hidden" name="_method" value="POST" data-form-method>
                        <input type="hidden" name="_form_mode" value="create" data-form-mode>
                        <input type="hidden" name="_record_id" value="" data-record-id>
                        <div class="modal-header align-items-center gap-3">
                            <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="fa-solid fa-book-open" aria-hidden="true"></i></span>
                            <div class="flex-grow-1">
                                <h2 class="modal-title fs-5" id="academicFormModalLabel" data-form-title>Tambah Mata Pelajaran</h2>
                                <p class="small text-secondary mb-0">Mata pelajaran untuk {{ $jenjang->nama_jenjang }}.</p>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="subject-category" class="form-label">Kategori Mapel <span class="text-danger">*</span></label>
                                <select id="subject-category" name="kategori_mapel_id" class="form-select @error('kategori_mapel_id') is-invalid @enderror" required data-form-field="kategori_mapel_id">
                                    <option value="">Pilih kategori</option>
                                    @foreach ($kategoriMapels as $kategoriMapel)
                                        <option value="{{ $kategoriMapel->id }}">{{ $kategoriMapel->nama_kategori }}{{ $kategoriMapel->status === 'nonaktif' ? ' (Nonaktif)' : '' }}</option>
                                    @endforeach
                                </select>
                                @error('kategori_mapel_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label for="subject-code" class="form-label">Kode Mata Pelajaran <span class="text-danger">*</span></label>
                                <input id="subject-code" name="kode_mapel" type="text" maxlength="20" class="form-control @error('kode_mapel') is-invalid @enderror" required data-form-field="kode_mapel">
                                @error('kode_mapel')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label for="subject-name" class="form-label">Nama Mata Pelajaran <span class="text-danger">*</span></label>
                                <input id="subject-name" name="nama_mapel" type="text" maxlength="100" class="form-control @error('nama_mapel') is-invalid @enderror" required data-form-field="nama_mapel">
                                @error('nama_mapel')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label for="subject-description" class="form-label">Deskripsi</label>
                                <textarea id="subject-description" name="deskripsi" rows="3" maxlength="1000" class="form-control @error('deskripsi') is-invalid @enderror" data-form-field="deskripsi"></textarea>
                                @error('deskripsi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div>
                                <label for="subject-status" class="form-label">Status <span class="text-danger">*</span></label>
                                <select id="subject-status" name="status" class="form-select @error('status') is-invalid @enderror" required data-form-field="status">
                                    <option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option>
                                </select>
                                @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary" data-form-submit>Tambah Mata Pelajaran</button>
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
                        <h2 class="modal-title fs-5" id="academicDeleteModalLabel">Hapus Mata Pelajaran</h2>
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
