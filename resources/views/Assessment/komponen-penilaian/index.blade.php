<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Komponen Penilaian</h1>
        <p class="small mb-0 text-secondary">
            {{ $jenjang ? 'Atur komponen dan bobot penilaian untuk jenjang '.$jenjang->nama_jenjang.'.' : 'Komponen tersedia setelah jenjang ditugaskan.' }}
        </p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @error('komponen_penilaian')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror
    @if ($errors->hasAny(['nama_komponen', 'bobot', 'keterangan']))
        <div class="alert alert-danger" role="alert">
            <p class="mb-1 fw-semibold">Periksa kembali data komponen penilaian.</p>
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
                <div>
                    <h2 class="h6 fw-semibold mb-1">Daftar komponen</h2>
                    <p class="small text-secondary mb-0">Komponen, bobot, dan keterangan disimpan untuk setiap jenjang.</p>
                </div>
                @if ($jenjang)
                    <button type="button" class="btn btn-primary flex-shrink-0" data-bs-toggle="modal" data-bs-target="#academicFormModal" data-create-trigger>
                        <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Tambah Komponen
                    </button>
                @endif
            </div>

            @if ($komponenPenilaianList->isEmpty())
                <div class="py-5 text-center">
                    <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3">
                        <i class="fa-solid fa-list-check" aria-hidden="true"></i>
                    </span>
                    <h3 class="h6 fw-semibold">Belum ada komponen penilaian</h3>
                    <p class="small text-secondary mb-0">Tambahkan komponen untuk jenjang yang ditugaskan.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Nama Komponen</th>
                                <th scope="col">Bobot</th>
                                <th scope="col">Keterangan</th>
                                <th scope="col">Jenjang</th>
                                <th scope="col"><span class="visually-hidden">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($komponenPenilaianList as $komponenPenilaian)
                                <tr>
                                    <td class="fw-semibold">{{ $komponenPenilaian->nama_komponen }}</td>
                                    <td>{{ number_format((float) $komponenPenilaian->bobot, 2, ',', '.') }}%</td>
                                    <td>{{ $komponenPenilaian->keterangan ?: '—' }}</td>
                                    <td>{{ $komponenPenilaian->jenjang->nama_jenjang }}</td>
                                    <td>
                                        <div class="d-flex justify-content-end gap-2">
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#academicFormModal" data-mode="edit" data-record-id="{{ $komponenPenilaian->id }}" data-action="{{ route('komponen-penilaian.update', $komponenPenilaian) }}" data-nama-komponen="{{ $komponenPenilaian->nama_komponen }}" data-bobot="{{ $komponenPenilaian->bobot }}" data-keterangan="{{ $komponenPenilaian->keterangan }}" aria-label="Ubah komponen {{ $komponenPenilaian->nama_komponen }}">
                                                <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#academicDeleteModal" data-action="{{ route('komponen-penilaian.destroy', $komponenPenilaian) }}" data-delete-name="{{ $komponenPenilaian->nama_komponen }}" aria-label="Hapus komponen {{ $komponenPenilaian->nama_komponen }}">
                                                <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="pt-3">{{ $komponenPenilaianList->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </section>

    @if ($jenjang)
        <div class="modal fade" id="academicFormModal" tabindex="-1" aria-labelledby="academicFormModalLabel" aria-hidden="true"
            data-academic-form-modal data-title-create="Tambah Komponen Penilaian" data-title-update="Ubah Komponen Penilaian"
            data-submit-create="Tambah Komponen" data-submit-update="Simpan Perubahan"
            data-restore-input="{{ $errors->hasAny(['nama_komponen', 'bobot', 'keterangan']) ? 'true' : 'false' }}"
            data-old-mode="{{ old('_form_mode', 'create') }}" data-old-id="{{ old('_record_id', '') }}"
            data-old-nama-komponen="{{ old('nama_komponen', '') }}" data-old-bobot="{{ old('bobot', '') }}"
            data-old-keterangan="{{ old('keterangan', '') }}">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('komponen-penilaian.store') }}" data-academic-form data-store-action="{{ route('komponen-penilaian.store') }}">
                        @csrf
                        <input type="hidden" name="_method" value="POST" data-form-method>
                        <input type="hidden" name="_form_mode" value="create" data-form-mode>
                        <input type="hidden" name="_record_id" value="" data-record-id>
                        <div class="modal-header align-items-center gap-3">
                            <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center flex-shrink-0">
                                <i class="fa-solid fa-list-check" aria-hidden="true"></i>
                            </span>
                            <div class="flex-grow-1">
                                <h2 class="modal-title fs-5" id="academicFormModalLabel" data-form-title>Tambah Komponen Penilaian</h2>
                                <p class="small text-secondary mb-0">Komponen ini khusus untuk {{ $jenjang->nama_jenjang }}.</p>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="assessment-component-name" class="form-label">Nama Komponen <span class="text-danger">*</span></label>
                                <input id="assessment-component-name" name="nama_komponen" type="text" maxlength="100" class="form-control @error('nama_komponen') is-invalid @enderror" required data-form-field="nama_komponen">
                                @error('nama_komponen')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label for="assessment-component-weight" class="form-label">Bobot (%) <span class="text-danger">*</span></label>
                                <input id="assessment-component-weight" name="bobot" type="number" min="0" max="100" step="0.01" class="form-control @error('bobot') is-invalid @enderror" required data-form-field="bobot">
                                @error('bobot')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">Masukkan angka 0 sampai 100, maksimal dua angka desimal.</div>
                            </div>
                            <div>
                                <label for="assessment-component-description" class="form-label">Keterangan</label>
                                <textarea id="assessment-component-description" name="keterangan" rows="3" maxlength="1000" class="form-control @error('keterangan') is-invalid @enderror" data-form-field="keterangan"></textarea>
                                @error('keterangan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary" data-form-submit>Tambah Komponen</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <div class="modal fade" id="academicDeleteModal" tabindex="-1" aria-labelledby="academicDeleteModalLabel" aria-hidden="true" data-academic-delete-modal>
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <form method="POST" action="">
                    @csrf
                    @method('DELETE')
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="academicDeleteModalLabel">Hapus Komponen Penilaian</h2>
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
