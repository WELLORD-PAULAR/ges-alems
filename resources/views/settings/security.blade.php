@extends('layouts.verification')

@section('title', 'Security settings - GEMS-AMES')

@section('content')
<h1 class="sr-only">Security settings</h1>

<div class="space-y-8">
    <section class="space-y-4" aria-labelledby="password">
        <div><h2 id="password" class="text-lg font-semibold">Update password</h2><p class="text-sm text-slate-500 dark:text-slate-400">Keep your account secure with a strong, unique password.</p></div>

        @if (session('toast'))<div role="status" class="rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-4 py-3 text-sm">{{ session('toast.message') }}</div>@endif

        @if ($errors->any())<div role="alert" class="rounded-lg border border-red-300 dark:border-red-800 bg-red-50 dark:bg-red-950/40 p-4 text-sm text-red-900 dark:text-red-200"><ul class="list-disc pl-5">@foreach ($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif

        <form method="POST" action="{{ route('user-password.update') }}" class="space-y-4">
            @csrf @method('PUT')

            <div><label for="current_password" class="block text-sm font-medium">Current password</label><input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm" @error('current_password') aria-invalid="true" @enderror>@error('current_password')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</div>
            <div><label for="password" class="block text-sm font-medium">New password</label><input id="password" name="password" type="password" required autocomplete="new-password" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm" @error('password') aria-invalid="true" @enderror>@error('password')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror<p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $passwordRules }}</p></div>
            <div><label for="password_confirmation" class="block text-sm font-medium">Confirm new password</label><input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">@error('password_confirmation')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</div>

            <button type="submit" class="inline-flex h-11 items-center justify-center rounded-md bg-red-700 px-4 text-sm font-semibold text-white hover:bg-red-800">Save password</button>
        </form>
    </section>

    {{-- 2FA + passkeys: slice-14f3b/c. Props are available but rendered by the deferred Blade slices. --}}
</div>
@endsection
