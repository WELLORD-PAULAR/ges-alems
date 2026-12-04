<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title', 'GEMS-AMES')</title>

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

        <style>html { background-color: oklch(1 0 0); } html.dark { background-color: oklch(0.145 0 0); }</style>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">

        @fonts

        @vite(['resources/css/app.css'])
    </head>
    <body class="font-sans antialiased bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100">
        <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-red-700 dark:focus:bg-slate-900">Skip to content</a>

        <div class="flex min-h-screen w-full flex-col">
            @php
                $adminNav = [
                    'admin.dashboard' => 'Dashboard',
                    'admin.masterlist.index' => 'Masterlist',
                    'admin.subjects.index' => 'Subjects',
                    'admin.teachers.index' => 'Teachers',
                    'admin.sections.index' => 'Sections',
                    'admin.sectioning.index' => 'Sectioning',
                    'admin.assignments.index' => 'Assignments',
                ];
            @endphp
            <header class="border-b border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900">
                <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
                    <a href="{{ route('admin.dashboard') }}" class="font-bold text-red-700 dark:text-red-400">GEMS-AMES</a>

                    <nav aria-label="Admin" class="hidden flex-wrap items-center gap-1 lg:flex">
                        @foreach ($adminNav as $name => $label)
                            @php
                                $active = request()->routeIs($name) || (str_ends_with($name, '.index') && request()->routeIs(substr($name, 0, -6).'.*'));
                            @endphp
                            <a
                                href="{{ route($name) }}"
                                @if ($active) aria-current="page" @endif
                                class="rounded-md px-3 py-2 text-sm font-medium {{ $active ? 'bg-red-50 text-red-700 font-semibold dark:bg-red-950/40 dark:text-red-400' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}"
                            >{{ $label }}</a>
                        @endforeach
                    </nav>

                    <div class="flex items-center gap-2">
                        @auth
                            <span class="hidden text-sm text-slate-500 sm:inline dark:text-slate-400">{{ auth()->user()->name }}</span>
                            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="rounded-md border border-slate-300 px-3 py-2 text-sm font-medium dark:border-slate-600">Log out</button></form>
                        @endauth
                    </div>
                </div>

                <nav aria-label="Admin mobile" class="mx-auto flex max-w-7xl flex-wrap gap-1 px-4 pb-3 sm:px-6 lg:hidden">
                    @foreach ($adminNav as $name => $label)
                        @php
                            $active = request()->routeIs($name) || (str_ends_with($name, '.index') && request()->routeIs(substr($name, 0, -6).'.*'));
                        @endphp
                        <a
                            href="{{ route($name) }}"
                            @if ($active) aria-current="page" @endif
                            class="rounded-md px-3 py-2 text-sm font-medium {{ $active ? 'bg-red-50 text-red-700 font-semibold dark:bg-red-950/40 dark:text-red-400' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}"
                        >{{ $label }}</a>
                    @endforeach
                </nav>
            </header>

            <main id="main-content" class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6">
                @yield('content')
            </main>
        </div>

        @stack('scripts')
    </body>
</html>
