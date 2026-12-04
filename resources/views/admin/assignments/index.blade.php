@extends('layouts.admin')

@section('title', 'Assignments - GEMS-AMES')

@php
    $schoolYears = $schoolYears ?? config('school.school_years');
@endphp

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight">Assignment Management</h1>
    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Assign teachers to subjects in sections.</p>
</div>

@if (session('toast'))<div role="status" class="mb-4 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-4 py-3 text-sm">{{ session('toast.message') }}</div>@endif

@if ($errors->any())
    <div role="alert" class="mb-4 rounded-lg border border-red-300 dark:border-red-800 bg-red-50 dark:bg-red-950/40 p-4 text-sm text-red-900 dark:text-red-200"><ul class="list-disc pl-5">@foreach ($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div>
@endif

<section class="mb-6 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm">
    <h2 class="mb-4 text-base font-bold">Filters</h2>
    <form method="GET" action="{{ route('admin.assignments.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <div><label class="block text-xs font-medium">School year<select name="school_year" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">@foreach ($schoolYears as $y)<option value="{{ $y }}" @selected($filters['school_year'] == $y)>{{ $y }}</option>@endforeach</select></label></div>
        <div><label class="block text-xs font-medium">Term<select name="term" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm"><option value="">All</option>@foreach ($terms as $t)<option value="{{ $t['value'] }}" @selected($filters['term'] == $t['value'])>{{ $t['label'] }}</option>@endforeach</select></label></div>
        <div><label class="block text-xs font-medium">Teacher<select name="teacher_id" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm"><option value="">All</option>@foreach ($teachers as $t)<option value="{{ (int) $t['id'] }}" @selected($filters['teacher_id'] == $t['id'])>{{ $t['full_name'] }}</option>@endforeach</select></label></div>
        <div><label class="block text-xs font-medium">Section<select name="section_id" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm"><option value="">All</option>@foreach ($sections as $s)@if ($s['school_year'] == $filters['school_year'])<option value="{{ (int) $s['id'] }}" @selected($filters['section_id'] == $s['id'])>{{ $s['grade_label'] }} - {{ $s['name'] }}</option>@endif @endforeach</select></label></div>
        <div class="flex items-end"><button type="submit" class="h-11 w-full rounded-md bg-red-700 px-4 text-sm font-semibold text-white">Filter</button></div>
    </form>
</section>

<div class="mb-6 grid items-start gap-6 lg:grid-cols-[22rem_1fr]">
    <section class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm">
        <h2 class="mb-2 text-lg font-semibold">Add assignment</h2>
        <form method="POST" action="{{ route('admin.assignments.store') }}" class="space-y-3">
            @csrf
            <label class="block text-sm font-medium">Teacher<select name="teacher_id" required class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm"><option value="">Select</option>@foreach ($teachers as $t)<option value="{{ (int) $t['id'] }}">{{ $t['full_name'] }}</option>@endforeach</select></label>
            <label class="block text-sm font-medium">Subject<select name="subject_id" required class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm"><option value="">Select</option>@foreach ($subjects as $s)<option value="{{ (int) $s['id'] }}">{{ $s['code'] }} — {{ $s['name'] }}</option>@endforeach</select></label>
            <label class="block text-sm font-medium">Section<select name="section_id" required class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm"><option value="">Select</option>@foreach ($sections as $s)<option value="{{ (int) $s['id'] }}">{{ $s['grade_label'] }} — {{ $s['name'] }} ({{ $s['school_year'] }})</option>@endforeach</select></label>
            <label class="block text-sm font-medium">School year<input name="school_year" value="{{ old('school_year', $filters['school_year']) }}" required pattern="\d{4}-\d{4}" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm"></label>
            <label class="block text-sm font-medium">Term<select name="term" required class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">@foreach ($terms as $t)<option value="{{ $t['value'] }}">{{ $t['label'] }}</option>@endforeach</select></label>
            @error('assignment')<p class="text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror
            <button type="submit" class="h-11 w-full rounded-md bg-red-700 px-4 text-sm font-semibold text-white">Add assignment</button>
        </form>
    </section>

    <section class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-sm">
        <h2 class="border-b border-slate-100 dark:border-slate-800 p-4 text-lg font-semibold">Assignments</h2>
        @if ($filters['teacher_id'] || $filters['section_id'])
            <div class="flex flex-wrap gap-2 border-b border-slate-100 dark:border-slate-800 p-4">
                @if ($filters['teacher_id'] && $teacherTotal !== null)
                    <form method="POST" action="{{ route('admin.teachers.assignments.destroy', $filters['teacher_id']) }}" onsubmit="return confirm('Delete all assignments for this teacher?')">@csrf @method('DELETE')<input type="hidden" name="school_year" value="{{ $filters['school_year'] }}"><button type="submit" class="rounded-md border border-red-300 dark:border-red-800 px-3 py-2 text-sm font-medium text-red-700 dark:text-red-400">Delete all for teacher ({{ $teacherTotal }})</button></form>
                @endif
                @if ($filters['section_id'] && $sectionTotal !== null)
                    <form method="POST" action="{{ route('admin.sections.assignments.destroy', $filters['section_id']) }}" onsubmit="return confirm('Delete all assignments for this section?')">@csrf @method('DELETE')<button type="submit" class="rounded-md border border-red-300 dark:border-red-800 px-3 py-2 text-sm font-medium text-red-700 dark:text-red-400">Delete all for section ({{ $sectionTotal }})</button></form>
                @endif
            </div>
        @endif
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-950 text-left text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Teacher</th><th class="px-4 py-3">Subject</th><th class="px-4 py-3">Section</th><th class="px-4 py-3">Year</th><th class="px-4 py-3">Term</th><th class="px-4 py-3">Actions</th></tr></thead>
                <tbody>
                    @if (! empty($assignments))
                        @foreach ($assignments as $a)
                        <tr class="border-t border-slate-100 dark:border-slate-800">
                            <td class="px-4 py-3">{{ $a['teacher_name'] }}</td><td class="px-4 py-3">{{ $a['subject_code'] }}</td><td class="px-4 py-3">{{ $a['grade_label'] }} - {{ $a['section_name'] }}</td><td class="px-4 py-3">{{ $a['school_year'] }}</td><td class="px-4 py-3">{{ $a['term_label'] }}</td>
                            <td class="px-4 py-3"><form method="POST" action="{{ route('admin.assignments.destroy', $a['id']) }}" onsubmit="return confirm('Delete assignment?')">@csrf @method('DELETE')<button type="submit" class="rounded-md border border-red-300 dark:border-red-800 px-3 py-2 text-sm font-medium text-red-700 dark:text-red-400">Delete</button></form></td>
                        </tr>
                        @endforeach
                    @else
                        <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">No assignments found.</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
