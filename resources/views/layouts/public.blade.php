<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title', config('app.name', 'GEMS-AMES'))</title>

        {{-- Apply a saved dark/light choice before paint; default follows the system. --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
                        document.documentElement.classList.add('dark');
                    }
                } else if (appearance === 'dark') {
                    document.documentElement.classList.add('dark');
                }
            })();
        </script>

        <style>
            html { background-color: oklch(1 0 0); }
            html.dark { background-color: oklch(0.145 0 0); }
        </style>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @fonts

        @vite(['resources/css/app.css'])
    </head>
    <body class="flex min-h-screen flex-col font-sans antialiased bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100">
        <a
            href="#main-content"
            class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-red-700 focus:shadow-lg dark:focus:bg-slate-900 dark:focus:text-red-400"
        >
            Skip to content
        </a>

        <header class="border-b border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
                <a href="/" class="flex items-center gap-3">
                    <div class="flex size-11 items-center justify-center rounded-xl bg-red-700 text-lg font-bold text-white">G</div>
                    <div>
                        <p class="text-lg font-bold tracking-tight text-slate-900 dark:text-slate-100">GEMS-AMES</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Enrollment Management System</p>
                    </div>
                </a>

                <a href="/" class="rounded-md px-2 py-1 text-sm font-medium text-slate-600 transition hover:text-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700 dark:text-slate-400">
                    Home
                </a>
            </div>
        </header>

        <main id="main-content" class="mx-auto w-full max-w-7xl flex-1 px-4 py-8 sm:px-6 lg:px-8">
            @yield('content')
        </main>

        <footer class="border-t border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900">
            <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-5 text-center text-xs text-slate-500 dark:text-slate-400 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8 lg:text-left">
                <p>GEMS-AMES &mdash; Enrollment Management System</p>
                <p>&copy; {{ date('Y') }}. All rights reserved.</p>
            </div>
        </footer>

        @stack('scripts')
    </body>
</html>
