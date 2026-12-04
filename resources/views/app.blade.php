<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name', 'GEMS-AMES') }}</title>
        @fonts
        @vite(['resources/css/app.css'])
    </head>
    <body class="font-sans antialiased bg-background text-foreground">
        @yield('content')
    </body>
</html>
