<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Pengaturan Rapor</h1>
        <p class="small mb-0 text-secondary">Atur identitas penerbitan rapor untuk setiap sekolah.</p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <p class="mb-1 fw-semibold">Pengaturan belum dapat disimpan.</p>
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="card border-0 shadow-sm" aria-labelledby="report-settings-heading">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 mb-3">
                <div>
                    <h2 id="report-settings-heading" class="h6 fw-semibold mb-1">Identitas Penerbitan Rapor</h2>
                    <p class="small text-secondary mb-0">Pengaturan disimpan terpisah untuk setiap sekolah.</p>
                </div>
                <span class="badge rounded-pill text-bg-primary">{{ $schools->count() }} sekolah</span>
            </div>

            @if ($schools->isEmpty())
                <div class="py-5 text-center">
                    <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3">
                        <i class="fa-solid fa-file-lines" aria-hidden="true"></i>
                    </span>
                    <h3 class="h6 fw-semibold">Belum ada sekolah pada jenjang Anda</h3>
                    <p class="small text-secondary mb-0">Pengaturan rapor akan tersedia setelah sekolah ditambahkan.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Sekolah</th>
                                <th scope="col">Kepala Sekolah</th>
                                <th scope="col">Tempat Terbit</th>
                                <th scope="col">Status Pengaturan</th>
                                <th scope="col" class="text-end"><span class="visually-hidden">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($schools as $school)
                                @php($settings = $school->pengaturanRapor)
                                <tr>
                                    <td>
                                        <span class="d-block fw-semibold">{{ $school->nama_sekolah }}</span>
                                        <span class="small text-secondary">{{ $school->jenjang->nama_jenjang }}</span>
                                    </td>
                                    <td>
                                        <span class="d-block">{{ $school->kepsek_name ?? $settings?->nama_kepala_sekolah ?? '—' }}</span>
                                        @if (filled($school->kepsek_nip ?? $settings?->nip_kepala_sekolah))
                                            <span class="small text-secondary">NIP. {{ $school->kepsek_nip ?? $settings->nip_kepala_sekolah }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($settings)
                                            {{ $settings->tempat_terbit }}
                                            <span class="d-block small text-secondary">{{ $settings->tanggal_terbit->format('d/m/Y') }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>
                                        <span @class([
                                            'badge rounded-pill',
                                            'text-bg-success' => $settings !== null,
                                            'text-bg-secondary' => $settings === null,
                                        ])>
                                            {{ $settings ? 'Sudah diatur' : 'Belum diatur' }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <button
                                            type="button"
                                            class="btn btn-sm {{ $settings ? 'btn-outline-primary' : 'btn-primary' }}"
                                            data-bs-toggle="modal"
                                            data-bs-target="#reportSettingsModal"
                                            data-report-settings-school-id="{{ $school->id }}"
                                            data-action="{{ route('pengaturan-rapor.update', $school) }}"
                                            data-school-name="{{ $school->nama_sekolah }}"
                                            data-kepala-sekolah="{{ $school->kepsek_name ?? $settings?->nama_kepala_sekolah ?? '' }}"
                                            data-nip-kepala-sekolah="{{ $school->kepsek_nip ?? $settings?->nip_kepala_sekolah ?? '' }}"
                                            data-tempat-terbit="{{ $settings?->tempat_terbit ?? '' }}"
                                            data-tanggal-terbit="{{ $settings?->tanggal_terbit?->format('Y-m-d') ?? '' }}"
                                            data-logo-url="{{ $settings?->logo_rapor ? \Illuminate\Support\Facades\Storage::disk('public')->url($settings->logo_rapor) : '' }}"
                                            data-mode="{{ $settings ? 'edit' : 'create' }}"
                                        >
                                            <i class="fa-solid {{ $settings ? 'fa-pen-to-square' : 'fa-gear' }} me-1" aria-hidden="true"></i>
                                            {{ $settings ? 'Edit Pengaturan' : 'Atur Pengaturan' }}
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    <div
        class="modal fade"
        id="reportSettingsModal"
        tabindex="-1"
        aria-labelledby="reportSettingsModalLabel"
        aria-hidden="true"
        data-report-settings-modal
        data-restore-input="{{ $errors->hasAny(['nama_kepala_sekolah', 'nip_kepala_sekolah', 'tempat_terbit', 'tanggal_terbit', 'logo_rapor']) ? 'true' : 'false' }}"
        data-old-school-id="{{ old('sekolah_id', '') }}"
        data-old-kepala-sekolah="{{ old('nama_kepala_sekolah', '') }}"
        data-old-nip-kepala-sekolah="{{ old('nip_kepala_sekolah', '') }}"
        data-old-tempat-terbit="{{ old('tempat_terbit', '') }}"
        data-old-tanggal-terbit="{{ old('tanggal_terbit', '') }}"
    >
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <form
                    method="POST"
                    action="{{ route('pengaturan-rapor.index') }}"
                    enctype="multipart/form-data"
                    data-report-settings-form
                    data-update-action-template="{{ route('pengaturan-rapor.update', '__SEKOLAH_ID__') }}"
                >
                    @csrf
                    <input type="hidden" name="_method" value="PUT">
                    <input type="hidden" name="sekolah_id" value="" data-report-school-id>
                    <div class="modal-header align-items-center gap-3">
                        <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center flex-shrink-0">
                            <i class="fa-solid fa-file-lines" aria-hidden="true"></i>
                        </span>
                        <div class="flex-grow-1">
                            <h2 class="modal-title fs-5" id="reportSettingsModalLabel" data-report-settings-title>Edit Pengaturan Rapor</h2>
                            <p class="small text-secondary mb-0">Perbarui identitas penerbitan rapor sekolah.</p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        @if ($errors->any())
                            <div class="alert alert-danger" role="alert">
                                <p class="mb-1 fw-semibold">Periksa kembali data pengaturan rapor.</p>
                                <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                            </div>
                        @endif

                        <div class="row g-3">
                            <div class="col-12">
                                <label for="report-school-name" class="form-label">Sekolah</label>
                                <input id="report-school-name" type="text" class="form-control bg-light" readonly data-report-school-name>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="report-headmaster-name" class="form-label">Kepala Sekolah <span class="text-danger">*</span></label>
                                <input
                                    id="report-headmaster-name"
                                    name="nama_kepala_sekolah"
                                    type="text"
                                    maxlength="255"
                                    required
                                    readonly
                                    class="form-control bg-light @error('nama_kepala_sekolah') is-invalid @enderror"
                                    data-report-kepala-sekolah
                                >
                                @error('nama_kepala_sekolah')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="report-headmaster-nip" class="form-label">NIP Kepala Sekolah</label>
                                <input
                                    id="report-headmaster-nip"
                                    name="nip_kepala_sekolah"
                                    type="text"
                                    maxlength="50"
                                    readonly
                                    class="form-control bg-light @error('nip_kepala_sekolah') is-invalid @enderror"
                                    data-report-nip-kepala-sekolah
                                >
                                @error('nip_kepala_sekolah')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="report-publication-place" class="form-label">Tempat Terbit <span class="text-danger">*</span></label>
                                <input
                                    id="report-publication-place"
                                    name="tempat_terbit"
                                    type="text"
                                    maxlength="100"
                                    required
                                    class="form-control @error('tempat_terbit') is-invalid @enderror"
                                    data-report-tempat-terbit
                                >
                                @error('tempat_terbit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="report-publication-date" class="form-label">Tanggal Terbit <span class="text-danger">*</span></label>
                                <input
                                    id="report-publication-date"
                                    name="tanggal_terbit"
                                    type="date"
                                    required
                                    class="form-control @error('tanggal_terbit') is-invalid @enderror"
                                    data-report-tanggal-terbit
                                >
                                @error('tanggal_terbit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label for="report-logo" class="form-label">Logo Rapor</label>
                                <input
                                    id="report-logo"
                                    name="logo_rapor"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    class="form-control @error('logo_rapor') is-invalid @enderror"
                                    data-report-logo-input
                                >
                                <div class="form-text">Format JPG, PNG, atau WEBP; maksimal 2 MB. Jika tidak diunggah, logo sebelumnya tetap digunakan.</div>
                                @error('logo_rapor')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="mt-2" data-report-logo-container hidden>
                                    <img src="" alt="Logo rapor sekolah" class="rounded border p-2" style="max-width: 7rem; max-height: 8rem; object-fit: contain" data-report-logo-preview>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-it-support-layout>
