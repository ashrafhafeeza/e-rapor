<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Data Jabatan</h1>
        <p class="small mb-0 text-secondary">Kelola master tanggung jawab operasional pengguna.</p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @error('jabatan')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    @if ($errors->hasAny(['kode_jabatan', 'nama_jabatan', 'deskripsi']))
        <div class="alert alert-danger" role="alert">
            <p class="mb-1 fw-semibold">Periksa kembali data yang dimasukkan.</p>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="jabatan-filter-heading">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
                <div>
                    <h2 id="jabatan-filter-heading" class="h6 fw-semibold mb-1">Daftar jabatan</h2>
                    <p class="small text-secondary mb-0">Cari berdasarkan kode atau nama jabatan.</p>
                </div>

                @if ($user->can('positions.create'))
                    <button
                        type="button"
                        class="btn btn-primary flex-shrink-0"
                        data-bs-toggle="modal"
                        data-bs-target="#jabatanFormModal"
                        data-mode="create"
                        data-jabatan-form-trigger="create"
                    >
                        <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>
                        Tambah Jabatan
                    </button>
                @endif
            </div>

            <form method="GET" action="{{ route('jabatan.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-8">
                    <label for="jabatan-search" class="form-label">Pencarian</label>
                    <input
                        id="jabatan-search"
                        type="search"
                        name="search"
                        value="{{ $filters['search'] ?? '' }}"
                        class="form-control"
                        placeholder="Kode atau nama jabatan"
                    >
                </div>
                <div class="col-12 col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-outline-primary flex-grow-1">
                        <i class="fa-solid fa-magnifying-glass me-1" aria-hidden="true"></i>
                        Cari
                    </button>
                    <a href="{{ route('jabatan.index') }}" class="btn btn-outline-secondary" aria-label="Reset pencarian">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    </a>
                </div>
            </form>
        </div>
    </section>

    <section aria-labelledby="jabatan-results-heading">
        <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
            <h2 id="jabatan-results-heading" class="h6 fw-semibold mb-0">Jabatan terdaftar</h2>
            <span class="small text-secondary">{{ $jabatans->total() }} jabatan</span>
        </div>

        <div class="card border-0 shadow-sm">
            @if ($jabatans->isEmpty())
                <div class="card-body p-5 text-center">
                    <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3">
                        <i class="fa-solid fa-briefcase" aria-hidden="true"></i>
                    </span>
                    <h3 class="h6 fw-semibold">Belum ada data jabatan</h3>
                    <p class="small text-secondary mb-0">Ubah pencarian atau tambahkan jabatan baru.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Kode</th>
                                <th scope="col">Nama Jabatan</th>
                                <th scope="col">Deskripsi</th>
                                <th scope="col"><span class="visually-hidden">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($jabatans as $jabatan)
                                <tr>
                                    <td class="fw-semibold">{{ $jabatan->kode_jabatan }}</td>
                                    <td>{{ $jabatan->nama_jabatan }}</td>
                                    <td>{{ $jabatan->deskripsi ?: '—' }}</td>
                                    <td>
                                        <div class="d-flex justify-content-end gap-2">
                                            @if ($user->can('positions.update'))
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-primary"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#jabatanFormModal"
                                                    data-mode="edit"
                                                    data-action="{{ route('jabatan.update', $jabatan) }}"
                                                    data-edit-jabatan-id="{{ $jabatan->id }}"
                                                    data-kode-jabatan="{{ $jabatan->kode_jabatan }}"
                                                    data-nama-jabatan="{{ $jabatan->nama_jabatan }}"
                                                    data-deskripsi="{{ $jabatan->deskripsi }}"
                                                    aria-label="Ubah {{ $jabatan->nama_jabatan }}"
                                                >
                                                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                                </button>
                                            @endif

                                            @if ($user->can('positions.delete'))
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-danger"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#deleteJabatanModal"
                                                    data-action="{{ route('jabatan.destroy', $jabatan) }}"
                                                    data-jabatan-name="{{ $jabatan->nama_jabatan }}"
                                                    aria-label="Hapus {{ $jabatan->nama_jabatan }}"
                                                >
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

                <div class="card-body border-top">
                    {{ $jabatans->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </section>

    @if ($user->can('positions.create') || $user->can('positions.update'))
        <div
            class="modal fade"
            id="jabatanFormModal"
            tabindex="-1"
            aria-labelledby="jabatanFormModalLabel"
            aria-hidden="true"
            data-restore-input="{{ $errors->hasAny(['kode_jabatan', 'nama_jabatan', 'deskripsi']) ? 'true' : 'false' }}"
            data-old-mode="{{ old('_form_mode', 'create') }}"
            data-old-jabatan-id="{{ old('_jabatan_id', '') }}"
            data-old-kode="{{ old('kode_jabatan', '') }}"
            data-old-nama="{{ old('nama_jabatan', '') }}"
            data-old-deskripsi="{{ old('deskripsi', '') }}"
        >
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form
                        id="jabatan-form"
                        method="POST"
                        action="{{ route('jabatan.store') }}"
                        data-store-action="{{ route('jabatan.store') }}"
                    >
                        @csrf
                        <input id="jabatan-form-method" type="hidden" name="_method" value="POST">
                        <input id="jabatan-form-mode" type="hidden" name="_form_mode" value="create">
                        <input id="jabatan-form-id" type="hidden" name="_jabatan_id" value="">

                        <div class="modal-header">
                            <h2 class="modal-title fs-5" id="jabatanFormModalLabel">Tambah Jabatan</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>

                        <div class="modal-body">
                            @include('Administration.jabatan._form')
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button id="jabatan-form-submit" type="submit" class="btn btn-primary">Tambah Jabatan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if ($user->can('positions.delete'))
        <div class="modal fade" id="deleteJabatanModal" tabindex="-1" aria-labelledby="deleteJabatanModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-sm">
                <div class="modal-content">
                    <form id="delete-jabatan-form" method="POST" action="">
                        @csrf
                        @method('DELETE')
                        <div class="modal-header">
                            <h2 class="modal-title fs-5" id="deleteJabatanModalLabel">Hapus Jabatan</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            Yakin ingin menghapus jabatan <strong id="delete-jabatan-name"></strong>?
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-danger">Hapus</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</x-it-support-layout>
