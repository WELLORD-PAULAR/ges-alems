@extends('layouts.verification')

@section('title', 'Profile settings - GEMS-AMES')

@section('content')
<h1 class="sr-only">Profile settings</h1>

<div class="flex flex-col space-y-6">
    <div><h2 class="text-lg font-semibold">Profile</h2><p class="text-sm text-slate-500 dark:text-slate-400">Update your name and email address.</p></div>

    @if (session('toast'))<div role="status" class="rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-4 py-3 text-sm">{{ session('toast.message') }}</div>@endif

    @if ($errors->any())<div role="alert" class="rounded-lg border border-red-300 dark:border-red-800 bg-red-50 dark:bg-red-950/40 p-4 text-sm text-red-900 dark:text-red-200"><ul class="list-disc pl-5">@foreach ($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif

    <form method="POST" action="{{ route('profile.update') }}" class="space-y-6">
        @csrf @method('PATCH')

        <div class="grid gap-2">
            <label for="name" class="block text-sm font-medium">Name</label>
            <input id="name" name="name" value="{{ old('name', auth()->user()->name) }}" required maxlength="255" autocomplete="name" placeholder="Full name" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm" @error('name') aria-invalid="true" @enderror>
            @error('name')<p class="mt-2 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror
        </div>

        <div class="grid gap-2">
            <label for="email" class="block text-sm font-medium">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email', auth()->user()->email) }}" required maxlength="255" autocomplete="email" placeholder="Email address" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm" @error('email') aria-invalid="true" @enderror>
            @error('email')<p class="mt-2 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror
        </div>

        @if ($mustVerifyEmail && ! auth()->user()->email_verified_at)
            <p class="-mt-4 text-sm text-slate-500 dark:text-slate-400">
                Your email address is unverified.
                <a href="{{ route('verification.notice') }}" class="underline underline-offset-4">Click here to re-send the verification email.</a>
                <form method="POST" action="{{ route('verification.send') }}" class="mt-2">@csrf<button type="submit" class="rounded-md border border-slate-300 dark:border-slate-600 px-3 py-1.5 text-sm">Re-send verification email</button></form>
            </p>
            @if ($status === 'verification-link-sent')<p class="mt-2 text-sm font-medium text-green-600">A new verification link has been sent to your email address.</p>@endif
        @endif

        <button type="submit" class="inline-flex h-11 items-center justify-center rounded-md bg-red-700 px-4 text-sm font-semibold text-white hover:bg-red-800">Save</button>
    </form>

    <section class="rounded-xl border border-red-300 dark:border-red-800 bg-white dark:bg-slate-900 p-5" aria-labelledby="delete">
        <h2 id="delete" class="text-base font-semibold text-red-700 dark:text-red-400">Delete account</h2>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Permanently delete your account and data.</p>
        <form method="POST" action="{{ route('profile.destroy') }}" class="mt-4 space-y-3" onsubmit="return confirm('Are you sure? This cannot be undone.')">
            @csrf @method('DELETE')
            <label for="delete_password" class="block text-sm font-medium">Confirm current password</label>
            <input id="delete_password" name="password" type="password" required autocomplete="current-password" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm" @error('password') aria-invalid="true" @enderror>
            @error('password')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror
            <button type="submit" class="inline-flex h-11 items-center justify-center rounded-md bg-red-700 px-4 text-sm font-semibold text-white hover:bg-red-800">Delete account</button>
        </form>
    </section>
</div>
@endsection
