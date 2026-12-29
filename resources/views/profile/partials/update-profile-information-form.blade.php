@if ($bootstrapModal ?? false)
    <section>
        <h3 class="h6 fw-semibold mb-1">Informasi profil</h3>
        <p class="text-secondary small mb-4">Perbarui nama, email, dan foto profil akun.</p>

        @if (session('status') === 'profile-updated')
            <div class="alert alert-success" role="status">Profil berhasil diperbarui.</div>
        @endif

        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PATCH')

            <div class="mb-4 rounded-3 bg-light p-3">
                <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3">
                    @if ($profilePhotoUrl)
                        <img
                            src="{{ $profilePhotoUrl }}"
                            alt="Foto profil {{ $user->nama }}"
                            class="rounded-circle border object-fit-cover flex-shrink-0"
                            width="76"
                            height="76"
                        >
                    @else
                        <span class="d-flex flex-shrink-0 align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary fw-semibold fs-3" style="width: 76px; height: 76px;">
                            {{ mb_strtoupper(mb_substr($user->nama, 0, 1)) }}
                        </span>
                    @endif

                    <div class="flex-grow-1">
                        <label for="profile-foto-profil" class="form-label fw-medium mb-1">Foto profil</label>
                        <input
                            id="profile-foto-profil"
                            name="foto_profil"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="form-control @error('foto_profil') is-invalid @enderror"
                        >
                        <div class="form-text">JPG, PNG, atau WebP. Maksimal 2 MB.</div>
                        @error('foto_profil')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="profile-nama" class="form-label">Nama</label>
                    <input
                        id="profile-nama"
                        name="nama"
                        type="text"
                        value="{{ old('nama', $user->nama) }}"
                        class="form-control @error('nama') is-invalid @enderror"
                        autocomplete="name"
                        required
                    >
                    @error('nama')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="profile-email" class="form-label">Email</label>
                    <input
                        id="profile-email"
                        name="email"
                        type="email"
                        value="{{ old('email', $user->email) }}"
                        class="form-control @error('email') is-invalid @enderror"
                        autocomplete="email"
                        required
                    >
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary px-4">Simpan perubahan</button>
            </div>
        </form>
    </section>
@else
<section>
    @if (! ($compact ?? false))
        <header>
            <h2 class="text-lg font-medium text-gray-900">
                {{ __('Profile Information') }}
            </h2>

            <p class="mt-1 text-sm text-gray-600">
                {{ __("Update your account's profile information, email address, and photo.") }}
            </p>
        </header>
    @endif

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="nama" :value="__('Name')" />
            <x-text-input id="nama" name="nama" type="text" class="mt-1 block w-full" :value="old('nama', $user->nama)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('nama')" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

        </div>

        <div>
            <x-input-label for="foto_profil" value="Foto Profil" />
            <div class="mt-2 flex items-center gap-4">
                @if ($profilePhotoUrl)
                    <img src="{{ $profilePhotoUrl }}" alt="Foto profil {{ $user->nama }}" class="h-20 w-20 rounded-full object-cover">
                @else
                    <span class="flex h-20 w-20 items-center justify-center rounded-full bg-gray-100 text-2xl font-semibold text-gray-600">
                        {{ mb_strtoupper(mb_substr($user->nama, 0, 1)) }}
                    </span>
                @endif

                <input
                    id="foto_profil"
                    name="foto_profil"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    class="block w-full text-sm text-gray-700 file:me-4 file:rounded-md file:border-0 file:bg-gray-100 file:px-4 file:py-2 file:font-medium file:text-gray-700 hover:file:bg-gray-200"
                >
            </div>
            <p class="mt-2 text-sm text-gray-600">Format JPG, PNG, atau WebP. Maksimal 2 MB.</p>
            <x-input-error class="mt-2" :messages="$errors->get('foto_profil')" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p class="text-sm text-gray-600" role="status">{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
@endif
