
<x-guest-layout>
    <div class="mb-7">
        <h2 class="text-2xl font-bold tracking-tight text-slate-800">
            Selamat Datang <span role="img" aria-label="salam">👋</span>
        </h2>
        <p class="mt-1 text-base text-slate-500">Silakan masuk menggunakan akun yang telah diberikan.</p>
    </div>

    <x-auth-session-status class="mb-5" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <div class="space-y-2">
            <x-input-label for="username" value="Username" class="text-slate-700" />

            <x-text-input
                id="username"
                class="block h-[3.625rem] w-full rounded-xl border-slate-200 bg-slate-50 px-4 text-base text-slate-800 shadow-none placeholder:text-slate-400 focus:border-[#2e5c8c] focus:ring-[#2e5c8c]"
                type="text"
                name="username"
                :value="old('username')"
                required
                autofocus
                autocomplete="username"
                placeholder="Masukkan username"
            />

            <x-input-error
                :messages="$errors->get('username')"
                class="mt-2"
            />
        </div>

        <div class="space-y-2" x-data="{ showPassword: false }">
            <x-input-label for="password" value="Password" class="text-slate-700" />

            <div class="relative">
                <x-text-input
                    id="password"
                    class="block h-[3.625rem] w-full rounded-xl border-slate-200 bg-slate-50 px-4 pr-12 text-base text-slate-800 shadow-none placeholder:text-slate-400 focus:border-[#2e5c8c] focus:ring-[#2e5c8c]"
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder="Masukkan password"
                    x-bind:type="showPassword ? 'text' : 'password'"
                />
                <button
                    type="button"
                    class="absolute inset-y-0 right-0 inline-flex items-center px-4 text-slate-400 transition hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#2e5c8c]"
                    x-on:click="showPassword = ! showPassword"
                    x-bind:aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                    x-bind:aria-pressed="showPassword.toString()"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" x-bind:class="{ 'hidden': showPassword }">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6.25 9.75-6.25S21.75 12 21.75 12 18.25 18.25 12 18.25 2.25 12 2.25 12Z"/>
                        <circle cx="12" cy="12" r="2.75"/>
                    </svg>
                    <svg class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" x-bind:class="{ 'hidden': ! showPassword }">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18M10.58 10.59a2 2 0 0 0 2.83 2.83"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.88 5.9A10.9 10.9 0 0 1 12 5.75c6.25 0 9.75 6.25 9.75 6.25a17.2 17.2 0 0 1-3.15 3.8M6.1 6.1C3.6 7.8 2.25 12 2.25 12s3.5 6.25 9.75 6.25c1.12 0 2.14-.2 3.05-.53"/>
                    </svg>
                </button>
            </div>

            <x-input-error
                :messages="$errors->get('password')"
                class="mt-2"
            />
        </div>

        <button
            type="submit"
            class="inline-flex h-[3.625rem] w-full items-center justify-center gap-3 rounded-xl bg-gradient-to-r from-[#1e416a] to-[#315e8b] px-5 text-base font-semibold text-white shadow-lg shadow-blue-900/15 transition hover:brightness-105 focus:outline-none focus:ring-2 focus:ring-[#2e5c8c] focus:ring-offset-2 active:brightness-95"
        >
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 8.25V5.5A1.5 1.5 0 0 0 12 4H5.5A1.5 1.5 0 0 0 4 5.5v13A1.5 1.5 0 0 0 5.5 20H12a1.5 1.5 0 0 0 1.5-1.5v-2.75M9 12h11m0 0-4-4m4 4-4 4"/>
            </svg>
            Login
        </button>

        <div class="flex items-center justify-between gap-4 text-sm">
            <label for="remember_me" class="inline-flex items-center gap-2 text-slate-500">
                <input
                    id="remember_me"
                    type="checkbox"
                    class="h-5 w-5 rounded border-slate-300 text-[#2e5c8c] shadow-sm focus:ring-[#2e5c8c]"
                    name="remember"
                    @checked(old('remember'))
                >
                <span>Ingat saya</span>
            </label>
            <a class="font-medium text-[#2e5c8c] transition hover:text-[#1e416a] hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2e5c8c] focus-visible:ring-offset-2" href="{{ route('password.request') }}">
                Lupa password?
            </a>
        </div>
    </form>
</x-guest-layout>
