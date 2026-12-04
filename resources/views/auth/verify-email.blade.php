@extends('layouts.verification')

@section('title', 'Email verification - GEMS-AMES')

@section('content')
<div class="mx-auto max-w-md space-y-6 rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-6 shadow-sm sm:p-8 text-center">
    <div><h1 class="text-lg font-semibold">Email verification</h1><p class="text-sm text-slate-500 dark:text-slate-400">Please verify your email address by clicking on the link we just emailed to you.</p></div>

    @if ($status === 'verification-link-sent')
        <p class="text-sm font-medium text-green-600" role="status">A new verification link has been sent to the email address you provided during registration.</p>
    @endif

    <div class="space-y-6">
        <form method="POST" action="{{ route('verification.send') }}">@csrf<button type="submit" class="inline-flex h-11 items-center justify-center rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-4 text-sm font-medium">Resend verification email</button></form>
        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="mx-auto block text-sm text-red-700 dark:text-red-400 underline">Log out</button></form>
    </div>
</div>
@endsection
