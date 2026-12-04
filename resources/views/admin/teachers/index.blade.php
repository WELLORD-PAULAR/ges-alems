@extends('layouts.admin')

@section('title', 'Teachers - GEMS-AMES')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight">Teacher Management</h1>
    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Manage teacher records and linked teacher accounts.</p>
</div>

@if (session('toast'))<div role="status" class="mb-4 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-4 py-3 text-sm">{{ session('toast.message') }}</div>@endif

@if ($errors->any())
    <div role="alert" class="mb-4 rounded-lg border border-red-300 dark:border-red-800 bg-red-50 dark:bg-red-950/40 p-4 text-sm text-red-900 dark:text-red-200"><ul class="list-disc pl-5">@foreach ($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div>
@endif

<div class="grid items-start gap-6 lg:grid-cols-[22rem_1fr]">
    <section class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm">
        <h2 class="mb-2 text-lg font-semibold">Add teacher</h2>
        <form method="POST" action="{{ route('admin.teachers.store') }}" class="space-y-4">
            @csrf
            <div><label for="first_name" class="block text-sm font-medium">First name</label><input id="first_name" name="first_name" value="{{ old('first_name') }}" required maxlength="50" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">@error('first_name')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</div>
            <div><label for="middle_name" class="block text-sm font-medium">Middle name</label><input id="middle_name" name="middle_name" value="{{ old('middle_name') }}" maxlength="50" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">@error('middle_name')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</div>
            <div><label for="last_name" class="block text-sm font-medium">Last name</label><input id="last_name" name="last_name" value="{{ old('last_name') }}" required maxlength="50" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">@error('last_name')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</div>
            <div><label for="employee_no" class="block text-sm font-medium">Employee number</label><input id="employee_no" name="employee_no" value="{{ old('employee_no') }}" maxlength="30" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">@error('employee_no')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</div>

            <fieldset class="space-y-2">
                <legend class="text-sm font-medium">Login account</legend>
                <label class="flex items-center gap-2 text-sm"><input type="radio" name="account_mode" value="existing" @checked(old('account_mode', 'existing') == 'existing')> Link existing Teacher account</label>
                <label class="flex items-center gap-2 text-sm"><input type="radio" name="account_mode" value="new" @checked(old('account_mode') == 'new')> Create a login</label>
                @error('account_mode')<p class="text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror
            </fieldset>

            <div><label for="user_id" class="block text-sm font-medium">Existing account</label><select id="user_id" name="user_id" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm"><option value="">Select</option>@foreach ($accounts as $a)<option value="{{ (int) $a['id'] }}" @selected(old('user_id') == $a['id'])>{{ $a['name'] }} — {{ $a['email'] }}</option>@endforeach</select>@error('user_id')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</div>

            <div><label for="email" class="block text-sm font-medium">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">@error('email')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</div>
            <div><label for="password" class="block text-sm font-medium">Password</label><input id="password" name="password" type="password" autocomplete="new-password" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">@error('password')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</div>

            <button type="submit" class="h-11 w-full rounded-md bg-red-700 px-4 text-sm font-semibold text-white hover:bg-red-800">Add teacher</button>
        </form>
    </section>

    <section class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-sm">
        <h2 class="border-b border-slate-100 dark:border-slate-800 p-4 text-lg font-semibold">Teachers</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-950 text-left text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Name</th><th class="px-4 py-3">Employee no.</th><th class="px-4 py-3">Email</th><th class="px-4 py-3">Assignments</th><th class="px-4 py-3">Actions</th></tr></thead>
                <tbody>
                    @forelse ($teachers as $t)
                        <tr class="border-t border-slate-100 dark:border-slate-800">
                            <td class="px-4 py-3 font-semibold">{{ $t['full_name'] }}</td><td class="px-4 py-3">{{ $t['employee_no'] }}</td><td class="px-4 py-3 break-all">{{ $t['email'] }}</td><td class="px-4 py-3">{{ $t['assignments_count'] }}</td>
                            <td class="px-4 py-3">
                                <details class="text-sm"><summary class="cursor-pointer">Edit</summary>
                                    <form method="POST" action="{{ route('admin.teachers.update', $t['id']) }}" class="mt-2 space-y-2">
                                        @csrf @method('PUT')
                                        <label class="block text-xs font-medium">First<input name="first_name" value="{{ $t['first_name'] }}" required maxlength="50" class="mt-1 h-10 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3"></label>
                                        <label class="block text-xs font-medium">Middle<input name="middle_name" value="{{ $t['middle_name'] }}" maxlength="50" class="mt-1 h-10 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3"></label>
                                        <label class="block text-xs font-medium">Last<input name="last_name" value="{{ $t['last_name'] }}" required maxlength="50" class="mt-1 h-10 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3"></label>
                                        <label class="block text-xs font-medium">Employee no.<input name="employee_no" value="{{ $t['employee_no'] }}" maxlength="30" class="mt-1 h-10 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3"></label>
                                        <button type="submit" class="h-10 w-full rounded-md bg-red-700 px-3 text-sm font-semibold text-white">Save</button>
                                    </form>
                                </details>
                                <form method="POST" action="{{ route('admin.teachers.destroy', $t['id']) }}" class="mt-2" onsubmit="return confirm('Delete {{ $t['full_name'] }}?')">@csrf @method('DELETE')<button type="submit" class="rounded-md border border-red-300 dark:border-red-800 px-3 py-2 text-sm font-medium text-red-700 dark:text-red-400">Delete</button></form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">No teachers yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
