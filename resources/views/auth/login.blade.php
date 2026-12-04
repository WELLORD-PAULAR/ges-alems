@extends('layouts.verification')

@section('title', 'Log in - GEMS-AMES')

@section('content')
<div class="mx-auto max-w-md rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-6 shadow-sm sm:p-8">
    @if ($status)<p class="mb-4 rounded-lg border border-green-200 dark:border-green-900 bg-green-50 dark:bg-green-950/40 px-4 py-3 text-sm font-medium text-green-700 dark:text-green-400" role="status">{{ $status }}</p>@endif

    <h1 class="mb-4 text-lg font-semibold text-slate-900 dark:text-slate-100">Log in</h1>

    {{-- Passkey login deferred; password login works without Inertia. --}}

    @if ($errors->any())<div role="alert" class="mb-4 rounded-lg border border-red-300 dark:border-red-800 bg-red-50 dark:bg-red-950/40 p-4 text-sm text-red-900 dark:text-red-200"><ul class="list-disc pl-5">@foreach ($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
        @csrf

        <div class="grid gap-2">
            <label for="email" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" placeholder="Enter your email" class="h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm text-slate-900 dark:text-slate-100" @error('email') aria-invalid="true" @enderror>
            @error('email')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror
        </div>

        <div class="grid gap-2">
            <div class="flex items-center justify-between">
                <label for="password" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Password</label>
                @if ($canResetPassword)<a href="{{ route('password.request') }}" class="text-xs font-medium text-red-700 dark:text-red-400 hover:underline">Forgot password?</a>@endif
            </div>
            <input id="password" name="password" type="password" required autocomplete="current-password" class="h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm text-slate-900 dark:text-slate-100" @error('password') aria-invalid="true" @enderror>
            @error('password')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror
        </div>

        <div class="flex items-center gap-2">
            <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember')) class="h-4 w-4 accent-red-700">
            <label for="remember" class="text-sm text-slate-700 dark:text-slate-300">Remember me</label>
        </div>

        <button type="submit" class="inline-flex h-11 w-full items-center justify-center rounded-md bg-red-700 px-4 text-sm font-semibold text-white hover:bg-red-800">Log in</button>
    </form>
</div>
@endsection
