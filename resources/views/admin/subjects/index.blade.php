@extends('layouts.admin')

@section('title', 'Subjects - GEMS-AMES')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Subject Management</h1>
    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Manage academic subjects and the terms in which they are offered.</p>
</div>

@if (session('toast'))
    @php $toastType = session('toast.type', 'success'); @endphp
    <div role="status" class="mb-4 rounded-lg border px-4 py-3 text-sm font-medium {{ $toastType === 'error' ? 'border-red-300 bg-red-50 text-red-900 dark:border-red-800 dark:bg-red-950/40 dark:text-red-200' : 'border-green-300 bg-green-50 text-green-900 dark:border-green-800 dark:bg-green-950/40 dark:text-green-200' }}">
        {{ session('toast.message') }}
    </div>
@endif

@if ($errors->any())
    <div role="alert" class="mb-4 rounded-lg border border-red-300 dark:border-red-800 bg-red-50 dark:bg-red-950/40 p-4 text-sm text-red-900 dark:text-red-200">
        <ul class="list-disc pl-5">@foreach ($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul>
    </div>
@endif

<div class="grid items-start gap-6 lg:grid-cols-[22rem_1fr]">
    <section class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm">
        <h2 class="mb-2 text-lg font-semibold">Add subject</h2>
        <p class="mb-4 text-sm text-slate-500 dark:text-slate-400">Codes must be unique. Leave the term blank to offer the subject every term.</p>
        <form method="POST" action="{{ route('admin.subjects.store') }}" class="space-y-4">
            @csrf
            <div>
                <label for="code" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Subject code</label>
                <input id="code" name="code" value="{{ old('code') }}" required maxlength="30" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">
                @error('code')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="name" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Subject name</label>
                <input id="name" name="name" value="{{ old('name') }}" required maxlength="100" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">
                @error('name')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="offered_term" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Offered term</label>
                <select id="offered_term" name="offered_term" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">
                    <option value="">All terms</option>
                    @foreach ($terms as $t)<option value="{{ (int) $t['value'] }}" @selected(old('offered_term') == $t['value'])>{{ $t['label'] }}</option>@endforeach
                </select>
                @error('offered_term')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="h-11 w-full rounded-md bg-red-700 px-4 text-sm font-semibold text-white hover:bg-red-800">Add subject</button>
        </form>
    </section>

    <section class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-sm">
        <h2 class="border-b border-slate-100 dark:border-slate-800 p-4 text-lg font-semibold">Subjects</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-950 text-left text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Code</th><th class="px-4 py-3">Name</th><th class="px-4 py-3">Term</th><th class="px-4 py-3">Assignments</th><th class="px-4 py-3">Actions</th></tr></thead>
                <tbody>
                    @forelse ($subjects as $s)
                        <tr class="border-t border-slate-100 dark:border-slate-800">
                            <td class="px-4 py-3 font-semibold">{{ $s['code'] }}</td>
                            <td class="px-4 py-3">{{ $s['name'] }}</td>
                            <td class="px-4 py-3">{{ $s['term_label'] }}</td>
                            <td class="px-4 py-3">{{ $s['assignments_count'] }}</td>
                            <td class="px-4 py-3 align-top">
                                <details class="group relative">
                                    <summary class="inline-flex cursor-pointer list-none items-center gap-1.5 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 [&::-webkit-details-marker]:hidden">
                                        <span>Edit</span>
                                        <svg class="h-4 w-4 text-slate-500 transition group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.51a.75.75 0 0 1-1.08 0l-4.25-4.51a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                                        </svg>
                                    </summary>

                                    <div class="mt-2 w-72 rounded-xl border border-slate-200 bg-white p-4 shadow-lg dark:border-slate-700 dark:bg-slate-900">
                                        <p class="mb-3 text-sm font-semibold text-slate-900 dark:text-slate-100">Edit subject</p>

                                        <form method="POST" action="{{ route('admin.subjects.update', $s['id']) }}" class="space-y-3">
                                            @csrf @method('PUT')
                                            <div>
                                                <label for="code-{{ $s['id'] }}" class="block text-xs font-medium text-slate-700 dark:text-slate-300">Code</label>
                                                <input id="code-{{ $s['id'] }}" name="code" value="{{ $s['code'] }}" required maxlength="30" class="mt-1 h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 shadow-sm focus:border-red-600 focus:outline-none focus:ring-1 focus:ring-red-600 dark:border-slate-600 dark:bg-slate-950 dark:text-slate-100">
                                            </div>
                                            <div>
                                                <label for="name-{{ $s['id'] }}" class="block text-xs font-medium text-slate-700 dark:text-slate-300">Name</label>
                                                <input id="name-{{ $s['id'] }}" name="name" value="{{ $s['name'] }}" required maxlength="100" class="mt-1 h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 shadow-sm focus:border-red-600 focus:outline-none focus:ring-1 focus:ring-red-600 dark:border-slate-600 dark:bg-slate-950 dark:text-slate-100">
                                            </div>
                                            <div>
                                                <label for="term-{{ $s['id'] }}" class="block text-xs font-medium text-slate-700 dark:text-slate-300">Offered term</label>
                                                <select id="term-{{ $s['id'] }}" name="offered_term" class="mt-1 h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 shadow-sm focus:border-red-600 focus:outline-none focus:ring-1 focus:ring-red-600 dark:border-slate-600 dark:bg-slate-950 dark:text-slate-100">
                                                    <option value="">All terms</option>
                                                    @foreach ($terms as $t)
                                                        <option value="{{ (int) $t['value'] }}" @selected($s['offered_term'] == $t['value'])>{{ $t['label'] }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <button type="submit" class="h-10 w-full rounded-md bg-red-700 px-3 text-sm font-semibold text-white hover:bg-red-800">Save changes</button>
                                        </form>

                                        <div class="mt-3 border-t border-slate-200 pt-3 dark:border-slate-700">
                                            <form method="POST" action="{{ route('admin.subjects.destroy', $s['id']) }}" onsubmit="return confirm('Delete {{ $s['name'] }} ({{ $s['code'] }})?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="inline-flex w-full items-center justify-center rounded-md border border-red-200 px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50 dark:border-red-800 dark:text-red-400 dark:hover:bg-red-950/30">Delete subject</button>
                                            </form>
                                        </div>
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">No subjects yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
