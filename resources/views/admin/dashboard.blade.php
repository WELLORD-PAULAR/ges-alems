@extends('layouts.admin')

@section('title', 'Admin Dashboard - GEMS-AMES')

@php
    $modules = [
        ['title' => 'Masterlist', 'description' => 'View student records, customize CSV columns, and export enrollment data.', 'href' => route('admin.masterlist.index')],
        ['title' => 'Subjects', 'description' => 'Manage school subjects and offered terms.', 'href' => route('admin.subjects.index')],
        ['title' => 'Teachers', 'description' => 'Manage teacher accounts and information.', 'href' => route('admin.teachers.index')],
        ['title' => 'Sections', 'description' => 'Create and manage grade-level sections.', 'href' => route('admin.sections.index')],
        ['title' => 'Sectioning', 'description' => 'Assign enrolled students to sections.', 'href' => route('admin.sectioning.index')],
        ['title' => 'Assignments', 'description' => 'Manage teacher, subject, and section assignments.', 'href' => route('admin.assignments.index')],
    ];
@endphp

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold">Admin Dashboard</h1>
    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Welcome to the GEMS-AMES Admin Dashboard.</p>
    <p class="mt-2 text-sm font-medium">School Year: {{ $schoolYear }}</p>
</div>

<section class="mb-6 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-6" aria-labelledby="summary">
    <h2 id="summary" class="text-lg font-semibold">Enrollment Summary</h2>
    <dl class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-4">
        <div><dt class="text-xs font-medium uppercase text-slate-500 dark:text-slate-400">Total</dt><dd class="text-2xl font-bold">{{ $counts['total'] }}</dd></div>
        <div><dt class="text-xs font-medium uppercase text-slate-500 dark:text-slate-400">Pending</dt><dd class="text-2xl font-bold">{{ $counts['pending'] }}</dd></div>
        <div><dt class="text-xs font-medium uppercase text-slate-500 dark:text-slate-400">Verified</dt><dd class="text-2xl font-bold">{{ $counts['verified'] }}</dd></div>
        <div><dt class="text-xs font-medium uppercase text-slate-500 dark:text-slate-400">Rejected</dt><dd class="text-2xl font-bold">{{ $counts['rejected'] }}</dd></div>
    </dl>
</section>

<section class="space-y-4" aria-labelledby="modules">
    <div>
        <h2 id="modules" class="text-lg font-semibold text-slate-900 dark:text-slate-100">Administration Modules</h2>
        <p class="text-sm text-slate-500 dark:text-slate-400">Select a module to manage school records.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($modules as $module)
            <a href="{{ $module['href'] }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-red-200 hover:bg-red-50/50 hover:shadow-md dark:border-slate-700 dark:bg-slate-900 dark:hover:border-red-900 dark:hover:bg-red-950/40">
                <h3 class="font-semibold">{{ $module['title'] }}</h3>
                <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">{{ $module['description'] }}</p>
                <p class="mt-4 text-sm font-medium">Open module</p>
            </a>
        @endforeach
    </div>
</section>
@endsection
