@extends('layouts.teacher')

@section('title', 'Teacher Dashboard - GEMS-AMES')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold">Teacher Dashboard</h1>
    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">View students enrolled in your assigned sections. School year {{ $schoolYear }}.</p>
</div>

<section class="mb-6 grid gap-4 sm:grid-cols-3" aria-label="Summary">
    <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm"><p class="text-sm font-medium text-slate-500 dark:text-slate-400">Verified</p><p class="mt-2 text-3xl font-bold text-green-600">{{ $counts['verified'] }}</p></div>
    <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm"><p class="text-sm font-medium text-slate-500 dark:text-slate-400">Pending</p><p class="mt-2 text-3xl font-bold text-yellow-600">{{ $counts['pending'] }}</p></div>
    <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm"><p class="text-sm font-medium text-slate-500 dark:text-slate-400">Rejected</p><p class="mt-2 text-3xl font-bold text-red-600">{{ $counts['rejected'] }}</p></div>
</section>

<section class="mb-6" aria-labelledby="records">
    <h2 id="records" class="mb-2 text-lg font-semibold text-slate-900 dark:text-slate-100">Student Records</h2>
    <p class="mb-4 text-sm text-slate-500 dark:text-slate-400">Filter students by grade level and verification status.</p>

    <form method="GET" action="{{ route('teacher.dashboard') }}" class="flex flex-col gap-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm sm:flex-row sm:items-end">
        <div class="grid flex-1 gap-2"><label for="grade-filter" class="text-sm font-medium text-slate-700 dark:text-slate-300">Grade Level</label><select id="grade-filter" name="grade" class="h-10 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm"><option value="all" @selected($filters['grade'] == 'all')>All Grades</option>@foreach ($grades as $g)<option value="{{ $g['value'] }}" @selected($filters['grade'] == $g['value'])>{{ $g['label'] }}</option>@endforeach</select></div>
        <div class="grid flex-1 gap-2"><label for="status-filter" class="text-sm font-medium text-slate-700 dark:text-slate-300">Verification Status</label><select id="status-filter" name="status" class="h-10 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm"><option value="all" @selected($filters['status'] == 'all')>All Statuses</option><option value="verified" @selected($filters['status'] == 'verified')>Verified</option><option value="pending" @selected($filters['status'] == 'pending')>Pending</option><option value="rejected" @selected($filters['status'] == 'rejected')>Rejected</option></select></div>
        <div class="flex gap-2"><button type="submit" class="h-10 rounded-md bg-red-700 px-4 text-sm font-medium text-white">Filter</button><a href="{{ route('teacher.dashboard', ['grade' => 'all', 'status' => 'all']) }}" class="inline-flex h-10 items-center rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-4 text-sm font-medium text-slate-700 dark:text-slate-300">Clear Filters</a></div>
    </form>
</section>

@foreach (['verified' => 'Verified Students', 'pending' => 'Pending Students', 'rejected' => 'Rejected Students'] as $key => $title)
    @php $rows = $groups[$key] ?? []; @endphp
    <section class="mb-6 overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-sm" aria-labelledby="group-{{ $key }}">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 p-4"><h3 id="group-{{ $key }}" class="font-semibold">{{ $title }}</h3><span class="rounded-full bg-slate-100 dark:bg-slate-800 px-3 py-1 text-sm font-semibold">{{ count($rows) }}</span></div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-left text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Student</th><th class="px-4 py-3">Grade</th><th class="px-4 py-3">Section</th><th class="px-4 py-3">Status</th></tr></thead>
                <tbody>
                    @if (! empty($rows))
                        @foreach ($rows as $r)
                            <tr class="border-t border-slate-100 dark:border-slate-800"><td class="px-4 py-3 font-semibold">{{ $r['student_name'] }}</td><td class="px-4 py-3">{{ $r['grade_label'] }}</td><td class="px-4 py-3">{{ $r['section_name'] }}</td><td class="px-4 py-3">{{ $r['status'] }}</td></tr>
                        @endforeach
                    @else
                        <tr><td colspan="4" class="px-4 py-10 text-center text-slate-500">No students.</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
    </section>
@endforeach
@endsection
