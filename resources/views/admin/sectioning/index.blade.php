@extends('layouts.admin')

@section('title', 'Sectioning - GEMS-AMES')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight">Sectioning</h1>
    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Assign enrolled students to sections. One grade per page.</p>
</div>

@if (session('toast'))
    @php $toastType = session('toast.type', 'success'); @endphp
    <div role="status" class="mb-4 rounded-lg border px-4 py-3 text-sm font-medium {{ $toastType === 'error' ? 'border-red-300 bg-red-50 text-red-900 dark:border-red-800 dark:bg-red-950/40 dark:text-red-200' : 'border-green-300 bg-green-50 text-green-900 dark:border-green-800 dark:bg-green-950/40 dark:text-green-200' }}">
        {{ session('toast.message') }}
    </div>
@endif

@if ($errors->any())
    <div role="alert" class="mb-4 rounded-lg border border-red-300 dark:border-red-800 bg-red-50 dark:bg-red-950/40 p-4 text-sm text-red-900 dark:text-red-200"><ul class="list-disc pl-5">@foreach ($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div>
@endif

<form method="GET" action="{{ route('admin.sectioning.index') }}" class="mb-4 grid gap-3 sm:grid-cols-4">
    <div><label class="block text-xs font-medium">School year<select name="school_year" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">@foreach ($schoolYears as $y)<option value="{{ $y }}" @selected($schoolYear == $y)>{{ $y }}</option>@endforeach</select></label></div>
    <div><label class="block text-xs font-medium">Grade<select name="grade" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">@foreach ($grades as $g)<option value="{{ $g['value'] }}" @selected($grade == $g['value'])>{{ $g['label'] }} ({{ $gradeCounts[$g['value']] ?? 0 }})</option>@endforeach</select></label></div>
    <div><label class="block text-xs font-medium">Status<select name="status" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm"><option value="">All</option>@foreach ($statuses as $s)<option value="{{ $s['value'] }}" @selected($status == $s['value'])>{{ $s['label'] }}</option>@endforeach</select></label></div>
    <div class="flex items-end"><button type="submit" class="h-11 w-full rounded-md bg-red-700 px-4 text-sm font-semibold text-white">Filter</button></div>
</form>

<section class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 dark:bg-slate-950 text-left text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Student</th><th class="px-4 py-3">LRN</th><th class="px-4 py-3">Verification</th><th class="px-4 py-3">Section</th></tr></thead>
            <tbody>
                @if (! empty($students))
                    @foreach ($students as $s)
                        <tr class="border-t border-slate-100 dark:border-slate-800">
                            <td class="px-4 py-3 font-semibold">{{ $s['full_name'] }}</td>
                            <td class="px-4 py-3">{{ $s['lrn'] }}</td>
                            <td class="px-4 py-3">
                                <form method="POST" action="{{ route('admin.sectioning.review', $s['enrollment_id']) }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                    @csrf @method('PUT')
                                    <label class="sr-only" for="status-{{ $s['enrollment_id'] }}">Verification status for {{ $s['full_name'] }}</label>
                                    <select id="status-{{ $s['enrollment_id'] }}" name="status" class="h-10 w-full min-w-44 rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 shadow-sm focus:border-red-600 focus:outline-none focus:ring-1 focus:ring-red-600 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                        @foreach ($statuses as $opt)
                                            <option value="{{ $opt['value'] }}" @selected($s['verification']['value'] === $opt['value'])>{{ $opt['label'] }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="h-10 rounded-md bg-red-700 px-3 text-sm font-semibold text-white hover:bg-red-800">Save</button>
                                </form>
                            </td>
                            <td class="px-4 py-3">
                                <form method="POST" action="{{ route('admin.sectioning.assign', $s['enrollment_id']) }}" class="flex flex-col gap-2 sm:flex-row">
                                    @csrf @method('PUT')
                                    <label class="sr-only" for="section-{{ $s['enrollment_id'] }}">Section for {{ $s['full_name'] }}</label>
                                    <select id="section-{{ $s['enrollment_id'] }}" name="section_id" class="h-10 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">
                                        <option value="">Unassigned</option>
                                        @foreach ($sections as $sec)<option value="{{ (int) $sec['id'] }}" @selected($s['section_id'] == $sec['id'])>{{ $sec['name'] }}</option>@endforeach
                                    </select>
                                    <button type="submit" class="h-10 rounded-md bg-red-700 px-3 text-sm font-semibold text-white">Save</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                @else
                    <tr><td colspan="4" class="px-4 py-10 text-center text-slate-500">No students match.</td></tr>
                @endif
            </tbody>
        </table>
    </div>
</section>
@endsection
