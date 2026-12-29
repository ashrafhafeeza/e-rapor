<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Data Role</h1>
        <p class="small mb-0 text-secondary">Kelola role dan hak akses berdasarkan domain aplikasi.</p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @error('role')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="role-filter-heading">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
                <div>
                    <h2 id="role-filter-heading" class="h6 fw-semibold mb-1">Role dan permission</h2>
                    <p class="small text-secondary mb-0">Checklist berisi permission aktif yang terdaftar pada sistem.</p>
                </div>

                @if ($user->can('roles.create'))
                    <button
                        type="button"
                        class="btn btn-primary flex-shrink-0"
                        data-bs-toggle="modal"
                        data-bs-target="#roleFormModal"
                        data-mode="create"
                        data-role-form-trigger="create"
                    >
                        <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>
                        Tambah Role
                    </button>
                @endif
            </div>

            <form method="GET" action="{{ route('roles.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-lg-8">
                    <label for="role-search" class="form-label">Pencarian</label>
                    <input
                        id="role-search"
                        type="search"
                        name="search"
                        value="{{ $filters['search'] ?? '' }}"
                        class="form-control"
                        placeholder="Nama role atau deskripsi"
                    >
                </div>
                <div class="col-12 col-lg-4 d-flex gap-2">
                    <button type="submit" class="btn btn-outline-primary flex-grow-1">
                        <i class="fa-solid fa-magnifying-glass me-1" aria-hidden="true"></i>
                        Cari
                    </button>
                    <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary" aria-label="Reset pencarian">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    </a>
                </div>
            </form>
        </div>
    </section>

    <section aria-labelledby="role-results-heading">
        <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
            <h2 id="role-results-heading" class="h6 fw-semibold mb-0">Daftar role</h2>
            <span class="small text-secondary">{{ $roles->total() }} role</span>
        </div>

        <div class="card border-0 shadow-sm">
            @if ($roles->isEmpty())
                <div class="card-body p-5 text-center">
                    <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3">
                        <i class="fa-solid fa-user-shield" aria-hidden="true"></i>
                    </span>
                    <h3 class="h6 fw-semibold">Belum ada role</h3>
                    <p class="small text-secondary mb-0">Role yang cocok dengan pencarian akan ditampilkan di sini.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col" class="ps-4">Role</th>
                                <th scope="col">Hak akses</th>
                                <th scope="col">Pengguna</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-end pe-4">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($roles as $role)
                                @php
                                    $deleteAllowed = ! $role->isSystemRole() && $role->users_count === 0;
                                @endphp
                                <tr>
                                    <td class="ps-4">
                                        <span class="d-block fw-semibold">{{ $role->nama_role }}</span>
                                        <span class="small text-secondary">{{ $role->deskripsi ?: 'Tanpa deskripsi' }}</span>
                                    </td>
                                    <td>{{ $role->permissions_count }} permission</td>
                                    <td>{{ $role->users_count }} pengguna</td>
                                    <td>
                                        <span @class([
                                            'badge rounded-pill',
                                            'text-bg-success' => $role->status,
                                            'text-bg-secondary' => ! $role->status,
                                        ])>
                                            {{ $role->status ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                        @if ($role->isSystemRole())
                                            <span class="badge rounded-pill text-bg-light border text-secondary">Sistem</span>
                                        @endif
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="d-inline-flex gap-2">
                                            @if ($user->can('roles.view'))
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-secondary"
                                                    aria-label="Lihat permission {{ $role->nama_role }}"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#roleFormModal"
                                                    data-mode="view"
                                                    data-role-id="{{ $role->id }}"
                                                    data-role-name="{{ $role->nama_role }}"
                                                    data-role-description="{{ $role->deskripsi }}"
                                                    data-role-permissions="{{ $role->permissions->pluck('id')->implode(',') }}"
                                                >
                                                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                                </button>
                                            @endif

                                            @if ($user->can('roles.update'))
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-primary"
                                                    aria-label="Ubah {{ $role->nama_role }}"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#roleFormModal"
                                                    data-mode="edit"
                                                    data-action="{{ route('roles.update', $role) }}"
                                                    data-role-id="{{ $role->id }}"
                                                    data-role-name="{{ $role->nama_role }}"
                                                    data-role-description="{{ $role->deskripsi }}"
                                                    data-role-permissions="{{ $role->permissions->pluck('id')->implode(',') }}"
                                                    data-system-role="{{ $role->isSystemRole() ? 'true' : 'false' }}"
                                                >
                                                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                                </button>
                                            @endif

                                            @if ($user->can('roles.delete'))
                                                @if ($deleteAllowed)
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-outline-danger"
                                                        aria-label="Hapus {{ $role->nama_role }}"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#deleteRoleModal"
                                                        data-action="{{ route('roles.destroy', $role) }}"
                                                        data-role-name="{{ $role->nama_role }}"
                                                    >
                                                        <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                                    </button>
                                                @else
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-outline-secondary"
                                                        aria-label="Role {{ $role->nama_role }} tidak dapat dihapus"
                                                        title="{{ $role->isSystemRole() ? 'Role sistem tidak dapat dihapus.' : 'Role masih digunakan.' }}"
                                                        disabled
                                                    >
                                                        <i class="fa-solid fa-lock" aria-hidden="true"></i>
                                                    </button>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($roles->hasPages())
                <div class="card-footer border-0 bg-white px-4 py-3">
                    {{ $roles->links() }}
                </div>
            @endif
        </div>
    </section>

    @if ($user->can('roles.view') || $user->can('roles.create') || $user->can('roles.update'))
        @php
            $oldPermissionIds = old('permissions', []);
            $oldPermissionIds = is_array($oldPermissionIds)
                ? array_values(array_filter($oldPermissionIds, 'is_numeric'))
                : [];
            $restoreRoleForm = $errors->any() && old('_form_role');
        @endphp
        <div
            class="modal fade"
            id="roleFormModal"
            tabindex="-1"
            aria-labelledby="roleFormModalLabel"
            aria-hidden="true"
            data-store-action="{{ route('roles.store') }}"
            data-restore-input="{{ $restoreRoleForm ? 'true' : 'false' }}"
            data-old-mode="{{ old('_form_role') }}"
            data-old-role-id="{{ old('role_id') }}"
            data-old-role-name="{{ old('nama_role') }}"
            data-old-role-description="{{ old('deskripsi') }}"
            data-old-permissions="{{ implode(',', $oldPermissionIds) }}"
            data-can-assign-permissions="{{ $user->can('roles.assign-permissions') ? 'true' : 'false' }}"
            data-can-submit="{{ $user->can('roles.create') || $user->can('roles.update') ? 'true' : 'false' }}"
        >
            <div class="modal-dialog modal-xl modal-dialog-scrollable">
                <div class="modal-content border-0 shadow">
                    <form
                        id="role-form"
                        class="role-form-modal-form"
                        method="POST"
                        data-store-action="{{ route('roles.store') }}"
                    >
                        @csrf
                        <input id="role-form-method" type="hidden" name="_method" value="POST">
                        <input id="role-form-id" type="hidden" name="role_id" value="">
                        <input id="role-form-mode" type="hidden" name="_form_role" value="create">

                        <div class="modal-header">
                            <div>
                                <h2 class="modal-title h5 fw-semibold" id="roleFormModalLabel">Tambah Role</h2>
                                <p class="small text-secondary mb-0">Tentukan nama role dan permission yang boleh diberikan.</p>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>

                        <div class="modal-body">
                            @if ($errors->any())
                                <div class="alert alert-danger" role="alert">
                                    <p class="fw-semibold mb-1">Periksa kembali data yang dimasukkan.</p>
                                    <ul class="mb-0">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <div class="row g-3 mb-4">
                                <div class="col-12 col-md-5">
                                    <label for="role-name" class="form-label">Nama role <span class="text-danger">*</span></label>
                                    <input
                                        id="role-name"
                                        type="text"
                                        name="nama_role"
                                        class="form-control @error('nama_role') is-invalid @enderror"
                                        maxlength="255"
                                        required
                                    >
                                    @error('nama_role')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-12 col-md-7">
                                    <label for="role-description" class="form-label">Deskripsi</label>
                                    <input
                                        id="role-description"
                                        type="text"
                                        name="deskripsi"
                                        class="form-control @error('deskripsi') is-invalid @enderror"
                                        maxlength="1000"
                                    >
                                    @error('deskripsi')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="d-flex flex-column flex-sm-row align-items-sm-start justify-content-between gap-2 mb-3">
                                <div>
                                    <h3 class="h6 fw-semibold mb-1">Checklist permission</h3>
                                    <p class="small text-secondary mb-0">
                                        Role dapat memiliki beberapa permission sekaligus. Penetapan akses tetap diperiksa di server.
                                    </p>
                                </div>
                                @unless ($user->can('roles.assign-permissions'))
                                    <span class="badge text-bg-light border text-secondary">Hanya lihat</span>
                                @endunless
                            </div>

                            <div class="d-flex flex-column gap-3">
                                @foreach ($permissionGroups as $group)
                                    <section class="border rounded-3 p-3" aria-labelledby="permission-group-{{ $group['key'] }}">
                                        <div class="d-flex flex-column flex-sm-row justify-content-between gap-2 mb-3">
                                            <div>
                                                <h4 id="permission-group-{{ $group['key'] }}" class="h6 fw-semibold mb-1">{{ $group['label'] }}</h4>
                                                <p class="small text-secondary mb-0">{{ $group['description'] }}</p>
                                            </div>
                                            @if ($group['key'] !== 'cross-domain')
                                                <span @class([
                                                    'badge rounded-pill align-self-start',
                                                    'text-bg-success' => $group['status'] === 'active',
                                                    'text-bg-warning' => $group['status'] === 'planned',
                                                    'text-bg-secondary' => $group['status'] === 'maintenance',
                                                ])>
                                                    {{ match ($group['status']) {
                                                        'active' => 'Aktif',
                                                        'planned' => 'Rencana',
                                                        default => 'Pemeliharaan',
                                                    } }}
                                                </span>
                                            @endif
                                        </div>

                                        @if ($group['permissions'] === [])
                                            <p class="small text-secondary mb-0">Belum ada permission terdaftar untuk domain ini.</p>
                                        @else
                                            <div class="row g-2">
                                                @foreach ($group['permissions'] as $permission)
                                                    <div class="col-12 col-md-6 col-xl-4">
                                                        <label class="form-check border rounded-2 p-2 ps-5 h-100">
                                                            <input
                                                                class="form-check-input role-permission-checkbox"
                                                                type="checkbox"
                                                                name="permissions[]"
                                                                value="{{ $permission['id'] }}"
                                                                @disabled(! $user->can('roles.assign-permissions'))
                                                            >
                                                            <span class="form-check-label d-block">
                                                                <span class="d-block">{{ $permission['label'] }}</span>
                                                                <code class="small text-secondary">{{ $permission['name'] }}</code>
                                                            </span>
                                                        </label>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </section>
                                @endforeach
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button
                                id="role-form-submit"
                                type="submit"
                                class="btn btn-primary"
                                @disabled(! $user->can('roles.create') && ! $user->can('roles.update'))
                                @if (! $user->can('roles.create') && ! $user->can('roles.update')) hidden @endif
                            >Simpan Role</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if ($user->can('roles.delete'))
        <div class="modal fade" id="deleteRoleModal" tabindex="-1" aria-labelledby="deleteRoleModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <form id="delete-role-form" method="POST">
                        @csrf
                        @method('DELETE')
                        <div class="modal-header">
                            <h2 class="modal-title h5 fw-semibold" id="deleteRoleModalLabel">Hapus Role</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <p class="mb-0">Yakin ingin menghapus role <strong id="delete-role-name"></strong>?</p>
                            <p class="small text-secondary mt-2 mb-0">Role sistem dan role yang masih digunakan tidak dapat dihapus.</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-danger">Hapus Role</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</x-it-support-layout>
