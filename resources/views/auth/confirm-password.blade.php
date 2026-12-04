@extends('layouts.verification')

@section('title', 'Confirm password - GEMS-AMES')

@section('content')
<div class="mx-auto max-w-md space-y-6 rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-6 shadow-sm sm:p-8">
    <div>
        <h1 class="text-lg font-semibold">Confirm password</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">This is a secure area of the application. Please confirm your password before continuing.</p>
    </div>

    @if ($errors->any())<div role="alert" class="rounded-lg border border-red-300 dark:border-red-800 bg-red-50 dark:bg-red-950/40 p-4 text-sm text-red-900 dark:text-red-200"><ul class="list-disc pl-5">@foreach ($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif

    {{-- Passkey confirmation deferred; password works without Inertia. --}}

    <form method="POST" action="{{ route('password.confirm.store') }}" class="space-y-6">
        @csrf

        <div class="grid gap-2">
            <label for="password" class="block text-sm font-medium">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password" autofocus class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm" @error('password') aria-invalid="true" @enderror>
            @error('password')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror
        </div>

        <button type="submit" data-test="confirm-password-button" class="inline-flex h-11 w-full items-center justify-center rounded-md bg-red-700 px-4 text-sm font-semibold text-white hover:bg-red-800">Confirm password</button>
    </form>
</div>
@endsection
