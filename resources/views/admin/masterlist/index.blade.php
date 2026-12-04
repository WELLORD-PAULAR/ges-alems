@extends('layouts.admin')

@section('title', 'Masterlist Export - GEMS-AMES')

@php
    $allKeys = collect($columnGroups)->flatMap(fn ($g) => collect($g['columns'])->pluck('key'))->values()->all();
@endphp

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Masterlist Export</h1>
    <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">View enrollment summaries and export student records to CSV.</p>
</div>

<section class="mb-6 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm" aria-labelledby="filters">
    <h2 id="filters" class="mb-4 text-base font-bold">Masterlist Filters</h2>
    <form method="GET" action="{{ route('admin.masterlist.index') }}" class="grid gap-4 sm:grid-cols-3">
        <div>
            <label for="school_year" class="block text-sm font-medium text-slate-800 dark:text-slate-200">School Year</label>
            <select id="school_year" name="school_year" class="mt-1 h-11 w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">
                @foreach ($schoolYears as $y)
                    <option value="{{ $y }}" @selected($schoolYear == $y)>{{ $y }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="section_id" class="block text-sm font-medium text-slate-800 dark:text-slate-200">Section</label>
            <select id="section_id" name="section_id" class="mt-1 h-11 w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">
                <option value="">All sections</option>
                @foreach ($sections as $s)
                    <option value="{{ (int) $s['id'] }}" @selected($sectionId !== null && $sectionId == $s['id'])>{{ $s['grade_level'] }} — {{ $s['name'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end"><button type="submit" class="h-11 rounded-lg bg-red-700 px-5 text-sm font-semibold text-white hover:bg-red-800">Apply Filters</button></div>
    </form>
</section>

<section class="mb-6 grid gap-4 sm:grid-cols-2" aria-label="Summary">
    <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5"><p class="text-xs font-medium uppercase text-slate-500 dark:text-slate-400">Total Students</p><p class="text-3xl font-bold">{{ $summary['total'] }}</p></div>
    <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5"><p class="text-xs font-medium uppercase text-slate-500 dark:text-slate-400">4Ps Beneficiaries</p><p class="text-3xl font-bold">{{ $summary['fourPsBeneficiaries'] }}</p></div>
</section>

@foreach (['indigenousGroups' => 'Indigenous Groups', 'motherTongues' => 'Mother Tongues', 'religions' => 'Religions'] as $key => $title)
    <section class="mb-6 overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900" aria-labelledby="breakdown-{{ $key }}">
        <h2 id="breakdown-{{ $key }}" class="border-b border-slate-200 dark:border-slate-700 p-4 text-base font-bold">{{ $title }}</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-950 text-left text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Name</th><th class="px-4 py-3">Male</th><th class="px-4 py-3">Female</th><th class="px-4 py-3">Total</th></tr></thead>
                <tbody>
                    @forelse ($summary[$key] as $row)
                        <tr class="border-t border-slate-100 dark:border-slate-800"><td class="px-4 py-3">{{ $row['name'] }}</td><td class="px-4 py-3">{{ $row['male'] }}</td><td class="px-4 py-3">{{ $row['female'] }}</td><td class="px-4 py-3 font-semibold">{{ $row['total'] }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-3 text-slate-500">No data</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endforeach

<section class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm" aria-labelledby="csv">
    <h2 id="csv" class="mb-4 text-base font-bold">CSV Export</h2>
    <form method="GET" action="{{ route('admin.masterlist.download') }}">
        <input type="hidden" name="school_year" value="{{ $schoolYear }}">
        <input type="hidden" name="section_id" value="{{ $sectionId ?? '' }}">

        <div class="space-y-4">
            @foreach ($columnGroups as $group)
                <fieldset>
                    <legend class="mb-2 text-sm font-semibold">{{ $group['label'] }}</legend>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($group['columns'] as $col)
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="columns[]" value="{{ $col['key'] }}" @checked(in_array($col['key'], $defaultColumns, true)) class="h-4 w-4 accent-red-700"> {{ $col['label'] }}</label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </div>

        <p class="mt-4 text-xs text-slate-500 dark:text-slate-400">Select at least one column. Medical and special-needs columns are recorded in the audit log.</p>
        <button type="submit" class="mt-4 inline-flex h-11 items-center justify-center rounded-lg bg-red-700 px-5 text-sm font-semibold text-white hover:bg-red-800">Download CSV</button>
    </form>
</section>
@endsection
