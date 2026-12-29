<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Data Siswa</h1>
        <p class="small mb-0 text-secondary">Kelola profil siswa pada sekolah di jenjang yang Anda tangani.</p>
    </x-slot>

    @if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    @error('siswa')<div class="alert alert-danger" role="alert">{{ $message }}</div>@enderror
    @if ($errors->hasAny(['sekolah_id', 'nis', 'nisn', 'nama', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'agama', 'alamat', 'no_hp', 'email', 'nama_ayah', 'nama_ibu', 'nama_wali', 'pekerjaan_ayah', 'pekerjaan_ibu', 'foto', 'status', 'status_santri']))
        <div class="alert alert-danger" role="alert"><p class="mb-1 fw-semibold">Periksa kembali data siswa.</p><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="student-filter-heading">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
                <div><h2 id="student-filter-heading" class="h6 fw-semibold mb-1">Daftar siswa</h2><p class="small text-secondary mb-0">Cari berdasarkan nama, NIS, atau NISN.</p></div>
                @if ($user->can('students.create'))
                    <button type="button" class="btn btn-primary flex-shrink-0" data-bs-toggle="modal" data-bs-target="#studentFormModal" data-mode="create" data-siswa-create-trigger><i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Tambah Siswa</button>
                @endif
            </div>
            <form method="GET" action="{{ route('siswa.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-6"><label for="student-search" class="form-label">Pencarian</label><input id="student-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="Nama, NIS, atau NISN"></div>
                <div class="col-12 col-md-4"><label for="student-school-filter" class="form-label">Sekolah</label><select id="student-school-filter" name="sekolah_id" class="form-select"><option value="">Semua sekolah</option>@foreach ($schools as $school)<option value="{{ $school->id }}" @selected(($filters['sekolah_id'] ?? '') == $school->id)>{{ $school->nama_sekolah }}</option>@endforeach</select></div>
                <div class="col-12 col-md-2 d-flex gap-2"><button type="submit" class="btn btn-outline-primary flex-grow-1">Cari</button><a href="{{ route('siswa.index') }}" class="btn btn-outline-secondary" aria-label="Reset pencarian"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i></a></div>
            </form>
        </div>
    </section>

    <section aria-labelledby="student-results-heading">
        <div class="d-flex align-items-center justify-content-between gap-3 mb-3"><h2 id="student-results-heading" class="h6 fw-semibold mb-0">Siswa terdaftar</h2><span class="small text-secondary">{{ $siswas->total() }} siswa</span></div>
        <div class="card border-0 shadow-sm">
            @if ($siswas->isEmpty())
                <div class="card-body p-5 text-center"><span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3"><i class="fa-solid fa-user-graduate" aria-hidden="true"></i></span><h3 class="h6 fw-semibold">Belum ada data siswa</h3><p class="small text-secondary mb-0">Ubah filter atau tambahkan siswa baru.</p></div>
            @else
                <div class="table-responsive"><table class="table align-middle mb-0">
                    <thead><tr><th scope="col">Nama Siswa</th><th scope="col">NIS / NISN</th><th scope="col">Sekolah</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Aksi</span></th></tr></thead>
                    <tbody>@foreach ($siswas as $siswa)
                        <tr>
                            <td class="fw-semibold">{{ $siswa->nama }}</td><td>{{ $siswa->nis ?: $siswa->nisn ?: '—' }}</td><td>{{ $siswa->sekolah->nama_sekolah }}</td>
                            <td><span @class(['badge rounded-pill', 'text-bg-success' => $siswa->status === 'aktif', 'text-bg-secondary' => $siswa->status !== 'aktif'])>{{ ucfirst($siswa->status) }}</span></td>
                            <td><div class="d-flex justify-content-end gap-2">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-secondary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#recordDetailModal"
                                    data-record-title="Detail Siswa"
                                    data-record-photo="{{ $siswa->foto ? \Illuminate\Support\Facades\Storage::disk('public')->url($siswa->foto) : '' }}"
                                    data-record-details="{{ json_encode([
                                        ['label' => 'Nama lengkap', 'value' => $siswa->nama],
                                        ['label' => 'Sekolah', 'value' => $siswa->sekolah->nama_sekolah],
                                        ['label' => 'NIS', 'value' => $siswa->nis],
                                        ['label' => 'NISN', 'value' => $siswa->nisn],
                                        ['label' => 'Jenis kelamin', 'value' => $siswa->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan'],
                                        ['label' => 'Tempat lahir', 'value' => $siswa->tempat_lahir],
                                        ['label' => 'Tanggal lahir', 'value' => $siswa->tanggal_lahir?->format('d-m-Y')],
                                        ['label' => 'Agama', 'value' => $siswa->agama],
                                        ['label' => 'Alamat', 'value' => $siswa->alamat],
                                        ['label' => 'Nomor HP', 'value' => $siswa->no_hp],
                                        ['label' => 'Email', 'value' => $siswa->email],
                                        ['label' => 'Nama ayah', 'value' => $siswa->nama_ayah],
                                        ['label' => 'Pekerjaan ayah', 'value' => $siswa->pekerjaan_ayah],
                                        ['label' => 'Nama ibu', 'value' => $siswa->nama_ibu],
                                        ['label' => 'Pekerjaan ibu', 'value' => $siswa->pekerjaan_ibu],
                                        ['label' => 'Nama wali', 'value' => $siswa->nama_wali],
                                        ['label' => 'Status', 'value' => ucfirst($siswa->status)],
                                        ['label' => 'Status santri', 'value' => $siswa->status_santri],
                                    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                    aria-label="Lihat detail {{ $siswa->nama }}"
                                >
                                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                </button>
                                @if ($user->can('students.update'))
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#studentFormModal" data-mode="edit" data-action="{{ route('siswa.update', $siswa) }}" data-siswa-id="{{ $siswa->id }}" data-siswa-sekolah-id="{{ $siswa->sekolah_id }}" data-siswa-nis="{{ $siswa->nis }}" data-siswa-nisn="{{ $siswa->nisn }}" data-siswa-nama="{{ $siswa->nama }}" data-siswa-jenis-kelamin="{{ $siswa->jenis_kelamin }}" data-siswa-tempat-lahir="{{ $siswa->tempat_lahir }}" data-siswa-tanggal-lahir="{{ $siswa->tanggal_lahir?->format('Y-m-d') }}" data-siswa-agama="{{ $siswa->agama }}" data-siswa-alamat="{{ $siswa->alamat }}" data-siswa-no-hp="{{ $siswa->no_hp }}" data-siswa-email="{{ $siswa->email }}" data-siswa-nama-ayah="{{ $siswa->nama_ayah }}" data-siswa-nama-ibu="{{ $siswa->nama_ibu }}" data-siswa-nama-wali="{{ $siswa->nama_wali }}" data-siswa-pekerjaan-ayah="{{ $siswa->pekerjaan_ayah }}" data-siswa-pekerjaan-ibu="{{ $siswa->pekerjaan_ibu }}" data-siswa-status="{{ $siswa->status }}" data-siswa-status-santri="{{ $siswa->status_santri }}" aria-label="Ubah {{ $siswa->nama }}"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></button>
                                @endif
                                @if ($user->can('students.delete'))
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteStudentModal" data-action="{{ route('siswa.destroy', $siswa) }}" data-delete-name="{{ $siswa->nama }}" aria-label="Hapus {{ $siswa->nama }}"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                                @endif
                            </div></td>
                        </tr>
                    @endforeach</tbody>
                </table></div>
                <div class="card-body border-top">{{ $siswas->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </section>

    @include('Administration._record-detail-popout')

    @if ($user->can('students.create') || $user->can('students.update'))
        <div class="modal fade" id="studentFormModal" tabindex="-1" aria-labelledby="studentFormModalLabel" aria-hidden="true"
            data-popout="siswa" data-restore-input="{{ $errors->hasAny(['sekolah_id', 'nis', 'nisn', 'nama', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'agama', 'alamat', 'no_hp', 'email', 'nama_ayah', 'nama_ibu', 'nama_wali', 'pekerjaan_ayah', 'pekerjaan_ibu', 'foto', 'status', 'status_santri']) ? 'true' : 'false' }}"
            data-old-mode="{{ old('_form_mode', 'create') }}" data-old-id="{{ old('_siswa_id', '') }}"
            data-old-sekolah-id="{{ old('sekolah_id', '') }}" data-old-nis="{{ old('nis', '') }}" data-old-nisn="{{ old('nisn', '') }}"
            data-old-nama="{{ old('nama', '') }}" data-old-jenis-kelamin="{{ old('jenis_kelamin', '') }}" data-old-tempat-lahir="{{ old('tempat_lahir', '') }}"
            data-old-tanggal-lahir="{{ old('tanggal_lahir', '') }}" data-old-agama="{{ old('agama', '') }}" data-old-alamat="{{ old('alamat', '') }}"
            data-old-no-hp="{{ old('no_hp', '') }}" data-old-email="{{ old('email', '') }}" data-old-nama-ayah="{{ old('nama_ayah', '') }}"
            data-old-nama-ibu="{{ old('nama_ibu', '') }}" data-old-nama-wali="{{ old('nama_wali', '') }}" data-old-pekerjaan-ayah="{{ old('pekerjaan_ayah', '') }}"
            data-old-pekerjaan-ibu="{{ old('pekerjaan_ibu', '') }}" data-old-status="{{ old('status', 'aktif') }}" data-old-status-santri="{{ old('status_santri', '') }}">
            <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content">
                <form id="student-form" method="POST" action="{{ route('siswa.store') }}" data-store-action="{{ route('siswa.store') }}" enctype="multipart/form-data">
                    @csrf<input type="hidden" name="_method" value="POST"><input type="hidden" name="_form_mode" value="create"><input type="hidden" name="_siswa_id" value="">
                    <div class="modal-header"><h2 class="modal-title fs-5" id="studentFormModalLabel">Tambah Siswa</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                    <div class="modal-body">@include('Administration.siswa._form')</div>
                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary" data-submit-button>Tambah Siswa</button></div>
                </form>
            </div></div>
        </div>
    @endif
    @if ($user->can('students.delete'))
        <div class="modal fade" id="deleteStudentModal" tabindex="-1" aria-labelledby="deleteStudentModalLabel" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content">
            <form method="POST" action="">@csrf @method('DELETE')
                <div class="modal-header"><h2 class="modal-title fs-5" id="deleteStudentModalLabel">Hapus Siswa</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                <div class="modal-body">Yakin ingin menghapus data <strong data-delete-name></strong>?</div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-danger">Hapus</button></div>
            </form>
        </div></div></div>
    @endif
</x-it-support-layout>
