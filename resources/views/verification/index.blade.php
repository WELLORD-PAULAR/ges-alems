@extends('layouts.verification')

@section('title', 'Verification - GEMS-AMES')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight">Enrollment Verification</h1>
    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $total }} total.</p>
</div>

@if (session('toast'))<div role="status" class="mb-4 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-4 py-3 text-sm">{{ session('toast.message') }}</div>@endif

<section class="mb-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-4 shadow-sm">
    <form method="GET" action="{{ route('verification.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <div><label class="block text-xs font-medium">Search<input name="q" value="{{ $filters['q'] }}" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm"></label></div>
        <div><label class="block text-xs font-medium">Status<select name="status" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm"><option value="">All</option>@foreach ($statuses as $s)<option value="{{ $s['value'] }}" @selected($filters['status'] == $s['value'])>{{ $s['label'] }} ({{ $s['count'] }})</option>@endforeach</select></label></div>
        <div><label class="block text-xs font-medium">Grade<select name="grade" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm"><option value="">All</option>@foreach ($grades as $g)<option value="{{ $g['value'] }}" @selected($filters['grade'] == $g['value'])>{{ $g['label'] }}</option>@endforeach</select></label></div>
        <div><label class="block text-xs font-medium">Sex<select name="sex" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm"><option value="">All</option>@foreach ($sexes as $s)<option value="{{ $s['value'] }}" @selected($filters['sex'] == $s['value'])>{{ $s['label'] }}</option>@endforeach</select></label></div>
        <div><label class="block text-xs font-medium">School year<select name="school_year" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm"><option value="">All</option>@foreach ($schoolYears as $y)<option value="{{ $y }}" @selected($filters['school_year'] == $y)>{{ $y }}</option>@endforeach</select></label></div>
        <div class="flex items-end"><button type="submit" class="h-11 w-full rounded-md bg-red-700 px-4 text-sm font-semibold text-white">Filter</button></div>
    </form>
</section>

<div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 dark:bg-slate-950 text-left text-xs uppercase text-slate-500">
                <tr>
                    @foreach (['name' => 'Name', 'lrn' => 'LRN', 'sex' => 'Sex', 'birth_date' => 'Birth date', 'grade' => 'Grade', 'school_year' => 'School year', 'status' => 'Status'] as $sort => $lab)
                        <th class="px-4 py-3"><a href="{{ route('verification.index', array_merge(request()->query(), ['sort' => $sort, 'dir' => $filters['sort'] == $sort && $filters['dir'] == 'asc' ? 'desc' : 'asc'])) }}" class="underline-offset-2 hover:underline">{{ $lab }}</a></th>
                    @endforeach
                    <th class="px-4 py-3">Section</th><th class="px-4 py-3">Action</th>
                </tr>
            </thead>
            <tbody>
                @if (! empty($enrollments))
                    @foreach ($enrollments as $e)
                        <tr class="border-t border-slate-100 dark:border-slate-800">
                            <td class="px-4 py-3 font-semibold">{{ $e['name'] }}</td><td class="px-4 py-3">{{ $e['lrn'] }}</td><td class="px-4 py-3">{{ $e['sex'] }}</td><td class="px-4 py-3">{{ $e['birth_date'] }}</td><td class="px-4 py-3">{{ $e['grade_label'] }}</td><td class="px-4 py-3">{{ $e['school_year'] }}</td><td class="px-4 py-3">{{ $e['status']['label'] }}</td><td class="px-4 py-3">{{ $e['section'] }}</td>
                            <td class="px-4 py-3"><a href="{{ route('verification.edit', $e['id']) }}" class="font-medium text-red-700 dark:text-red-400">Open</a></td>
                        </tr>
                    @endforeach
                @else
                    <tr><td colspan="9" class="px-4 py-10 text-center text-slate-500">No matching enrollments.</td></tr>
                @endif
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4 flex items-center justify-between text-sm text-slate-500 dark:text-slate-400">
    <span>Page {{ $pagination['page'] }} of {{ $pagination['last_page'] }}</span>
    <div class="flex gap-2">
        @if ($pagination['page'] > 1)<a href="{{ route('verification.index', array_merge(request()->query(), ['page' => $pagination['page'] - 1])) }}" class="rounded-md border border-slate-300 dark:border-slate-600 px-3 py-2">Previous</a>@endif
        @if ($pagination['page'] < $pagination['last_page'])<a href="{{ route('verification.index', array_merge(request()->query(), ['page' => $pagination['page'] + 1])) }}" class="rounded-md border border-slate-300 dark:border-slate-600 px-3 py-2">Next</a>@endif
    </div>
</div>
@endsection
