@php
    $oldRoleIds = old('roles', []);
    $oldRoleIds = is_array($oldRoleIds) ? array_values(array_filter($oldRoleIds, 'is_numeric')) : [];
    $restoreUserForm = $errors->any() && old('_form_mode');
@endphp

@if ($user->can('users.create') || $user->can('users.update'))
    <div
        class="modal fade"
        id="jenjangUserFormModal"
        tabindex="-1"
        aria-labelledby="jenjangUserFormModalLabel"
        aria-hidden="true"
        data-store-action="{{ route('jenjang.users.store') }}"
        data-restore-input="{{ $restoreUserForm ? 'true' : 'false' }}"
        data-old-mode="{{ old('_form_mode', 'create') }}"
        data-old-id="{{ old('_managed_user_id', '') }}"
        data-old-nama="{{ old('nama', '') }}"
        data-old-username="{{ old('username', '') }}"
        data-old-email="{{ old('email', '') }}"
        data-old-status="{{ old('status', 'aktif') }}"
        data-old-role-ids="{{ implode(',', array_map('intval', $oldRoleIds)) }}"
    >
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <form id="jenjang-user-form" method="POST" action="{{ route('jenjang.users.store') }}" data-store-action="{{ route('jenjang.users.store') }}" enctype="multipart/form-data">
                    @csrf
                    <input id="jenjang-user-form-method" type="hidden" name="_method" value="POST">
                    <input id="jenjang-user-form-mode" type="hidden" name="_form_mode" value="create">
                    <input id="jenjang-user-form-id" type="hidden" name="_managed_user_id" value="">
                    <div class="modal-header">
                        <div>
                            <h2 class="modal-title fs-5" id="jenjangUserFormModalLabel">Tambah User</h2>
                            <p class="small text-secondary mb-0">Akun akan berada dalam lingkup jenjang Anda.</p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        @if ($errors->any())
                            <div class="alert alert-danger" role="alert">
                                <p class="fw-semibold mb-1">Periksa kembali data yang dimasukkan.</p>
                                <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                            </div>
                        @endif
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="jenjang-user-nama" class="form-label">Nama lengkap <span class="text-danger">*</span></label>
                                <input id="jenjang-user-nama" type="text" name="nama" class="form-control @error('nama') is-invalid @enderror" maxlength="255" autocomplete="name" required>
                                @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="jenjang-user-username" class="form-label">Username <span class="text-danger">*</span></label>
                                <input id="jenjang-user-username" type="text" name="username" class="form-control @error('username') is-invalid @enderror" maxlength="255" autocomplete="username" required>
                                @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="jenjang-user-email" class="form-label">Email <span class="text-danger">*</span></label>
                                <input id="jenjang-user-email" type="email" name="email" class="form-control @error('email') is-invalid @enderror" maxlength="255" autocomplete="email" required>
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="jenjang-user-form-status" class="form-label">Status akun <span class="text-danger">*</span></label>
                                <select id="jenjang-user-form-status" name="status" class="form-select @error('status') is-invalid @enderror" required>
                                    <option value="aktif">Aktif</option>
                                    <option value="nonaktif">Nonaktif</option>
                                </select>
                                @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="jenjang-user-password" class="form-label">Password <span data-password-required class="text-danger">*</span></label>
                                <input id="jenjang-user-password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password">
                                <div class="form-text" data-password-help hidden>Kosongkan jika password tidak ingin diubah.</div>
                                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="jenjang-user-password-confirmation" class="form-label">Konfirmasi password <span data-password-required class="text-danger">*</span></label>
                                <input id="jenjang-user-password-confirmation" type="password" name="password_confirmation" class="form-control" autocomplete="new-password">
                            </div>
                            <div class="col-12">
                                <fieldset>
                                    <legend class="form-label">Role <span class="text-danger">*</span></legend>
                                    <p class="form-text mt-0">Pilih role aktif yang sesuai untuk akun ini.</p>
                                    <div class="row g-2">
                                        @foreach ($roles as $role)
                                            <div class="col-12 col-sm-6 col-lg-4">
                                                <label class="form-check border rounded-3 p-3 ps-5 h-100">
                                                    <input class="form-check-input" type="checkbox" name="roles[]" value="{{ $role->id }}" data-jenjang-user-role>
                                                    <span class="form-check-label fw-medium">{{ $role->nama_role }}</span>
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </fieldset>
                            </div>
                            <div class="col-12">
                                <label for="jenjang-user-photo" class="form-label">Foto profil</label>
                                <img data-user-photo-preview alt="" class="rounded-circle border mb-2" width="56" height="56" hidden>
                                <input id="jenjang-user-photo" type="file" name="foto_profil" accept="image/jpeg,image/png,image/webp" class="form-control @error('foto_profil') is-invalid @enderror">
                                <div class="form-text">JPG, PNG, atau WebP, maksimal 2 MB.</div>
                                @error('foto_profil')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" id="jenjang-user-form-submit">Tambah User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif
