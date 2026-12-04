@extends('layouts.verification')

@section('title', 'Two-factor authentication - GEMS-AMES')

@section('content')
<div class="mx-auto max-w-md space-y-6 rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-6 shadow-sm sm:p-8">
    <div><h1 class="text-lg font-semibold">Two-factor authentication</h1><p class="text-sm text-slate-500 dark:text-slate-400">Enter your authentication code, or use a recovery code.</p></div>

    @if ($errors->any())<div role="alert" class="rounded-lg border border-red-300 dark:border-red-800 bg-red-50 dark:bg-red-950/40 p-4 text-sm text-red-900 dark:text-red-200"><ul class="list-disc pl-5">@foreach ($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif

    <form method="POST" action="{{ route('two-factor.login.store') }}" class="space-y-4">
        @csrf

        <div class="flex flex-col items-center justify-center space-y-3 text-center">
            <label for="code" class="block text-sm font-medium">Authentication code</label>
            <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="\d{6}" maxlength="6" required autofocus value="{{ old('code') }}" class="h-12 w-40 rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-center text-lg tracking-widest" @error('code') aria-invalid="true" @enderror>
            @error('code')<p class="text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="inline-flex h-11 w-full items-center justify-center rounded-md bg-red-700 px-4 text-sm font-semibold text-white hover:bg-red-800">Continue</button>
    </form>

    <details class="rounded-lg border border-slate-200 dark:border-slate-700 p-4">
        <summary class="cursor-pointer text-sm font-medium">Use a recovery code</summary>
        <form method="POST" action="{{ route('two-factor.login.store') }}" class="mt-4 space-y-4">
            @csrf
            <label for="recovery_code" class="block text-sm font-medium">Recovery code</label>
            <input id="recovery_code" name="recovery_code" type="text" placeholder="Enter recovery code" required value="{{ old('recovery_code') }}" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm" @error('recovery_code') aria-invalid="true" @enderror>
            @error('recovery_code')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror
            <button type="submit" class="inline-flex h-11 w-full items-center justify-center rounded-md bg-red-700 px-4 text-sm font-semibold text-white hover:bg-red-800">Continue</button>
        </form>
    </details>
</div>
@endsection
