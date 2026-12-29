<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Data Sekolah</h1>
        <p class="small mb-0 text-secondary">
            {{ $jenjang ? 'Kelola sekolah pada jenjang '.$jenjang->nama_jenjang.'.' : 'Daftar sekolah yang tersedia.' }}
        </p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @error('sekolah')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror
    @if ($errors->hasAny(['nama_sekolah', 'npsn', 'alamat', 'kelurahan', 'kecamatan', 'kabupaten', 'kota', 'provinsi', 'kode_pos', 'telepon', 'email', 'website', 'logo', 'status']))
        <div class="alert alert-danger" role="alert">
            <p class="mb-1 fw-semibold">Periksa kembali data sekolah.</p>
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="school-filter-heading">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
                <div>
                    <h2 id="school-filter-heading" class="h6 fw-semibold mb-1">Daftar sekolah</h2>
                    <p class="small text-secondary mb-0">Cari berdasarkan nama, NPSN, atau kecamatan.</p>
                </div>
                @if ($user->can('schools.create'))
                    <button type="button" class="btn btn-primary flex-shrink-0" data-bs-toggle="modal" data-bs-target="#schoolFormModal" data-mode="create" data-school-create-trigger>
                        <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Tambah Sekolah
                    </button>
                @endif
            </div>
            <form method="GET" action="{{ route('sekolah.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-8">
                    <label for="school-search" class="form-label">Pencarian</label>
                    <input id="school-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="Nama, NPSN, atau kecamatan">
                </div>
                <div class="col-12 col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-outline-primary flex-grow-1"><i class="fa-solid fa-magnifying-glass me-1" aria-hidden="true"></i>Cari</button>
                    <a href="{{ route('sekolah.index') }}" class="btn btn-outline-secondary" aria-label="Reset pencarian"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i></a>
                </div>
            </form>
        </div>
    </section>

    <section aria-labelledby="school-results-heading">
        <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
            <h2 id="school-results-heading" class="h6 fw-semibold mb-0">Sekolah terdaftar</h2>
            <span class="small text-secondary">{{ $sekolahs->total() }} sekolah</span>
        </div>
        <div class="card border-0 shadow-sm">
            @if ($sekolahs->isEmpty())
                <div class="card-body p-5 text-center">
                    <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3"><i class="fa-solid fa-school" aria-hidden="true"></i></span>
                    <h3 class="h6 fw-semibold">Belum ada data sekolah</h3>
                    <p class="small text-secondary mb-0">Ubah pencarian atau tambahkan sekolah baru.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th scope="col">Sekolah</th><th scope="col">NPSN</th><th scope="col">Jenjang</th><th scope="col">Kecamatan</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Aksi</span></th></tr></thead>
                        <tbody>
                            @foreach ($sekolahs as $sekolah)
                                <tr>
                                    <td class="fw-semibold">{{ $sekolah->nama_sekolah }}</td>
                                    <td>{{ $sekolah->npsn ?: '—' }}</td>
                                    <td>{{ $sekolah->jenjang?->nama_jenjang ?: '—' }}</td>
                                    <td>{{ $sekolah->kecamatan ?: '—' }}</td>
                                    <td><span @class(['badge rounded-pill', 'text-bg-success' => $sekolah->status === 'aktif', 'text-bg-secondary' => $sekolah->status !== 'aktif'])>{{ ucfirst($sekolah->status) }}</span></td>
                                    <td>
                                        <div class="d-flex justify-content-end gap-2">
                                            @if ($user->can('schools.update'))
                                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#schoolFormModal" data-mode="edit" data-action="{{ route('sekolah.update', $sekolah) }}" data-school-id="{{ $sekolah->id }}" data-school-nama-sekolah="{{ $sekolah->nama_sekolah }}" data-school-npsn="{{ $sekolah->npsn }}" data-school-alamat="{{ $sekolah->alamat }}" data-school-kelurahan="{{ $sekolah->kelurahan }}" data-school-kecamatan="{{ $sekolah->kecamatan }}" data-school-kabupaten="{{ $sekolah->kabupaten }}" data-school-kota="{{ $sekolah->kota }}" data-school-provinsi="{{ $sekolah->provinsi }}" data-school-kode-pos="{{ $sekolah->kode_pos }}" data-school-telepon="{{ $sekolah->telepon }}" data-school-email="{{ $sekolah->email }}" data-school-website="{{ $sekolah->website }}" data-school-status="{{ $sekolah->status }}" aria-label="Ubah {{ $sekolah->nama_sekolah }}">
                                                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                                </button>
                                            @endif
                                            @if ($user->can('schools.delete'))
                                                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteSchoolModal" data-action="{{ route('sekolah.destroy', $sekolah) }}" data-delete-name="{{ $sekolah->nama_sekolah }}" aria-label="Hapus {{ $sekolah->nama_sekolah }}">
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
                <div class="card-body border-top">{{ $sekolahs->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </section>

    @if ($user->can('schools.create') || $user->can('schools.update'))
        <div class="modal fade" id="schoolFormModal" tabindex="-1" aria-labelledby="schoolFormModalLabel" aria-hidden="true"
            data-popout="school" data-restore-input="{{ $errors->hasAny(['nama_sekolah', 'npsn', 'alamat', 'kelurahan', 'kecamatan', 'kabupaten', 'kota', 'provinsi', 'kode_pos', 'telepon', 'email', 'website', 'logo', 'status']) ? 'true' : 'false' }}"
            data-old-mode="{{ old('_form_mode', 'create') }}" data-old-id="{{ old('_school_id', '') }}"
            data-old-nama-sekolah="{{ old('nama_sekolah', '') }}" data-old-npsn="{{ old('npsn', '') }}" data-old-alamat="{{ old('alamat', '') }}"
            data-old-kelurahan="{{ old('kelurahan', '') }}" data-old-kecamatan="{{ old('kecamatan', '') }}" data-old-kabupaten="{{ old('kabupaten', '') }}"
            data-old-kota="{{ old('kota', '') }}" data-old-provinsi="{{ old('provinsi', '') }}" data-old-kode-pos="{{ old('kode_pos', '') }}"
            data-old-telepon="{{ old('telepon', '') }}" data-old-email="{{ old('email', '') }}" data-old-website="{{ old('website', '') }}"
            data-old-status="{{ old('status', 'aktif') }}">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                    <form id="school-form" method="POST" action="{{ route('sekolah.store') }}" data-store-action="{{ route('sekolah.store') }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="_method" value="POST">
                        <input type="hidden" name="_form_mode" value="create">
                        <input type="hidden" name="_school_id" value="">
                        <div class="modal-header"><h2 class="modal-title fs-5" id="schoolFormModalLabel">Tambah Sekolah</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                        <div class="modal-body">@include('Administration.sekolah._form')</div>
                        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary" data-submit-button>Tambah Sekolah</button></div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if ($user->can('schools.delete'))
        <div class="modal fade" id="deleteSchoolModal" tabindex="-1" aria-labelledby="deleteSchoolModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content">
                <form method="POST" action="">@csrf @method('DELETE')
                    <div class="modal-header"><h2 class="modal-title fs-5" id="deleteSchoolModalLabel">Hapus Sekolah</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                    <div class="modal-body">Yakin ingin menghapus sekolah <strong data-delete-name></strong>?</div>
                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-danger">Hapus</button></div>
                </form>
            </div></div>
        </div>
    @endif
</x-it-support-layout>
