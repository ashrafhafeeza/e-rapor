<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Data Jenjang</h1>
        <p class="small mb-0 text-secondary">Kelola referensi jenjang pendidikan.</p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @error('jenjang')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    @if ($errors->hasAny(['kode_jenjang', 'nama_jenjang', 'deskripsi']))
        <div class="alert alert-danger" role="alert">
            <p class="mb-1 fw-semibold">Periksa kembali data yang dimasukkan.</p>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="jenjang-filter-heading">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
                <div>
                    <h2 id="jenjang-filter-heading" class="h6 fw-semibold mb-1">Daftar jenjang</h2>
                    <p class="small text-secondary mb-0">Cari berdasarkan kode atau nama jenjang.</p>
                </div>

                @if ($user->can('levels.create'))
                    <button
                        type="button"
                        class="btn btn-primary flex-shrink-0"
                        data-bs-toggle="modal"
                        data-bs-target="#jenjangFormModal"
                        data-mode="create"
                        data-jenjang-form-trigger="create"
                    >
                        <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>
                        Tambah Jenjang
                    </button>
                @endif
            </div>

            <form method="GET" action="{{ route('jenjang.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-8">
                    <label for="jenjang-search" class="form-label">Pencarian</label>
                    <input
                        id="jenjang-search"
                        type="search"
                        name="search"
                        value="{{ $filters['search'] ?? '' }}"
                        class="form-control"
                        placeholder="Kode atau nama jenjang"
                    >
                </div>
                <div class="col-12 col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-outline-primary flex-grow-1">
                        <i class="fa-solid fa-magnifying-glass me-1" aria-hidden="true"></i>
                        Cari
                    </button>
                    <a href="{{ route('jenjang.index') }}" class="btn btn-outline-secondary" aria-label="Reset pencarian">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    </a>
                </div>
            </form>
        </div>
    </section>

    <section aria-labelledby="jenjang-results-heading">
        <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
            <h2 id="jenjang-results-heading" class="h6 fw-semibold mb-0">Jenjang terdaftar</h2>
            <span class="small text-secondary">{{ $jenjangs->total() }} jenjang</span>
        </div>

        <div class="card border-0 shadow-sm">
            @if ($jenjangs->isEmpty())
                <div class="card-body p-5 text-center">
                    <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3">
                        <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                    </span>
                    <h3 class="h6 fw-semibold">Belum ada data jenjang</h3>
                    <p class="small text-secondary mb-0">Ubah pencarian atau tambahkan jenjang baru.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Kode</th>
                                <th scope="col">Nama Jenjang</th>
                                <th scope="col">Deskripsi</th>
                                <th scope="col"><span class="visually-hidden">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($jenjangs as $jenjang)
                                <tr>
                                    <td class="fw-semibold">{{ $jenjang->kode_jenjang }}</td>
                                    <td>{{ $jenjang->nama_jenjang }}</td>
                                    <td>{{ $jenjang->deskripsi ?: '—' }}</td>
                                    <td>
                                        <div class="d-flex justify-content-end gap-2">
                                            @if ($user->can('levels.update'))
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-primary"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#jenjangFormModal"
                                                    data-mode="edit"
                                                    data-action="{{ route('jenjang.update', $jenjang) }}"
                                                    data-edit-jenjang-id="{{ $jenjang->id }}"
                                                    data-kode-jenjang="{{ $jenjang->kode_jenjang }}"
                                                    data-nama-jenjang="{{ $jenjang->nama_jenjang }}"
                                                    data-deskripsi="{{ $jenjang->deskripsi }}"
                                                    aria-label="Ubah {{ $jenjang->nama_jenjang }}"
                                                >
                                                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                                </button>
                                            @endif

                                            @if ($user->can('levels.delete'))
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-danger"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#deleteJenjangModal"
                                                    data-action="{{ route('jenjang.destroy', $jenjang) }}"
                                                    data-jenjang-name="{{ $jenjang->nama_jenjang }}"
                                                    aria-label="Hapus {{ $jenjang->nama_jenjang }}"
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
                    {{ $jenjangs->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </section>

    @if ($user->can('levels.create') || $user->can('levels.update'))
        <div
            class="modal fade"
            id="jenjangFormModal"
            tabindex="-1"
            aria-labelledby="jenjangFormModalLabel"
            aria-hidden="true"
            data-restore-input="{{ $errors->hasAny(['kode_jenjang', 'nama_jenjang', 'deskripsi']) ? 'true' : 'false' }}"
            data-old-mode="{{ old('_form_mode', 'create') }}"
            data-old-jenjang-id="{{ old('_jenjang_id', '') }}"
            data-old-kode="{{ old('kode_jenjang', '') }}"
            data-old-nama="{{ old('nama_jenjang', '') }}"
            data-old-deskripsi="{{ old('deskripsi', '') }}"
        >
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form
                        id="jenjang-form"
                        method="POST"
                        action="{{ route('jenjang.store') }}"
                        data-store-action="{{ route('jenjang.store') }}"
                    >
                        @csrf
                        <input id="jenjang-form-method" type="hidden" name="_method" value="POST">
                        <input id="jenjang-form-mode" type="hidden" name="_form_mode" value="create">
                        <input id="jenjang-form-id" type="hidden" name="_jenjang_id" value="">

                        <div class="modal-header">
                            <h2 class="modal-title fs-5" id="jenjangFormModalLabel">Tambah Jenjang</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>

                        <div class="modal-body">
                            @include('Administration.jenjang._form')
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button id="jenjang-form-submit" type="submit" class="btn btn-primary">Tambah Jenjang</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if ($user->can('levels.delete'))
        <div class="modal fade" id="deleteJenjangModal" tabindex="-1" aria-labelledby="deleteJenjangModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-sm">
                <div class="modal-content">
                    <form id="delete-jenjang-form" method="POST" action="">
                        @csrf
                        @method('DELETE')
                        <div class="modal-header">
                            <h2 class="modal-title fs-5" id="deleteJenjangModalLabel">Hapus Jenjang</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            Yakin ingin menghapus jenjang <strong id="delete-jenjang-name"></strong>?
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
