<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Kelola KKM</h1>
        <p class="small mb-0 text-secondary">Tentukan nilai KKM untuk mata pelajaran, rombel, dan semester.</p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <p class="mb-1 fw-semibold">Periksa kembali data KKM.</p>
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
        <div>
            <p class="small text-secondary mb-0">Status KKM dikelola terpisah dari status penugasan guru.</p>
        </div>
        <button type="button" class="btn btn-primary flex-shrink-0" data-bs-toggle="modal" data-bs-target="#kkmModal" data-kkm-create-trigger>
            <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Tambah KKM
        </button>
    </div>

    @if ($options['mapels']->isEmpty() || $options['rombels']->isEmpty() || $options['semesters']->isEmpty())
        <div class="alert alert-info" role="status">
            Lengkapi data mata pelajaran, rombel, dan semester pada jenjang Anda agar KKM dapat diatur.
        </div>
    @endif

    <section class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <form method="GET" action="{{ route('kkm.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-3">
                    <label for="kkm-year-filter" class="form-label">Tahun Ajaran</label>
                    <select id="kkm-year-filter" name="tahun_ajaran_id" class="form-select">
                        <option value="">Semua tahun ajaran</option>
                        @foreach ($options['tahunAjarans'] as $tahunAjaran)
                            <option value="{{ $tahunAjaran->id }}" @selected((string) ($filters['tahun_ajaran_id'] ?? '') === (string) $tahunAjaran->id)>
                                {{ $tahunAjaran->nama_tahun_ajaran }} — {{ $tahunAjaran->sekolah->nama_sekolah }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label for="kkm-semester-filter" class="form-label">Semester</label>
                    <select id="kkm-semester-filter" name="semester_id" class="form-select">
                        <option value="">Semua semester</option>
                        @foreach ($options['semesters'] as $semester)
                            <option value="{{ $semester->id }}" data-tahun-ajaran-id="{{ $semester->tahun_ajaran_id }}" @selected((string) ($filters['semester_id'] ?? '') === (string) $semester->id)>
                                {{ $semester->nama_semester }} — {{ $semester->tahunAjaran->nama_tahun_ajaran }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label for="kkm-search" class="form-label">Cari mata pelajaran atau rombel</label>
                    <input id="kkm-search" name="q" type="search" value="{{ $filters['q'] ?? '' }}" maxlength="100" class="form-control" placeholder="Ketik kata kunci">
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-outline-primary flex-grow-1">Filter</button>
                    <a href="{{ route('kkm.index') }}" class="btn btn-outline-secondary" aria-label="Reset filter">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    </a>
                </div>
            </form>
        </div>
    </section>

    <section class="card border-0 shadow-sm" aria-labelledby="kkm-list-heading">
        <div class="card-body p-4">
            <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
                <div>
                    <h2 id="kkm-list-heading" class="h6 fw-semibold mb-1">Daftar KKM</h2>
                    <p class="small text-secondary mb-0">{{ $mapelRombels->total() }} data pada filter ini</p>
                </div>
            </div>

            @if ($mapelRombels->isEmpty())
                <div class="py-5 text-center">
                    <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3">
                        <i class="fa-solid fa-bullseye" aria-hidden="true"></i>
                    </span>
                    <h3 class="h6 fw-semibold">Belum ada data KKM</h3>
                    <p class="small text-secondary mb-0">Pilih Tambah KKM untuk mengatur KKM mata pelajaran pada rombel.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Mata Pelajaran</th>
                                <th scope="col">Rombel</th>
                                <th scope="col">Semester</th>
                                <th scope="col">Nilai KKM</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-end"><span class="visually-hidden">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($mapelRombels as $mapelRombel)
                                <tr>
                                    <td>
                                        <span class="d-block fw-semibold">{{ $mapelRombel->mapel->nama_mapel }}</span>
                                        <span class="small text-secondary">{{ $mapelRombel->rombel->sekolah->nama_sekolah }}</span>
                                    </td>
                                    <td>{{ $mapelRombel->rombel->nama_rombel }}</td>
                                    <td>
                                        {{ $mapelRombel->semester->nama_semester }}
                                        <span class="d-block small text-secondary">{{ $mapelRombel->semester->tahunAjaran->nama_tahun_ajaran }}</span>
                                    </td>
                                    <td class="fw-semibold">{{ $mapelRombel->nilai_kkm ?? 'Belum diatur' }}</td>
                                    <td>
                                        <span @class([
                                            'badge rounded-pill',
                                            'text-bg-success' => $mapelRombel->status_kkm === 'aktif',
                                            'text-bg-secondary' => $mapelRombel->status_kkm !== 'aktif',
                                        ])>
                                            {{ ucfirst($mapelRombel->status_kkm) }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#kkmModal"
                                            data-kkm-mode="edit"
                                            data-kkm-record-id="{{ $mapelRombel->id }}"
                                            data-action="{{ route('kkm.update', $mapelRombel) }}"
                                            data-mapel-id="{{ $mapelRombel->mapel_id }}"
                                            data-rombel-id="{{ $mapelRombel->rombel_id }}"
                                            data-semester-id="{{ $mapelRombel->semester_id }}"
                                            data-nilai-kkm="{{ $mapelRombel->nilai_kkm }}"
                                            data-status-kkm="{{ $mapelRombel->status_kkm }}"
                                            aria-label="Ubah KKM {{ $mapelRombel->mapel->nama_mapel }} — {{ $mapelRombel->rombel->nama_rombel }}"
                                        >
                                            <i class="fa-solid fa-pen-to-square me-1" aria-hidden="true"></i>Ubah
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="pt-3">{{ $mapelRombels->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </section>

    <div
        class="modal fade"
        id="kkmModal"
        tabindex="-1"
        aria-labelledby="kkmModalLabel"
        aria-hidden="true"
        data-kkm-modal
        data-can-create="{{ $options['mapels']->isNotEmpty() && $options['rombels']->isNotEmpty() && $options['semesters']->isNotEmpty() ? 'true' : 'false' }}"
        data-restore-input="{{ $errors->hasAny(['mapel_id', 'rombel_id', 'semester_id', 'nilai_kkm', 'status_kkm']) ? 'true' : 'false' }}"
        data-old-mode="{{ old('_mode', 'create') }}"
        data-old-id="{{ old('_record_id', '') }}"
        data-old-mapel-id="{{ old('mapel_id', '') }}"
        data-old-rombel-id="{{ old('rombel_id', '') }}"
        data-old-semester-id="{{ old('semester_id', '') }}"
        data-old-nilai-kkm="{{ old('nilai_kkm', '') }}"
        data-old-status-kkm="{{ old('status_kkm', 'aktif') }}"
    >
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <form
                    method="POST"
                    action="{{ route('kkm.store') }}"
                    data-kkm-form
                    data-store-action="{{ route('kkm.store') }}"
                    data-update-action-template="{{ route('kkm.update', '__MAPEL_ROMBEL_ID__') }}"
                >
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-kkm-method>
                    <input type="hidden" name="_mode" value="create" data-kkm-mode>
                    <input type="hidden" name="_record_id" value="" data-kkm-record-id>
                    <input type="hidden" name="mapel_id" value="" disabled data-kkm-mapel-hidden>
                    <input type="hidden" name="rombel_id" value="" disabled data-kkm-rombel-hidden>
                    <input type="hidden" name="semester_id" value="" disabled data-kkm-semester-hidden>
                    <div class="modal-header align-items-center gap-3">
                        <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center flex-shrink-0">
                            <i class="fa-solid fa-bullseye" aria-hidden="true"></i>
                        </span>
                        <div class="flex-grow-1">
                            <h2 class="modal-title fs-5" id="kkmModalLabel" data-kkm-title>Tambah KKM</h2>
                            <p class="small text-secondary mb-0">Tentukan nilai KKM untuk mata pelajaran dan rombel.</p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        @if (! $options['mapels']->isNotEmpty() || ! $options['rombels']->isNotEmpty() || ! $options['semesters']->isNotEmpty())
                            <div class="alert alert-info" role="status">
                                Data master belum lengkap. Lengkapi mata pelajaran, rombel, dan semester sebelum menyimpan KKM.
                            </div>
                        @endif
                        @if ($errors->any())
                            <div class="alert alert-danger" role="alert">
                                <p class="mb-1 fw-semibold">Periksa kembali data KKM.</p>
                                <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                            </div>
                        @endif

                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="kkm-mapel" class="form-label">Mata Pelajaran <span class="text-danger">*</span></label>
                                <select id="kkm-mapel" name="mapel_id" class="form-select @error('mapel_id') is-invalid @enderror" required data-kkm-context-field data-kkm-mapel>
                                    <option value="">Pilih mata pelajaran</option>
                                    @foreach ($options['mapels'] as $mapel)
                                        <option value="{{ $mapel->id }}" data-status="{{ $mapel->status }}">
                                            {{ $mapel->nama_mapel }}{{ $mapel->status !== 'aktif' ? ' (Nonaktif)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('mapel_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="kkm-rombel" class="form-label">Rombel <span class="text-danger">*</span></label>
                                <select id="kkm-rombel" name="rombel_id" class="form-select @error('rombel_id') is-invalid @enderror" required data-kkm-context-field data-kkm-rombel>
                                    <option value="">Pilih rombel</option>
                                    @foreach ($options['rombels'] as $rombel)
                                        <option value="{{ $rombel->id }}" data-semester-id="{{ $rombel->semester_id }}" data-status="{{ $rombel->status }}">
                                            {{ $rombel->nama_rombel }} — {{ $rombel->sekolah->nama_sekolah }}{{ $rombel->status !== 'aktif' ? ' (Nonaktif)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('rombel_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="kkm-semester" class="form-label">Semester <span class="text-danger">*</span></label>
                                <select id="kkm-semester" name="semester_id" class="form-select @error('semester_id') is-invalid @enderror" required data-kkm-context-field data-kkm-semester>
                                    <option value="">Pilih semester</option>
                                    @foreach ($options['semesters'] as $semester)
                                        <option value="{{ $semester->id }}" data-tahun-ajaran-id="{{ $semester->tahun_ajaran_id }}">
                                            {{ $semester->nama_semester }} — {{ $semester->tahunAjaran->nama_tahun_ajaran }} — {{ $semester->tahunAjaran->sekolah->nama_sekolah }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('semester_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="kkm-value" class="form-label">Nilai KKM <span class="text-danger">*</span></label>
                                <input
                                    id="kkm-value"
                                    name="nilai_kkm"
                                    type="number"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    required
                                    placeholder="Contoh: 75"
                                    class="form-control @error('nilai_kkm') is-invalid @enderror"
                                    data-kkm-value
                                >
                                @error('nilai_kkm')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="kkm-status" class="form-label">Status <span class="text-danger">*</span></label>
                                <select id="kkm-status" name="status_kkm" class="form-select @error('status_kkm') is-invalid @enderror" required data-kkm-status>
                                    <option value="aktif">Aktif</option>
                                    <option value="nonaktif">Nonaktif</option>
                                </select>
                                @error('status_kkm')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" data-kkm-submit>
                            <i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i><span data-kkm-submit-label>Simpan KKM</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-it-support-layout>
