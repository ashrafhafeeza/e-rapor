<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Data User</h1>
        <p class="small mb-0 text-secondary">Kelola akun internal, role, dan status akses pengguna.</p>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @error('user')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="user-filter-heading">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
                <div>
                    <h2 id="user-filter-heading" class="h6 fw-semibold mb-1">Daftar akun</h2>
                    <p class="small text-secondary mb-0">Cari berdasarkan nama, username, atau email.</p>
                </div>

                @if ($user->can('users.create'))
                    <a href="{{ route('users.create') }}" class="btn btn-primary flex-shrink-0">
                        <i class="fa-solid fa-user-plus me-2" aria-hidden="true"></i>
                        Tambah User
                    </a>
                @endif
            </div>

            <form method="GET" action="{{ route('users.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-lg-5">
                    <label for="user-search" class="form-label">Pencarian</label>
                    <input
                        id="user-search"
                        type="search"
                        name="search"
                        value="{{ $filters['search'] ?? '' }}"
                        class="form-control"
                        placeholder="Nama, username, atau email"
                    >
                </div>

                <div class="col-12 col-sm-6 col-lg-2">
                    <label for="user-status" class="form-label">Status</label>
                    <select id="user-status" name="status" class="form-select">
                        <option value="">Semua status</option>
                        <option value="aktif" @selected(($filters['status'] ?? '') === 'aktif')>Aktif</option>
                        <option value="nonaktif" @selected(($filters['status'] ?? '') === 'nonaktif')>Nonaktif</option>
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="user-role" class="form-label">Role</label>
                    <select id="user-role" name="role" class="form-select">
                        <option value="">Semua role</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->id }}" @selected((string) ($filters['role'] ?? '') === (string) $role->id)>
                                {{ $role->nama_role }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-outline-primary flex-grow-1">
                        <i class="fa-solid fa-magnifying-glass me-1" aria-hidden="true"></i>
                        Cari
                    </button>
                    <a href="{{ route('users.index') }}" class="btn btn-outline-secondary" aria-label="Reset filter">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    </a>
                </div>
            </form>
        </div>
    </section>

    <section aria-labelledby="user-results-heading">
        <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
            <h2 id="user-results-heading" class="h6 fw-semibold mb-0">Pengguna terdaftar</h2>
            <span class="small text-secondary">{{ $users->total() }} akun</span>
        </div>

        <div class="card border-0 shadow-sm">
            @if ($users->isEmpty())
                <div class="card-body p-5 text-center">
                    <span class="it-support-stat-icon d-inline-flex align-items-center justify-content-center mb-3">
                        <i class="fa-solid fa-users" aria-hidden="true"></i>
                    </span>
                    <h3 class="h6 fw-semibold">Belum ada pengguna</h3>
                    <p class="small text-secondary mb-0">Coba ubah filter atau tambahkan akun pengguna baru.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Nama</th>
                                <th scope="col">Username / Email</th>
                                <th scope="col">Role</th>
                                <th scope="col">Status</th>
                                <th scope="col">Login terakhir</th>
                                <th scope="col"><span class="visually-hidden">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($users as $managedUser)
                                <tr>
                                    <td>
                                        <span class="fw-semibold">{{ $managedUser->nama }}</span>
                                    </td>
                                    <td>
                                        <span class="d-block">{{ $managedUser->username }}</span>
                                        <span class="small text-secondary">{{ $managedUser->email }}</span>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            @forelse ($managedUser->roles as $role)
                                                <span class="badge rounded-pill text-bg-light border">{{ $role->nama_role }}</span>
                                            @empty
                                                <span class="small text-secondary">Belum ada role</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td>
                                        <span @class([
                                            'badge rounded-pill',
                                            'text-bg-success' => $managedUser->status === 'aktif',
                                            'text-bg-secondary' => $managedUser->status !== 'aktif',
                                        ])>
                                            {{ $managedUser->status === 'aktif' ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="small text-secondary">
                                        {{ $managedUser->last_login?->format('d-m-Y H:i') ?? 'Belum pernah' }}
                                    </td>
                                    <td>
                                        <div class="d-flex justify-content-end gap-2">
                                            @if ($user->can('users.update'))
                                                <a
                                                    href="{{ route('users.edit', $managedUser) }}"
                                                    class="btn btn-sm btn-outline-primary"
                                                    aria-label="Ubah {{ $managedUser->nama }}"
                                                >
                                                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                                </a>
                                            @endif

                                            @if ($user->can('users.delete') && ! $user->is($managedUser))
                                                <form
                                                    method="POST"
                                                    action="{{ route('users.destroy', $managedUser) }}"
                                                    onsubmit="return confirm('Yakin ingin menghapus akun ini?')"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button
                                                        type="submit"
                                                        class="btn btn-sm btn-outline-danger"
                                                        aria-label="Hapus {{ $managedUser->nama }}"
                                                    >
                                                        <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="card-body border-top">
                    {{ $users->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </section>
</x-it-support-layout>
