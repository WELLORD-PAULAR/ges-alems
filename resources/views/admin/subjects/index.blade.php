@extends('layouts.admin')

@section('title', 'Subjects - GEMS-AMES')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Subject Management</h1>
    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Manage academic subjects and the terms in which they are offered.</p>
</div>

@if (session('toast'))
    <div role="status" class="mb-4 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-4 py-3 text-sm">{{ session('toast.message') }}</div>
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
                            <td class="px-4 py-3">
                                <div class="flex flex-col gap-2 sm:flex-row">
                                    <details class="text-sm"><summary class="cursor-pointer rounded-md border border-slate-300 dark:border-slate-600 px-3 py-2 font-medium">Edit</summary>
                                        <form method="POST" action="{{ route('admin.subjects.update', $s['id']) }}" class="mt-2 space-y-2">
                                            @csrf @method('PUT')
                                            <label class="block text-xs font-medium">Code<input name="code" value="{{ $s['code'] }}" required maxlength="30" class="mt-1 h-10 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3"></label>
                                            <label class="block text-xs font-medium">Name<input name="name" value="{{ $s['name'] }}" required maxlength="100" class="mt-1 h-10 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3"></label>
                                            <label class="block text-xs font-medium">Term<select name="offered_term" class="mt-1 h-10 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3"><option value="">All terms</option>@foreach ($terms as $t)<option value="{{ (int) $t['value'] }}" @selected($s['offered_term'] == $t['value'])>{{ $t['label'] }}</option>@endforeach</select></label>
                                            <button type="submit" class="h-10 w-full rounded-md bg-red-700 px-3 text-sm font-semibold text-white">Save</button>
                                        </form>
                                    </details>
                                    <form method="POST" action="{{ route('admin.subjects.destroy', $s['id']) }}" onsubmit="return confirm('Delete {{ $s['name'] }} ({{ $s['code'] }})?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="rounded-md border border-red-300 dark:border-red-800 px-3 py-2 text-sm font-medium text-red-700 dark:text-red-400">Delete</button>
                                    </form>
                                </div>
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
