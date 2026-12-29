<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>E-Rapor</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-900 antialiased">
        <main class="flex min-h-screen items-center justify-center bg-slate-100 px-4 py-8 sm:px-6">
            <div class="w-full max-w-[34.125rem]">
                <section class="rounded-[1.75rem] bg-white px-6 py-8 shadow-xl shadow-slate-900/5 ring-1 ring-slate-200 sm:px-11 sm:py-11">
                    <header class="mb-9 text-center">
                        <a href="/" class="mx-auto flex h-[5.375rem] w-[5.375rem] items-center justify-center rounded-[1.25rem] bg-[#254b78] text-white shadow-lg shadow-blue-900/20" aria-label="E-Rapor">
                            <svg class="h-10 w-10" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M12 6.25C9.92 4.86 7.35 4.1 4.5 4.1c-.83 0-1.5.67-1.5 1.5v12.8c0 .83.67 1.5 1.5 1.5 2.85 0 5.42.76 7.5 2.15V6.25Zm1.5 0v15.8c2.08-1.39 4.65-2.15 7.5-2.15.83 0 1.5-.67 1.5-1.5V5.6c0-.83-.67-1.5-1.5-1.5-2.85 0-5.42.76-7.5 2.15Z"/>
                            </svg>
                        </a>
                        <h1 class="mt-5 text-[2rem] font-bold leading-tight tracking-tight text-[#24476a]">E-Rapor</h1>
                        <p class="mt-1 text-base leading-6 text-slate-500">
                            Sistem Informasi E-Rapor<br>
                            Kurikulum Merdeka
                        </p>
                    </header>

                    {{ $slot }}
                </section>

                <footer class="mt-6 flex items-center justify-center gap-2 text-center text-sm text-slate-500">
                    <svg class="h-4 w-4 shrink-0 text-[#2e5c8c]" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm0-11a1 1 0 1 0 0-2 1 1 0 0 0 0 2Zm-1 2a1 1 0 1 0 0 2h.25v2.5H9a1 1 0 1 0 0 2h2a1 1 0 1 0 0-2h-.25V10a1 1 0 0 0-1-1H9Z" clip-rule="evenodd"/>
                    </svg>
                    <span>Akun dikelola oleh IT Support Yayasan</span>
                </footer>
            </div>
        </main>
    </body>
</html>
