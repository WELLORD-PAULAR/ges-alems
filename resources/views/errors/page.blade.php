<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <title>{{ $title }} | {{ config('app.name') }}</title>
        <style>
            body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f8fafc; color: #0f172a; font-family: system-ui, sans-serif; }
            main { max-width: 32rem; padding: 3rem 2rem; text-align: center; }
            .code { color: #64748b; font-size: .875rem; font-weight: 700; letter-spacing: .12em; }
            h1 { margin: 1rem 0; font-size: 2rem; }
            p { color: #475569; line-height: 1.6; }
            a { display: inline-block; margin-top: 1rem; color: #1d4ed8; font-weight: 600; }
        </style>
    </head>
    <body>
        <main>
            <div class="code">{{ $code }}</div>
            <h1>{{ $title }}</h1>
            <p>{{ $message }}</p>
            <a href="{{ url('/') }}">Return to home</a>
        </main>
    </body>
</html>
