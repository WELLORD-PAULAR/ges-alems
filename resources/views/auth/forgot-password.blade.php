@extends('layouts.verification')

@section('title', 'Forgot password - GEMS-AMES')

@section('content')
<div class="mx-auto max-w-md space-y-6 rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-6 shadow-sm sm:p-8">
    <div><h1 class="text-lg font-semibold">Forgot password</h1><p class="text-sm text-slate-500 dark:text-slate-400">Enter your email to receive a password reset link.</p></div>

    @if ($status)<p class="text-center text-sm font-medium text-green-600" role="status">{{ $status }}</p>@endif

    @if ($errors->any())<div role="alert" class="rounded-lg border border-red-300 dark:border-red-800 bg-red-50 dark:bg-red-950/40 p-4 text-sm text-red-900 dark:text-red-200"><ul class="list-disc pl-5">@foreach ($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div class="grid gap-2">
            <label for="email" class="block text-sm font-medium">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" placeholder="email@example.com" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm" @error('email') aria-invalid="true" @enderror>
            @error('email')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror
        </div>

        <button type="submit" data-test="email-password-reset-link-button" class="inline-flex h-11 w-full items-center justify-center rounded-md bg-red-700 px-4 text-sm font-semibold text-white hover:bg-red-800">Email password reset link</button>
    </form>

    <p class="text-center text-sm text-slate-500 dark:text-slate-400">Or, return to <a href="{{ route('login') }}" class="text-red-700 dark:text-red-400 underline">log in</a>.</p>
</div>
@endsection
