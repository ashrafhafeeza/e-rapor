@if ($bootstrapModal ?? false)
    <section>
        <h3 class="h6 fw-semibold mb-1">Ganti password</h3>
        <p class="text-secondary small mb-4">Gunakan password yang kuat dan tidak digunakan di tempat lain.</p>

        @if (session('status') === 'password-updated')
            <div class="alert alert-success" role="status">Password berhasil diperbarui.</div>
        @endif

        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            @method('PUT')

            <div class="mb-3">
                <label for="profile-current-password" class="form-label">Password saat ini</label>
                <input
                    id="profile-current-password"
                    name="current_password"
                    type="password"
                    autocomplete="current-password"
                    class="form-control @error('current_password', 'updatePassword') is-invalid @enderror"
                    required
                >
                @error('current_password', 'updatePassword')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="profile-new-password" class="form-label">Password baru</label>
                <input
                    id="profile-new-password"
                    name="password"
                    type="password"
                    autocomplete="new-password"
                    class="form-control @error('password', 'updatePassword') is-invalid @enderror"
                    required
                >
                @error('password', 'updatePassword')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-4">
                <label for="profile-password-confirmation" class="form-label">Konfirmasi password baru</label>
                <input
                    id="profile-password-confirmation"
                    name="password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    class="form-control @error('password_confirmation', 'updatePassword') is-invalid @enderror"
                    required
                >
                @error('password_confirmation', 'updatePassword')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit" class="btn btn-primary px-4">Perbarui password</button>
        </form>
    </section>
@else
<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Update Password') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __('Ensure your account is using a long, random password to stay secure.') }}
        </p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('put')

        <div>
            <x-input-label for="update_password_current_password" :value="__('Current Password')" />
            <x-text-input id="update_password_current_password" name="current_password" type="password" class="mt-1 block w-full" autocomplete="current-password" />
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="update_password_password" :value="__('New Password')" />
            <x-text-input id="update_password_password" name="password" type="password" class="mt-1 block w-full" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="update_password_password_confirmation" :value="__('Confirm Password')" />
            <x-text-input id="update_password_password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            @if (session('status') === 'password-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-gray-600"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
@endif
