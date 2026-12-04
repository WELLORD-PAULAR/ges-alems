<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title', 'GEMS-AMES')</title>
        <script>(function(){const a='{{ $appearance ?? "system" }}';if(a==='system'){if(window.matchMedia('(prefers-color-scheme: dark)').matches){document.documentElement.classList.add('dark');}}else if(a==='dark'){document.documentElement.classList.add('dark');}})();</script>
        <style>html{background-color:oklch(1 0 0);}html.dark{background-color:oklch(0.145 0 0);}</style>
        <link rel="icon" href="/favicon.ico" sizes="any"><link rel="icon" href="/favicon.svg" type="image/svg+xml">
        @fonts @vite(['resources/css/app.css'])
    </head>
    <body class="font-sans antialiased bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100">
        <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-red-700 dark:focus:bg-slate-900">Skip to content</a>
        <header class="border-b border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
                <a href="/" class="font-bold text-red-700 dark:text-red-400">GEMS-AMES</a>
                <nav aria-label="Verification" class="flex flex-wrap gap-1"><a href="{{ route('verification.index') }}" class="rounded-md px-3 py-2 text-sm font-medium text-slate-600 dark:text-slate-300">Verification</a>@auth<form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="rounded-md border border-slate-300 px-3 py-2 text-sm font-medium dark:border-slate-600">Log out</button></form>@endauth</nav>
            </div>
        </header>
        <main id="main-content" class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6">@yield('content')</main>
        @stack('scripts')
    </body>
</html>
