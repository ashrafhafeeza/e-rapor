@php
    $isEditing = isset($managedUser);
    $selectedRoleIds = old('roles', $isEditing ? $managedUser->roles->pluck('id')->all() : []);
    $selectedJenjangId = old('jenjang_id', $isEditing ? $managedUser->jenjangs->first()?->id : '');

    if (! is_array($selectedRoleIds)) {
        $selectedRoleIds = [];
    }

    if (! is_scalar($selectedJenjangId)) {
        $selectedJenjangId = '';
    }
@endphp

@if ($errors->any())
    <div class="alert alert-danger" role="alert" aria-labelledby="user-form-errors-heading">
        <h2 id="user-form-errors-heading" class="h6 fw-semibold">Periksa kembali data yang dimasukkan.</h2>
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form
    method="POST"
    action="{{ $isEditing ? route('users.update', $managedUser) : route('users.store') }}"
    enctype="multipart/form-data"
>
    @csrf
    @if ($isEditing)
        @method('PUT')
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="nama" class="form-label">Nama lengkap <span class="text-danger">*</span></label>
                    <input
                        id="nama"
                        type="text"
                        name="nama"
                        value="{{ old('nama', $isEditing ? $managedUser->nama : '') }}"
                        class="form-control @error('nama') is-invalid @enderror"
                        maxlength="255"
                        autocomplete="name"
                        required
                    >
                    @error('nama')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                    <input
                        id="username"
                        type="text"
                        name="username"
                        value="{{ old('username', $isEditing ? $managedUser->username : '') }}"
                        class="form-control @error('username') is-invalid @enderror"
                        maxlength="255"
                        autocomplete="username"
                        required
                    >
                    @error('username')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email', $isEditing ? $managedUser->email : '') }}"
                        class="form-control @error('email') is-invalid @enderror"
                        maxlength="255"
                        autocomplete="email"
                        required
                    >
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="status" class="form-label">Status akun <span class="text-danger">*</span></label>
                    <select
                        id="status"
                        name="status"
                        class="form-select @error('status') is-invalid @enderror"
                        required
                    >
                        <option value="aktif" @selected(old('status', $isEditing ? $managedUser->status : 'aktif') === 'aktif')>Aktif</option>
                        <option value="nonaktif" @selected(old('status', $isEditing ? $managedUser->status : 'aktif') === 'nonaktif')>Nonaktif</option>
                    </select>
                    @error('status')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="password" class="form-label">
                        Password @unless ($isEditing)<span class="text-danger">*</span>@else (opsional)@endunless
                    </label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        class="form-control @error('password') is-invalid @enderror"
                        autocomplete="new-password"
                        @required(! $isEditing)
                    >
                    @if ($isEditing)
                        <div class="form-text">Kosongkan jika password tidak ingin diubah.</div>
                    @endif
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="password_confirmation" class="form-label">
                        Konfirmasi password @unless ($isEditing)<span class="text-danger">*</span>@else (jika password diubah)@endunless
                    </label>
                    <input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        class="form-control"
                        autocomplete="new-password"
                        @required(! $isEditing)
                    >
                </div>

                <div class="col-12">
                    <fieldset>
                        <legend class="form-label">Role <span class="text-danger">*</span></legend>
                        <p class="form-text mt-0">Pilih satu atau beberapa role aktif untuk akun ini.</p>
                        @if ($roles->isEmpty())
                            <p class="small text-warning-emphasis mb-0">Belum ada role aktif yang dapat dipilih.</p>
                        @else
                            <div class="row g-2">
                                @foreach ($roles as $role)
                                    <div class="col-12 col-sm-6 col-lg-4">
                                        <label class="form-check border rounded-3 p-3 ps-5 h-100">
                                            <input
                                                class="form-check-input"
                                                type="checkbox"
                                                name="roles[]"
                                                value="{{ $role->id }}"
                                                @checked(in_array($role->id, $selectedRoleIds))
                                            >
                                            <span class="form-check-label fw-medium">{{ $role->nama_role }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        @error('roles')
                            <div class="text-danger small mt-2">{{ $message }}</div>
                        @enderror
                        @error('roles.0')
                            <div class="text-danger small mt-2">{{ $message }}</div>
                        @enderror
                    </fieldset>
                </div>

                <div class="col-12">
                    <label for="jenjang_id" class="form-label">Jenjang Admin Jenjang</label>
                    <select
                        id="jenjang_id"
                        name="jenjang_id"
                        class="form-select @error('jenjang_id') is-invalid @enderror"
                    >
                        <option value="">Pilih jenjang</option>
                        @foreach ($jenjangs as $jenjang)
                            <option
                                value="{{ $jenjang->id }}"
                                @selected((string) $selectedJenjangId === (string) $jenjang->id)
                            >
                                {{ $jenjang->nama_jenjang }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">
                        Wajib dipilih jika akun diberi role Admin Jenjang. Penugasan hanya aktif untuk role tersebut.
                    </div>
                    @if ($jenjangs->isEmpty())
                        <div class="form-text text-warning">Belum ada data jenjang. Buat data jenjang terlebih dahulu.</div>
                    @endif
                    @error('jenjang_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <label for="foto_profil" class="form-label">Foto profil</label>
                    @if ($isEditing && $managedUser->foto_profil)
                        <div class="mb-2">
                            <img
                                src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($managedUser->foto_profil) }}"
                                alt="Foto profil {{ $managedUser->nama }}"
                                class="rounded-circle border"
                                width="64"
                                height="64"
                            >
                        </div>
                    @endif
                    <input
                        id="foto_profil"
                        type="file"
                        name="foto_profil"
                        accept="image/jpeg,image/png,image/webp"
                        class="form-control @error('foto_profil') is-invalid @enderror"
                    >
                    <div class="form-text">Format JPG, PNG, atau WebP, maksimal 2 MB.</div>
                    @error('foto_profil')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>

        <div class="card-footer bg-white d-flex flex-column flex-sm-row justify-content-end gap-2 p-4">
            <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>
                {{ $isEditing ? 'Simpan Perubahan' : 'Tambah User' }}
            </button>
        </div>
    </div>
</form>
