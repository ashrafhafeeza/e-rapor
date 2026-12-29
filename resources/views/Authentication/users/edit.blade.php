<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Ubah Data User</h1>
        <p class="small mb-0 text-secondary">Perbarui informasi akun, role, atau status akses.</p>
    </x-slot>

    @include('Authentication.users._form')
</x-it-support-layout>
