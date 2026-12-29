<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Kelola Role</h1>
        <p class="small mb-0 text-secondary">Tetapkan role bawaan kepada akun dalam jenjang Anda.</p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @error('user')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror
    @if ($errors->any() && old('_managed_user_id'))
        <div class="alert alert-danger" role="alert">
            <p class="fw-semibold mb-1">Periksa kembali role yang dipilih.</p>
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="jenjang-role-available-heading">
        <div class="card-body p-4">
            <h2 id="jenjang-role-available-heading" class="h6 fw-semibold mb-2">Role bawaan yang tersedia</h2>
            <p class="small text-secondary mb-3">Definisi role dan permission tetap dikelola IT Support. Di sini Anda hanya mengatur role akun pada jenjang sendiri.</p>
            <div class="d-flex flex-wrap gap-2">
                @foreach ($roles as $role)
                    <span class="badge rounded-pill text-bg-light border text-dark">{{ $role->nama_role }}</span>
                @endforeach
            </div>
        </div>
    </section>

    <section class="card border-0 shadow-sm" aria-labelledby="jenjang-role-users-heading">
        <div class="card-body border-bottom">
            <div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3">
                <div>
                    <h2 id="jenjang-role-users-heading" class="h6 fw-semibold mb-1">Role per akun</h2>
                    <p class="small text-secondary mb-0">{{ $users->total() }} akun dalam jenjang ini.</p>
                </div>
                <form method="GET" action="{{ route('jenjang.roles.index') }}" class="d-flex gap-2">
                    <label for="jenjang-role-search" class="visually-hidden">Cari akun</label>
                    <input id="jenjang-role-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="Cari nama atau username">
                    <button type="submit" class="btn btn-outline-primary">Cari</button>
                </form>
            </div>
        </div>
        @if ($users->isEmpty())
            <div class="card-body p-5 text-center">
                <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3"><i class="fa-solid fa-user-shield" aria-hidden="true"></i></span>
                <h3 class="h6 fw-semibold">Belum ada akun pada jenjang ini</h3>
                <p class="small text-secondary mb-0">Tambahkan akun melalui menu Kelola User terlebih dahulu.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th scope="col" class="ps-4">Pengguna</th><th scope="col">Role saat ini</th><th scope="col" class="text-end pe-4">Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($users as $managedUser)
                            @php
                                $restoreRoleForm = $errors->any() && (string) old('_managed_user_id') === (string) $managedUser->id;
                                $roleModalId = 'jenjang-user-roles-'.$managedUser->id;
                            @endphp
                            <tr>
                                <td class="ps-4"><span class="d-block fw-semibold">{{ $managedUser->nama }}</span><span class="small text-secondary">{{ $managedUser->username }}</span></td>
                                <td><div class="d-flex flex-wrap gap-1">
                                    @forelse ($managedUser->roles as $role)
                                        <span class="badge rounded-pill text-bg-light border">{{ $role->nama_role }}</span>
                                    @empty
                                        <span class="small text-secondary">Belum ada role</span>
                                    @endforelse
                                </div></td>
                                <td class="text-end pe-4">
                                    @if ($user->can('roles.assign-users') && ! $user->is($managedUser))
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#{{ $roleModalId }}" aria-label="Atur role {{ $managedUser->nama }}">
                                            <i class="fa-solid fa-user-gear me-1" aria-hidden="true"></i>Atur Role
                                        </button>
                                    @else
                                        <span class="small text-secondary">Akun Anda</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @foreach ($users as $managedUser)
                @if ($user->can('roles.assign-users') && ! $user->is($managedUser))
                    @php
                        $restoreRoleForm = $errors->any() && (string) old('_managed_user_id') === (string) $managedUser->id;
                        $oldRoleIds = old('roles', []);
                        $selectedRoleIds = $restoreRoleForm
                            ? (is_array($oldRoleIds) ? array_map('intval', $oldRoleIds) : [])
                            : $managedUser->roles->whereIn('name', \App\Domains\Authentication\Models\Role::JENJANG_ASSIGNABLE_ROLE_NAMES)->pluck('id')->all();
                        $roleModalId = 'jenjang-user-roles-'.$managedUser->id;
                    @endphp
                    <div class="modal fade" id="{{ $roleModalId }}" tabindex="-1" aria-labelledby="{{ $roleModalId }}-label" aria-hidden="true" data-jenjang-role-modal data-auto-open="{{ $restoreRoleForm ? 'true' : 'false' }}">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <form method="POST" action="{{ route('jenjang.roles.update', $managedUser) }}">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="_managed_user_id" value="{{ $managedUser->id }}">
                                    <div class="modal-header">
                                        <div>
                                            <h2 class="modal-title fs-5" id="{{ $roleModalId }}-label">Atur Role Pengguna</h2>
                                            <p class="small text-secondary mb-0">{{ $managedUser->nama }}</p>
                                        </div>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                    </div>
                                    <div class="modal-body">
                                        <fieldset>
                                            <legend class="form-label">Role aktif</legend>
                                            <div class="d-grid gap-2">
                                                @foreach ($roles as $role)
                                                    <label class="form-check border rounded-3 p-3 ps-5">
                                                        <input class="form-check-input" type="checkbox" name="roles[]" value="{{ $role->id }}" @checked(in_array($role->id, $selectedRoleIds))>
                                                        <span class="form-check-label fw-medium">{{ $role->nama_role }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </fieldset>
                                        @if ($restoreRoleForm)
                                            @foreach ($errors->all() as $error)
                                                <p class="small text-danger mt-2 mb-0">{{ $error }}</p>
                                            @endforeach
                                        @endif
                                        <p class="form-text mb-0 mt-3">Role lain yang hanya dapat dikelola IT Support tidak diubah dari halaman ini.</p>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" class="btn btn-primary">Simpan Role</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif
            @endforeach
            <div class="card-body border-top">{{ $users->links('pagination::bootstrap-5') }}</div>
        @endif
    </section>

</x-it-support-layout>
