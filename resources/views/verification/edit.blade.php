@extends('layouts.verification')

@section('title', 'Edit Verification - GEMS-AMES')

@php
    $v = $enrollment['values'];
    $old = fn (string $group, string $name, mixed $default = '') => old($group.'.'.$name, $v[$group][$name] ?? $default);
@endphp

@section('content')
<h1 class="mb-2 text-2xl font-bold tracking-tight">{{ $enrollment['student_name'] }}</h1>
<p class="mb-6 text-sm text-slate-500 dark:text-slate-400">Status: {{ $enrollment['status']['label'] }} · Section: {{ $enrollment['section'] ?? 'Unassigned' }}</p>

@if (session('toast'))<div role="status" class="mb-4 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-4 py-3 text-sm">{{ session('toast.message') }}</div>@endif

@if ($errors->any())
    <div role="alert" class="mb-4 rounded-lg border border-red-300 dark:border-red-800 bg-red-50 dark:bg-red-950/40 p-4 text-sm text-red-900 dark:text-red-200"><ul class="list-disc pl-5">@foreach ($errors->all() as $m)<li>{{ preg_replace('/\.\d+/', '', $m) }}</li>@endforeach</ul></div>
@endif

<form method="POST" action="{{ route('verification.update', $enrollment['id']) }}" class="space-y-8">
    @csrf @method('PUT')

    @if ($canChangeStatus)
        <section class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm">
            <label for="verification" class="block text-sm font-medium">Verification status</label>
            <select id="verification" name="verification" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">
                <option value="">Leave unchanged</option>
                @foreach ($statusOptions as $s)<option value="{{ $s['value'] }}" @selected(old('verification') == $s['value'])>{{ $s['label'] }}</option>@endforeach
            </select>
            @error('verification')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror
        </section>
    @endif

    <section class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm" aria-labelledby="student">
        <h2 id="student" class="mb-4 text-lg font-semibold">Personal information</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach (['last_name' => 'Last name', 'first_name' => 'First name', 'middle_name' => 'Middle name', 'extension' => 'Extension', 'place_of_birth' => 'Place of birth', 'psa_bcn' => 'PSA BCN'] as $name => $lab)
                <div><label for="student_{{ $name }}" class="block text-sm font-medium">{{ $lab }}</label><input id="student_{{ $name }}" name="student.{{ $name }}" value="{{ $old('student', $name) }}" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm" @error('student.'.$name) aria-invalid="true" @enderror>@error('student.'.$name)<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</div>
            @endforeach
            <div><label for="student_birth_date" class="block text-sm font-medium">Birth date</label><input id="student_birth_date" type="date" name="student.birth_date" value="{{ $old('student', 'birth_date') }}" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">@error('student.birth_date')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</div>
            <div><label for="student_sex" class="block text-sm font-medium">Sex</label><select id="student_sex" name="student.sex" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm"><option value="">Select</option>@foreach ($sexes as $s)<option value="{{ $s['value'] }}" @selected($old('student','sex') == $s['value'])>{{ $s['label'] }}</option>@endforeach</select>@error('student.sex')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</div>
            @foreach (['mother_tongue_id' => ['mother_tongue', 'Mother tongue'], 'religion_id' => ['religion', 'Religion'], 'indigenous_group_id' => ['indigenous_group', 'Indigenous group']] as $name => $info)
                <div><label for="student_{{ $name }}" class="block text-sm font-medium">{{ $info[1] }}</label><select id="student_{{ $name }}" name="student.{{ $name }}" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm"><option value="">Select</option>@foreach ($lookups[$info[0] == 'mother_tongue' ? 'mother_tongues' : ($info[0] == 'religion' ? 'religions' : 'indigenous_groups')] as $o)<option value="{{ (int) $o['id'] }}" @selected($old('student', $name) == $o['id'])>{{ $o['name'] }}</option>@endforeach</select>@error('student.'.$name)<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</div>
            @endforeach
        </div>
    </section>

    <section class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm" aria-labelledby="enrollment">
        <h2 id="enrollment" class="mb-4 text-lg font-semibold">Enrollment details</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label for="enrollment_grade_level" class="block text-sm font-medium">Grade level</label><select id="enrollment_grade_level" name="enrollment.grade_level" required class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">@foreach ($grades as $g)<option value="{{ $g['value'] }}" @selected($old('enrollment','grade_level') == $g['value'])>{{ $g['label'] }}</option>@endforeach</select>@error('enrollment.grade_level')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</div>
            @foreach (['school_year' => 'School year', 'lrn' => 'LRN', 'last_grade_level_completed' => 'Last grade completed', 'last_school_year_completed' => 'Last school year', 'last_school_attended' => 'Last school attended', 'last_school_id' => 'Last school ID', 'attended_early_learning_program_name' => 'Early learning program', 'four_ps_household_number' => '4Ps household number'] as $name => $lab)
                <div><label for="enrollment_{{ $name }}" class="block text-sm font-medium">{{ $lab }}</label><input id="enrollment_{{ $name }}" name="enrollment.{{ $name }}" value="{{ $old('enrollment', $name) }}" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">@error('enrollment.'.$name)<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</div>
            @endforeach
            <div><label for="enrollment_learning_classification" class="block text-sm font-medium">Learning classification</label><select id="enrollment_learning_classification" name="enrollment.learning_classification" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm"><option value="">Select</option>@foreach ($choices['learning_classification'] ?? [] as $o)<option value="{{ $o['value'] }}" @selected($old('enrollment','learning_classification') == $o['value'])>{{ $o['label'] }}</option>@endforeach</select>@error('enrollment.learning_classification')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</div>
        </div>
        <fieldset class="mt-4"><legend class="mb-2 text-sm font-medium">Learning modality</legend><div class="grid gap-2 sm:grid-cols-2"><input type="hidden" name="enrollment.learning_modality" value="">@foreach ($choices['learning_modality'] ?? [] as $o)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="enrollment.learning_modality[]" value="{{ $o['value'] }}" @checked(in_array($o['value'], (array) $old('enrollment','learning_modality', []), true)) class="h-4 w-4 accent-red-700"> {{ $o['label'] }}</label>@endforeach</div>@error('enrollment.learning_modality')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</fieldset>
    </section>

    @foreach (['current' => 'Current address', 'permanent' => 'Permanent address'] as $prefix => $title)
        <section class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm">
            <h2 class="mb-4 text-lg font-semibold">{{ $title }}</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ([$prefix.'_house_number' => 'House number', $prefix.'_street_name' => 'Street', $prefix.'_barangay' => 'Barangay', $prefix.'_municipality' => 'Municipality', $prefix.'_province' => 'Province', $prefix.'_country' => 'Country', $prefix.'_zip_code' => 'ZIP'] as $name => $lab)
                    <div><label for="address_{{ $name }}" class="block text-sm font-medium">{{ $lab }}</label><input id="address_{{ $name }}" name="address.{{ $name }}" value="{{ old('address.'.$name, $v['address'][$name] ?? '') }}" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">@error('address.'.$name)<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</div>
                @endforeach
                <div><label for="address_{{ $prefix }}_address_status" class="block text-sm font-medium">Address status</label><select id="address_{{ $prefix }}_address_status" name="address.{{ $prefix }}_address_status" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm"><option value="">Select</option>@foreach ($choices['address_status'] ?? [] as $o)<option value="{{ $o['value'] }}" @selected(old('address.'.$prefix.'_address_status', $v['address'][$prefix.'_address_status'] ?? '') == $o['value'])>{{ $o['label'] }}</option>@endforeach</select>@error('address.'.$prefix.'_address_status')<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</div>
            </div>
        </section>
    @endforeach

    @foreach (['father' => 'Father', 'mother' => 'Mother', 'guardian' => 'Guardian'] as $prefix => $title)
        <section class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm">
            <h2 class="mb-4 text-lg font-semibold">{{ $title }}</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ([$prefix.'_last_name' => 'Last name', $prefix.'_first_name' => 'First name', $prefix.'_middle_name' => 'Middle name', $prefix.'_contact_number' => 'Contact', $prefix.'_occupation' => 'Occupation', $prefix.'_relationship_status' => 'Relationship', $prefix.'_communication' => 'Communication'] as $name => $lab)
                    <div><label for="parents_{{ $name }}" class="block text-sm font-medium">{{ $lab }}</label><input id="parents_{{ $name }}" name="parents.{{ $name }}" value="{{ old('parents.'.$name, $v['parents'][$name] ?? '') }}" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">@error('parents.'.$name)<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</div>
                @endforeach
            </div>
        </section>
    @endforeach

    <section class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm" aria-labelledby="medical">
        <h2 id="medical" class="mb-4 text-lg font-semibold">Medical</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach (['allergy_medicine' => 'Medicine allergy', 'allergy_pollen' => 'Pollen allergy', 'allergy_food' => 'Food allergy', 'allergy_others' => 'Other allergy', 'medical_conditions_others' => 'Other conditions', 'surgery_date' => 'Surgery date', 'surgery_hospital' => 'Hospital', 'surgery_body_part' => 'Body part', 'medication_type' => 'Medication type', 'medication_dosage_schedule' => 'Dosage schedule', 'cancer_type' => 'Cancer type', 'chronic_conditions_others' => 'Other chronic', 'pertinent_information' => 'Pertinent info'] as $name => $lab)
                <div><label for="medical_{{ $name }}" class="block text-sm font-medium">{{ $lab }}</label><input id="medical_{{ $name }}" name="medical.{{ $name }}" value="{{ old('medical.'.$name, $v['medical'][$name] ?? '') }}" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">@error('medical.'.$name)<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</div>
            @endforeach
        </div>
        <div class="mt-4"><input type="hidden" name="medical.exposed_to_covid" value="0"><label class="flex items-center gap-2 text-sm"><input type="checkbox" name="medical.exposed_to_covid" value="1" @checked(old('medical.exposed_to_covid', $v['medical']['exposed_to_covid'] ?? false)) class="h-4 w-4 accent-red-700"> Exposed to COVID-19</label></div>
        @foreach (['medical_conditions' => 'Medical conditions', 'chronic_conditions' => 'Chronic conditions'] as $name => $title)
            <fieldset class="mt-4"><legend class="mb-2 text-sm font-medium">{{ $title }}</legend><div class="grid gap-2 sm:grid-cols-2"><input type="hidden" name="medical.{{ $name }}" value="">@foreach ($choices[$name] ?? [] as $o)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="medical.{{ $name }}[]" value="{{ $o['value'] }}" @checked(in_array($o['value'], (array) old('medical.'.$name, $v['medical'][$name] ?? []), true)) class="h-4 w-4 accent-red-700"> {{ $o['label'] }}</label>@endforeach</div>@error('medical.'.$name)<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</fieldset>
        @endforeach
    </section>

    <section class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm" aria-labelledby="special">
        <h2 id="special" class="mb-4 text-lg font-semibold">Special needs</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach (['diagnosis_others' => 'Other diagnosis', 'manifestations_others' => 'Other manifestations', 'pwd_id_number' => 'PWD ID number'] as $name => $lab)
                <div><label for="special_{{ $name }}" class="block text-sm font-medium">{{ $lab }}</label><input id="special_{{ $name }}" name="special_needs.{{ $name }}" value="{{ old('special_needs.'.$name, $v['special_needs'][$name] ?? '') }}" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm">@error('special_needs.'.$name)<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</div>
            @endforeach
            @foreach (['shpcd_subtype' => ['SHPCD subtype', 'shpcd_subtype'], 'vi_subtype' => ['VI subtype', 'vi_subtype']] as $name => $info)
                <div><label for="special_{{ $name }}" class="block text-sm font-medium">{{ $info[0] }}</label><select id="special_{{ $name }}" name="special_needs.{{ $name }}" class="mt-1 h-11 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm"><option value="">None</option>@foreach ($choices[$info[1]] ?? [] as $o)<option value="{{ $o['value'] }}" @selected(old('special_needs.'.$name, $v['special_needs'][$name] ?? '') == $o['value'])>{{ $o['label'] }}</option>@endforeach</select>@error('special_needs.'.$name)<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</div>
            @endforeach
        </div>
        @foreach (['diagnosis' => 'Diagnosis', 'manifestations' => 'Manifestations'] as $name => $title)
            <fieldset class="mt-4"><legend class="mb-2 text-sm font-medium">{{ $title }}</legend><div class="grid gap-2 sm:grid-cols-2"><input type="hidden" name="special_needs.{{ $name }}" value="">@foreach ($choices[$name] ?? [] as $o)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="special_needs.{{ $name }}[]" value="{{ $o['value'] }}" @checked(in_array($o['value'], (array) old('special_needs.'.$name, $v['special_needs'][$name] ?? []), true)) class="h-4 w-4 accent-red-700"> {{ $o['label'] }}</label>@endforeach</div>@error('special_needs.'.$name)<p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p>@enderror</fieldset>
        @endforeach
    </section>

    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-md bg-red-700 px-6 text-sm font-semibold text-white hover:bg-red-800">Save changes</button>
</form>

<section class="mt-8 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm" aria-labelledby="history">
    <h2 id="history" class="mb-4 text-lg font-semibold">History</h2>
    @if (! empty($history))
        <ul class="space-y-2 text-sm">@foreach ($history as $h)<li class="border-t border-slate-100 dark:border-slate-800 pt-2"><p>{{ $h['summary'] }}</p><p class="text-xs text-slate-500">{{ $h['who'] }} · {{ $h['when'] }}</p></li>@endforeach</ul>
    @else
        <p class="text-sm text-slate-500">No history.</p>
    @endif
</section>
@endsection
