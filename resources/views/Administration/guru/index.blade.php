<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Data Guru</h1>
        <p class="small mb-0 text-secondary">Kelola profil guru pada sekolah di jenjang yang Anda tangani.</p>
    </x-slot>

    @if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    @error('guru')<div class="alert alert-danger" role="alert">{{ $message }}</div>@enderror
    @if ($errors->hasAny(['user_id', 'sekolah_id', 'nip', 'nuptk', 'nama', 'gelar_depan', 'gelar_belakang', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'agama', 'alamat', 'no_hp', 'email', 'foto', 'pendidikan_terakhir', 'status_kepegawaian']))
        <div class="alert alert-danger" role="alert"><p class="mb-1 fw-semibold">Periksa kembali data guru.</p><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="teacher-filter-heading">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
                <div><h2 id="teacher-filter-heading" class="h6 fw-semibold mb-1">Daftar guru</h2><p class="small text-secondary mb-0">Cari berdasarkan nama, NIP, atau NUPTK.</p></div>
                @if ($user->can('teachers.create'))
                    <button type="button" class="btn btn-primary flex-shrink-0" data-bs-toggle="modal" data-bs-target="#teacherFormModal" data-mode="create" data-guru-create-trigger><i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Tambah Guru</button>
                @endif
            </div>
            <form method="GET" action="{{ route('guru.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-6"><label for="teacher-search" class="form-label">Pencarian</label><input id="teacher-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="Nama, NIP, atau NUPTK"></div>
                <div class="col-12 col-md-4"><label for="teacher-school-filter" class="form-label">Sekolah</label><select id="teacher-school-filter" name="sekolah_id" class="form-select"><option value="">Semua sekolah</option>@foreach ($schools as $school)<option value="{{ $school->id }}" @selected(($filters['sekolah_id'] ?? '') == $school->id)>{{ $school->nama_sekolah }}</option>@endforeach</select></div>
                <div class="col-12 col-md-2 d-flex gap-2"><button type="submit" class="btn btn-outline-primary flex-grow-1">Cari</button><a href="{{ route('guru.index') }}" class="btn btn-outline-secondary" aria-label="Reset pencarian"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i></a></div>
            </form>
        </div>
    </section>

    <section aria-labelledby="teacher-results-heading">
        <div class="d-flex align-items-center justify-content-between gap-3 mb-3"><h2 id="teacher-results-heading" class="h6 fw-semibold mb-0">Guru terdaftar</h2><span class="small text-secondary">{{ $gurus->total() }} guru</span></div>
        <div class="card border-0 shadow-sm">
            @if ($gurus->isEmpty())
                <div class="card-body p-5 text-center"><span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3"><i class="fa-solid fa-chalkboard-user" aria-hidden="true"></i></span><h3 class="h6 fw-semibold">Belum ada data guru</h3><p class="small text-secondary mb-0">Ubah filter atau tambahkan guru baru.</p></div>
            @else
                <div class="table-responsive"><table class="table align-middle mb-0">
                    <thead><tr><th scope="col">Nama Guru</th><th scope="col">NIP / NUPTK</th><th scope="col">Sekolah</th><th scope="col">Akun</th><th scope="col"><span class="visually-hidden">Aksi</span></th></tr></thead>
                    <tbody>@foreach ($gurus as $guru)
                        <tr>
                            <td class="fw-semibold">{{ trim($guru->gelar_depan.' '.$guru->nama.' '.$guru->gelar_belakang) }}</td>
                            <td>{{ $guru->nip ?: $guru->nuptk ?: '—' }}</td><td>{{ $guru->sekolah->nama_sekolah }}</td><td>{{ $guru->user->username }}</td>
                            <td><div class="d-flex justify-content-end gap-2">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-secondary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#recordDetailModal"
                                    data-record-title="Detail Guru"
                                    data-record-photo="{{ $guru->foto ? \Illuminate\Support\Facades\Storage::disk('public')->url($guru->foto) : '' }}"
                                    data-record-details="{{ json_encode([
                                        ['label' => 'Nama lengkap', 'value' => trim($guru->gelar_depan.' '.$guru->nama.' '.$guru->gelar_belakang)],
                                        ['label' => 'Sekolah', 'value' => $guru->sekolah->nama_sekolah],
                                        ['label' => 'Username', 'value' => $guru->user->username],
                                        ['label' => 'Email akun', 'value' => $guru->user->email],
                                        ['label' => 'NIP', 'value' => $guru->nip],
                                        ['label' => 'NUPTK', 'value' => $guru->nuptk],
                                        ['label' => 'Jenis kelamin', 'value' => $guru->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan'],
                                        ['label' => 'Tempat lahir', 'value' => $guru->tempat_lahir],
                                        ['label' => 'Tanggal lahir', 'value' => $guru->tanggal_lahir?->format('d-m-Y')],
                                        ['label' => 'Agama', 'value' => $guru->agama],
                                        ['label' => 'Alamat', 'value' => $guru->alamat],
                                        ['label' => 'Nomor HP', 'value' => $guru->no_hp],
                                        ['label' => 'Email', 'value' => $guru->email],
                                        ['label' => 'Pendidikan terakhir', 'value' => $guru->pendidikan_terakhir],
                                        ['label' => 'Status kepegawaian', 'value' => $guru->status_kepegawaian],
                                    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                    aria-label="Lihat detail {{ $guru->nama }}"
                                >
                                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                </button>
                                @if ($user->can('teachers.update'))
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#teacherFormModal" data-mode="edit" data-action="{{ route('guru.update', $guru) }}" data-guru-id="{{ $guru->id }}" data-guru-user-id="{{ $guru->user_id }}" data-guru-sekolah-id="{{ $guru->sekolah_id }}" data-guru-nip="{{ $guru->nip }}" data-guru-nuptk="{{ $guru->nuptk }}" data-guru-nama="{{ $guru->nama }}" data-guru-gelar-depan="{{ $guru->gelar_depan }}" data-guru-gelar-belakang="{{ $guru->gelar_belakang }}" data-guru-jenis-kelamin="{{ $guru->jenis_kelamin }}" data-guru-tempat-lahir="{{ $guru->tempat_lahir }}" data-guru-tanggal-lahir="{{ $guru->tanggal_lahir?->format('Y-m-d') }}" data-guru-agama="{{ $guru->agama }}" data-guru-alamat="{{ $guru->alamat }}" data-guru-no-hp="{{ $guru->no_hp }}" data-guru-email="{{ $guru->email }}" data-guru-pendidikan-terakhir="{{ $guru->pendidikan_terakhir }}" data-guru-status-kepegawaian="{{ $guru->status_kepegawaian }}" aria-label="Ubah {{ $guru->nama }}"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></button>
                                @endif
                                @if ($user->can('teachers.delete'))
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteTeacherModal" data-action="{{ route('guru.destroy', $guru) }}" data-delete-name="{{ $guru->nama }}" aria-label="Hapus {{ $guru->nama }}"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                                @endif
                            </div></td>
                        </tr>
                    @endforeach</tbody>
                </table></div>
                <div class="card-body border-top">{{ $gurus->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </section>

    @include('Administration._record-detail-popout')

    @if ($user->can('teachers.create') || $user->can('teachers.update'))
        <div class="modal fade" id="teacherFormModal" tabindex="-1" aria-labelledby="teacherFormModalLabel" aria-hidden="true"
            data-popout="guru" data-restore-input="{{ $errors->hasAny(['user_id', 'sekolah_id', 'nip', 'nuptk', 'nama', 'gelar_depan', 'gelar_belakang', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'agama', 'alamat', 'no_hp', 'email', 'foto', 'pendidikan_terakhir', 'status_kepegawaian']) ? 'true' : 'false' }}"
            data-old-mode="{{ old('_form_mode', 'create') }}" data-old-id="{{ old('_guru_id', '') }}"
            data-old-user-id="{{ old('user_id', '') }}" data-old-sekolah-id="{{ old('sekolah_id', '') }}"
            data-old-nip="{{ old('nip', '') }}" data-old-nuptk="{{ old('nuptk', '') }}" data-old-nama="{{ old('nama', '') }}"
            data-old-gelar-depan="{{ old('gelar_depan', '') }}" data-old-gelar-belakang="{{ old('gelar_belakang', '') }}"
            data-old-jenis-kelamin="{{ old('jenis_kelamin', '') }}" data-old-tempat-lahir="{{ old('tempat_lahir', '') }}"
            data-old-tanggal-lahir="{{ old('tanggal_lahir', '') }}" data-old-agama="{{ old('agama', '') }}"
            data-old-alamat="{{ old('alamat', '') }}" data-old-no-hp="{{ old('no_hp', '') }}" data-old-email="{{ old('email', '') }}"
            data-old-pendidikan-terakhir="{{ old('pendidikan_terakhir', '') }}" data-old-status-kepegawaian="{{ old('status_kepegawaian', '') }}">
            <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content">
                <form id="teacher-form" method="POST" action="{{ route('guru.store') }}" data-store-action="{{ route('guru.store') }}" enctype="multipart/form-data">
                    @csrf<input type="hidden" name="_method" value="POST"><input type="hidden" name="_form_mode" value="create"><input type="hidden" name="_guru_id" value="">
                    <div class="modal-header"><h2 class="modal-title fs-5" id="teacherFormModalLabel">Tambah Guru</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                    <div class="modal-body">@include('Administration.guru._form')</div>
                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary" data-submit-button>Tambah Guru</button></div>
                </form>
            </div></div>
        </div>
    @endif
    @if ($user->can('teachers.delete'))
        <div class="modal fade" id="deleteTeacherModal" tabindex="-1" aria-labelledby="deleteTeacherModalLabel" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content">
            <form method="POST" action="">@csrf @method('DELETE')
                <div class="modal-header"><h2 class="modal-title fs-5" id="deleteTeacherModalLabel">Hapus Guru</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                <div class="modal-body">Yakin ingin menghapus profil <strong data-delete-name></strong>?</div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-danger">Hapus</button></div>
            </form>
        </div></div></div>
    @endif
</x-it-support-layout>
