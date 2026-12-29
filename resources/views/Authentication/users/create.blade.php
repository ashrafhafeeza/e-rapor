<x-it-support-layout :user="$user">
    <x-slot name="header">
        <h1 class="h5 mb-1 text-truncate fw-semibold text-dark">Tambah User</h1>
        <p class="small mb-0 text-secondary">Buat akun internal dan tentukan role yang dapat diakses.</p>
    </x-slot>

    @include('Authentication.users._form')
</x-it-support-layout>
