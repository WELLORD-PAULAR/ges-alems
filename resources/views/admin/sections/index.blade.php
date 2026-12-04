@extends('layouts.admin')

@section('title', 'Sections - GEMS-AMES')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight">Section Management</h1>
    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Create and manage grade-level sections per school year.</p>
</div>

@if (session('toast'))<div role="status" class="mb-4 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-4 py-3 text-sm">{{ session('toast.message') }}</div>@endif

@if ($errors->any())
    <div role="alert" class="mb-4 rounded-lg border border-red-300 dark:border-red-800 bg-red-50 dark:bg-red-950/40 p-4 text-sm text-red-900 dark:text-red-200"><ul class="list-disc pl-5">@foreach ($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div>
@endif

<form method="GET" action="{{ route('admin.sections.index') }}" class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-end">
    <div class="flex-1">
        <label for="school_year_filter" class="block text-sm font-medium">School year</label>
        <select id="school_year_filter" name="school_year" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">
            <option value="all" @selected($filter == 'all')>All years</option>
            <option value="{{ $currentSchoolYear }}" @selected($filter == $currentSchoolYear)>{{ $currentSchoolYear }}</option>
            @foreach ($schoolYears as $y)<option value="{{ $y }}" @selected($filter == $y)>{{ $y }}</option>@endforeach
        </select>
    </div>
    <button type="submit" class="h-11 rounded-md bg-red-700 px-4 text-sm font-semibold text-white">Filter</button>
</form>

<div class="grid items-start gap-6 lg:grid-cols-[22rem_1fr]">
    <section class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm">
        <h2 class="mb-2 text-lg font-semibold">Add section</h2>
        <form method="POST" action="{{ route('admin.sections.store') }}" class="space-y-4">
            @csrf
            <div><label for="name" class="block text-sm font-medium">Name</label><input id="name" name="name" value="{{ old('name') }}" required maxlength="50" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">@error('name')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</div>
            <div><label for="grade_level" class="block text-sm font-medium">Grade level</label><select id="grade_level" name="grade_level" required class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm"><option value="">Select</option>@foreach ($grades as $g)<option value="{{ $g['value'] }}" @selected(old('grade_level') == $g['value'])>{{ $g['label'] }}</option>@endforeach</select>@error('grade_level')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</div>
            <div><label for="school_year" class="block text-sm font-medium">School year</label><input id="school_year" name="school_year" value="{{ old('school_year', $currentSchoolYear) }}" required pattern="\d{4}-\d{4}" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">@error('school_year')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</div>
            <button type="submit" class="h-11 w-full rounded-md bg-red-700 px-4 text-sm font-semibold text-white">Add section</button>
        </form>
    </section>

    <section class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-sm">
        <h2 class="border-b border-slate-100 dark:border-slate-800 p-4 text-lg font-semibold">Sections</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-950 text-left text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Name</th><th class="px-4 py-3">Grade</th><th class="px-4 py-3">Year</th><th class="px-4 py-3">Students</th><th class="px-4 py-3">Assignments</th><th class="px-4 py-3">Actions</th></tr></thead>
                <tbody>
                    @forelse ($sections as $s)
                        <tr class="border-t border-slate-100 dark:border-slate-800">
                            <td class="px-4 py-3 font-semibold">{{ $s['name'] }}</td><td class="px-4 py-3">{{ $s['grade_label'] }}</td><td class="px-4 py-3">{{ $s['school_year'] }}</td><td class="px-4 py-3">{{ $s['enrollments_count'] }}</td><td class="px-4 py-3">{{ $s['assignments_count'] }}</td>
                            <td class="px-4 py-3">
                                <details class="text-sm"><summary class="cursor-pointer">Edit</summary>
                                    <form method="POST" action="{{ route('admin.sections.update', $s['id']) }}" class="mt-2 space-y-2">
                                        @csrf @method('PUT')
                                        <label class="block text-xs font-medium">Name<input name="name" value="{{ $s['name'] }}" required maxlength="50" class="mt-1 h-10 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3"></label>
                                        <label class="block text-xs font-medium">Grade<select name="grade_level" class="mt-1 h-10 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3">@foreach ($grades as $g)<option value="{{ $g['value'] }}" @selected($s['grade_level'] == $g['value'])>{{ $g['label'] }}</option>@endforeach</select></label>
                                        <label class="block text-xs font-medium">Year<input name="school_year" value="{{ $s['school_year'] }}" required class="mt-1 h-10 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3"></label>
                                        <button type="submit" class="h-10 w-full rounded-md bg-red-700 px-3 text-sm font-semibold text-white">Save</button>
                                    </form>
                                </details>
                                <form method="POST" action="{{ route('admin.sections.destroy', $s['id']) }}" class="mt-2" onsubmit="return confirm('Delete {{ $s['name'] }}?')">@csrf @method('DELETE')<button type="submit" class="rounded-md border border-red-300 dark:border-red-800 px-3 py-2 text-sm font-medium text-red-700 dark:text-red-400">Delete</button></form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">No sections found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
