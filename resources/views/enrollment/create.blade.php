@extends('layouts.public')

@section('title', 'Student Enrollment - GEMS-AMES')

@php
    $input = 'mt-1 block w-full rounded-md border px-3 py-2 text-sm shadow-sm focus:border-red-600 focus:outline-none focus:ring-1 focus:ring-red-600';
    $fieldClass = fn (string $name) => $input.' '.($errors->has($name) ? 'border-red-600 dark:border-red-500' : 'border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-black dark:text-slate-100');
    $label = 'block text-sm font-medium text-slate-800 dark:text-slate-200';
    $errorClass = 'mt-1 text-sm text-red-700 dark:text-red-400';
@endphp

@section('content')
<h1 class="mb-2 text-lg font-bold text-red-700 dark:text-red-400">Student Enrollment</h1>
<p class="mb-6 text-sm text-slate-900 dark:text-slate-100">Please complete the enrollment form. Fields marked with an asterisk (*) are required. Visible form errors appear under each labeled field.</p>

<form method="POST" action="{{ route('enrollment.store') }}" novalidate class="space-y-8">
    @csrf

    @if ($errors->any())
        <div role="alert" aria-live="polite" class="rounded-xl border border-red-300 dark:border-red-800 bg-red-50 dark:bg-red-950/40 p-5 text-red-900 dark:text-red-200 shadow-sm">
            <h2 class="text-base font-bold">Please fix the following before submitting:</h2>
            <ul class="mt-3 list-disc space-y-1 pl-5 text-sm">
                @foreach ($errors->all() as $message)
                    <li>{{ preg_replace('/\.\d+/', '', $message) }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- 1. Enrollment details --}}
    <section class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-900 p-6 text-slate-900 dark:text-slate-100 shadow-sm" aria-labelledby="sec-1">
        <h2 id="sec-1" class="mb-4 text-lg font-bold text-red-700 dark:text-red-400">1. Enrollment Details</h2>
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="grade_level" class="{{ $label }}">Grade Level <span class="text-red-600">*</span></label>
                <select id="grade_level" name="grade_level" required class="{{ $fieldClass('grade_level') }}" aria-invalid="{{ $errors->has('grade_level') ? 'true' : 'false' }}">
                    <option value="">Select grade level</option>
                    @foreach ($gradeLevels as $g)
                        <option value="{{ $g['value'] }}" @selected(old('grade_level') == $g['value'])>{{ $g['label'] }}</option>
                    @endforeach
                </select>
                @error('grade_level')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="lrn" class="{{ $label }}">Learner Reference Number (LRN) <span class="text-red-600">*</span></label>
                <input id="lrn" name="lrn" value="{{ old('lrn') }}" required inputmode="numeric" maxlength="12" pattern="\d{12}" autocomplete="off" class="{{ $fieldClass('lrn') }}" aria-invalid="{{ $errors->has('lrn') ? 'true' : 'false' }}">
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Enter exactly 12 digits.</p>
                @error('lrn')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="mt-5 grid gap-5 sm:grid-cols-2">
            @foreach (['last_grade_level_completed' => 'Last Grade Level Completed', 'last_school_year_completed' => 'Last School Year Completed', 'last_school_attended' => 'Last School Attended', 'last_school_id' => 'Last School ID', 'attended_early_learning_program_name' => 'Early Learning Program', 'four_ps_household_number' => '4Ps Household Number'] as $name => $lab)
                <div><label for="{{ $name }}" class="{{ $label }}">{{ $lab }}</label><input id="{{ $name }}" name="{{ $name }}" value="{{ old($name) }}" class="{{ $fieldClass($name) }}">@error($name)<p class="{{ $errorClass }}">{{ $message }}</p>@enderror</div>
            @endforeach
            <div><label for="learning_classification" class="{{ $label }}">Learning Classification</label><select id="learning_classification" name="learning_classification" class="{{ $fieldClass('learning_classification') }}"><option value="">Select</option>@foreach ($options['learning_classification'] as $o)<option value="{{ $o['value'] }}" @selected(old('learning_classification') == $o['value'])>{{ $o['label'] }}</option>@endforeach</select>@error('learning_classification')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror</div>
        </div>

        <fieldset class="mt-5">
            <legend class="mb-2 text-base font-bold">Learning Modality</legend>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($options['learning_modality'] as $o)
                    <label class="flex items-center gap-2 text-sm text-slate-900 dark:text-slate-100"><input type="checkbox" name="learning_modality[]" value="{{ $o['value'] }}" @checked(in_array($o['value'], (array) old('learning_modality', []), true)) class="h-4 w-4 accent-red-700"> {{ $o['label'] }}</label>
                @endforeach
            </div>
            @error('learning_modality')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
            @if ($errors->has('learning_modality.*'))<p class="{{ $errorClass }}">{{ $errors->first('learning_modality.*') }}</p>@endif
        </fieldset>
    </section>

    {{-- 2. Personal information --}}
    <section class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-900 p-6 text-slate-900 dark:text-slate-100 shadow-sm" aria-labelledby="sec-2">
        <h2 id="sec-2" class="mb-4 text-lg font-bold text-red-700 dark:text-red-400">2. Personal Information</h2>
        <div class="grid gap-5 sm:grid-cols-2">
            <div><label for="first_name" class="{{ $label }}">First Name <span class="text-red-600">*</span></label><input id="first_name" name="first_name" value="{{ old('first_name') }}" required maxlength="50" class="{{ $fieldClass('first_name') }}">@error('first_name')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror</div>
            <div><label for="middle_name" class="{{ $label }}">Middle Name</label><input id="middle_name" name="middle_name" value="{{ old('middle_name') }}" maxlength="50" class="{{ $fieldClass('middle_name') }}">@error('middle_name')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror</div>
            <div><label for="last_name" class="{{ $label }}">Last Name <span class="text-red-600">*</span></label><input id="last_name" name="last_name" value="{{ old('last_name') }}" required maxlength="50" class="{{ $fieldClass('last_name') }}">@error('last_name')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror</div>
            <div><label for="extension" class="{{ $label }}">Extension</label><input id="extension" name="extension" value="{{ old('extension') }}" maxlength="10" class="{{ $fieldClass('extension') }}">@error('extension')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror</div>
            <div><label for="birth_date" class="{{ $label }}">Birth Date <span class="text-red-600">*</span></label><input id="birth_date" name="birth_date" type="date" value="{{ old('birth_date') }}" required class="{{ $fieldClass('birth_date') }}">@error('birth_date')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror</div>
            <div><label for="sex" class="{{ $label }}">Sex <span class="text-red-600">*</span></label><select id="sex" name="sex" required class="{{ $fieldClass('sex') }}"><option value="">Select</option>@foreach ($sexOptions as $s)<option value="{{ $s['value'] }}" @selected(old('sex') == $s['value'])>{{ $s['label'] }}</option>@endforeach</select>@error('sex')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror</div>
            <div><label for="place_of_birth" class="{{ $label }}">Place of Birth</label><input id="place_of_birth" name="place_of_birth" value="{{ old('place_of_birth') }}" maxlength="100" class="{{ $fieldClass('place_of_birth') }}">@error('place_of_birth')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror</div>
            <div><label for="psa_bcn" class="{{ $label }}">Birth Certificate Number (PSA BCN)</label><input id="psa_bcn" name="psa_bcn" value="{{ old('psa_bcn') }}" maxlength="20" class="{{ $fieldClass('psa_bcn') }}">@error('psa_bcn')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror</div>
            <div><label for="mother_tongue_id" class="{{ $label }}">Mother Tongue</label><select id="mother_tongue_id" name="mother_tongue_id" class="{{ $fieldClass('mother_tongue_id') }}"><option value="">Select</option>@foreach ($lookups['motherTongues'] as $o)<option value="{{ $o['id'] }}" @selected(old('mother_tongue_id') == $o['id'])>{{ $o['name'] }}</option>@endforeach</select>@error('mother_tongue_id')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror</div>
            <div><label for="religion_id" class="{{ $label }}">Religion</label><select id="religion_id" name="religion_id" class="{{ $fieldClass('religion_id') }}"><option value="">Select</option>@foreach ($lookups['religions'] as $o)<option value="{{ $o['id'] }}" @selected(old('religion_id') == $o['id'])>{{ $o['name'] }}</option>@endforeach</select>@error('religion_id')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror</div>
            <div><label for="indigenous_group_id" class="{{ $label }}">Indigenous Group</label><select id="indigenous_group_id" name="indigenous_group_id" class="{{ $fieldClass('indigenous_group_id') }}"><option value="">Select</option>@foreach ($lookups['indigenousGroups'] as $o)<option value="{{ $o['id'] }}" @selected(old('indigenous_group_id') == $o['id'])>{{ $o['name'] }}</option>@endforeach</select>@error('indigenous_group_id')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror</div>
        </div>
    </section>

    {{-- 3. Address --}}
    <section class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-900 p-6 text-slate-900 dark:text-slate-100 shadow-sm" aria-labelledby="sec-3">
        <h2 id="sec-3" class="mb-4 text-lg font-bold text-red-700 dark:text-red-400">3. Address Information</h2>
        @foreach (['current' => 'Current Address', 'permanent' => 'Permanent Address'] as $prefix => $title)
            <fieldset class="mb-6">
                <div class="mb-3 flex flex-wrap items-center gap-3">
                    <legend class="text-base font-bold">{{ $title }}</legend>
                    @if ($prefix === 'permanent')
                        <button
                            type="button"
                            id="copy-current-address"
                            class="rounded-md border border-red-200 bg-white px-3 py-1.5 text-xs font-semibold text-red-700 shadow-sm transition hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700 dark:border-red-800 dark:bg-slate-950 dark:text-red-400 dark:hover:bg-slate-800"
                        >
                            Same as current address
                        </button>
                    @endif
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    @foreach (['house_number' => 'House Number', 'street_name' => 'Street Name', 'barangay' => 'Barangay', 'municipality' => 'Municipality / City', 'province' => 'Province', 'country' => 'Country', 'zip_code' => 'ZIP Code'] as $key => $lab)
                        @php $name = $prefix.'_'.$key; $required = $prefix == 'current' && in_array($key, ['municipality', 'province'], true); @endphp
                        <div>
                            <label for="{{ $name }}" class="{{ $label }}">{{ $lab }}@if ($required) <span class="text-red-600">*</span>@endif</label>
                            <input id="{{ $name }}" name="{{ $name }}" value="{{ old($name) }}" @if ($required) required @endif class="{{ $fieldClass($name) }}">
                            @error($name)<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                    <div>
                        <label for="{{ $prefix }}_address_status" class="{{ $label }}">Address Status</label>
                        <select id="{{ $prefix }}_address_status" name="{{ $prefix }}_address_status" class="{{ $fieldClass($prefix.'_address_status') }}">
                            <option value="">Select</option>
                            @foreach ($options['address_status'] as $o)<option value="{{ $o['value'] }}" @selected(old($prefix.'_address_status') == $o['value'])>{{ $o['label'] }}</option>@endforeach
                        </select>
                        @error($prefix.'_address_status')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                    </div>
                </div>
            </fieldset>
        @endforeach
    </section>

    {{-- 4. Parents and guardian --}}
    <section class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-900 p-6 text-slate-900 dark:text-slate-100 shadow-sm" aria-labelledby="sec-4">
        <h2 id="sec-4" class="mb-2 text-lg font-bold text-red-700 dark:text-red-400">4. Parents and Guardian Information</h2>
        <p class="mb-4 text-sm text-slate-600 dark:text-slate-400">Provide both first and last name of at least one parent or guardian.</p>
        @foreach (['father' => 'Father', 'mother' => 'Mother', 'guardian' => 'Guardian'] as $prefix => $title)
            <fieldset class="mb-6">
                <legend class="mb-3 text-base font-bold">{{ $title }}</legend>
                <div class="grid gap-5 sm:grid-cols-2">
                    @foreach (['first_name' => 'First Name', 'middle_name' => 'Middle Name', 'last_name' => 'Last Name', 'contact_number' => 'Contact Number', 'occupation' => 'Occupation', 'relationship_status' => 'Relationship Status', 'communication' => 'Communication'] as $key => $lab)
                        @php $name = $prefix.'_'.$key; @endphp
                        <div><label for="{{ $name }}" class="{{ $label }}">{{ $lab }}</label><input id="{{ $name }}" name="{{ $name }}" value="{{ old($name) }}" class="{{ $fieldClass($name) }}">@error($name)<p class="{{ $errorClass }}">{{ $message }}</p>@enderror</div>
                    @endforeach
                </div>
            </fieldset>
        @endforeach
        <div><label for="emergency_contact" class="{{ $label }}">Emergency Contact</label><select id="emergency_contact" name="emergency_contact" class="{{ $fieldClass('emergency_contact') }}"><option value="">Select</option>@foreach ($options['emergency_contact'] as $o)<option value="{{ $o['value'] }}" @selected(old('emergency_contact') == $o['value'])>{{ $o['label'] }}</option>@endforeach</select>@error('emergency_contact')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror</div>
    </section>

    {{-- 5. Medical --}}
    <section class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-900 p-6 text-slate-900 dark:text-slate-100 shadow-sm" aria-labelledby="sec-5">
        <h2 id="sec-5" class="mb-4 text-lg font-bold text-red-700 dark:text-red-400">5. Medical Information</h2>
        <div class="grid gap-5 sm:grid-cols-2">
            @foreach (['allergy_medicine' => 'Allergy (Medicine)', 'allergy_pollen' => 'Allergy (Pollen)', 'allergy_food' => 'Allergy (Food)', 'allergy_others' => 'Allergy (Others)', 'medical_conditions_others' => 'Other Medical Conditions', 'surgery_hospital' => 'Hospital or Medical Facility', 'surgery_body_part' => 'Body Part', 'medication_type' => 'Medication Type', 'medication_dosage_schedule' => 'Dosage Schedule', 'cancer_type' => 'Cancer Type', 'chronic_conditions_others' => 'Other Chronic Conditions', 'pertinent_information' => 'Pertinent Information'] as $name => $lab)
                <div><label for="{{ $name }}" class="{{ $label }}">{{ $lab }}</label><input id="{{ $name }}" name="{{ $name }}" value="{{ old($name) }}" class="{{ $fieldClass($name) }}">@error($name)<p class="{{ $errorClass }}">{{ $message }}</p>@enderror</div>
            @endforeach
            <div><label for="surgery_date" class="{{ $label }}">Date of Surgery</label><input id="surgery_date" name="surgery_date" type="date" value="{{ old('surgery_date') }}" class="{{ $fieldClass('surgery_date') }}">@error('surgery_date')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror</div>
            <div class="sm:col-span-2"><input type="hidden" name="exposed_to_covid" value="0"><label class="flex items-center gap-2 text-sm text-slate-900 dark:text-slate-100"><input type="checkbox" name="exposed_to_covid" value="1" @checked(old('exposed_to_covid', false)) class="h-4 w-4 accent-red-700"> Has the student been exposed to COVID-19?</label></div>
        </div>
        @foreach (['medical_conditions' => 'Existing Medical Conditions', 'chronic_conditions' => 'Chronic Conditions'] as $name => $title)
            <fieldset class="mt-6">
                <legend class="mb-2 text-base font-bold">{{ $title }}</legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($options[$name] as $o)
                        <label class="flex items-center gap-2 text-sm text-slate-900 dark:text-slate-100"><input type="checkbox" name="{{ $name }}[]" value="{{ $o['value'] }}" @checked(in_array($o['value'], (array) old($name, []), true)) class="h-4 w-4 accent-red-700"> {{ $o['label'] }}</label>
                    @endforeach
                </div>
                @error($name)<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                @if ($errors->has($name.'.*'))<p class="{{ $errorClass }}">{{ $errors->first($name.'.*') }}</p>@endif
            </fieldset>
        @endforeach
    </section>

    {{-- 6. Special needs --}}
    <section class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-900 p-6 text-slate-900 dark:text-slate-100 shadow-sm" aria-labelledby="sec-6">
        <h2 id="sec-6" class="mb-2 text-lg font-bold text-red-700 dark:text-red-400">6. Special Needs Information</h2>
        <p class="mb-4 text-sm text-slate-600 dark:text-slate-400">All fields are optional.</p>
        <div class="grid gap-5 sm:grid-cols-2">
            <div><label for="diagnosis_others" class="{{ $label }}">Other Diagnosis</label><input id="diagnosis_others" name="diagnosis_others" value="{{ old('diagnosis_others') }}" maxlength="100" class="{{ $fieldClass('diagnosis_others') }}">@error('diagnosis_others')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror</div>
            <div><label for="shpcd_subtype" class="{{ $label }}">SHPCD Subtype</label><select id="shpcd_subtype" name="shpcd_subtype" class="{{ $fieldClass('shpcd_subtype') }}"><option value="">None</option>@foreach ($options['shpcd_subtype'] as $o)<option value="{{ $o['value'] }}" @selected(old('shpcd_subtype') == $o['value'])>{{ $o['label'] }}</option>@endforeach</select>@error('shpcd_subtype')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror</div>
            <div><label for="vi_subtype" class="{{ $label }}">Visual Impairment Subtype</label><select id="vi_subtype" name="vi_subtype" class="{{ $fieldClass('vi_subtype') }}"><option value="">None</option>@foreach ($options['vi_subtype'] as $o)<option value="{{ $o['value'] }}" @selected(old('vi_subtype') == $o['value'])>{{ $o['label'] }}</option>@endforeach</select>@error('vi_subtype')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror</div>
            <div><label for="manifestations_others" class="{{ $label }}">Other Manifestations</label><input id="manifestations_others" name="manifestations_others" value="{{ old('manifestations_others') }}" maxlength="100" class="{{ $fieldClass('manifestations_others') }}">@error('manifestations_others')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror</div>
            <div><label for="pwd_id_number" class="{{ $label }}">PWD ID number</label><input id="pwd_id_number" name="pwd_id_number" value="{{ old('pwd_id_number') }}" placeholder="00-0000-000-0000000" class="{{ $fieldClass('pwd_id_number') }}"><p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Leave blank if the learner has no PWD ID.</p>@error('pwd_id_number')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror</div>
        </div>
        @foreach (['diagnosis' => 'Diagnosis', 'manifestations' => 'Manifestations'] as $name => $title)
            <fieldset class="mt-6">
                <legend class="mb-2 text-base font-bold">{{ $title }}</legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($options[$name] as $o)
                        <label class="flex items-center gap-2 text-sm text-slate-900 dark:text-slate-100"><input type="checkbox" name="{{ $name }}[]" value="{{ $o['value'] }}" @checked(in_array($o['value'], (array) old($name, []), true)) class="h-4 w-4 accent-red-700"> {{ $o['label'] }}</label>
                    @endforeach
                </div>
                @error($name)<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                @if ($errors->has($name.'.*'))<p class="{{ $errorClass }}">{{ $errors->first($name.'.*') }}</p>@endif
            </fieldset>
        @endforeach
    </section>

    {{-- honeypot --}}
    <div class="absolute left-[-9999px] h-px w-px overflow-hidden" aria-hidden="true">
        <label for="website">Website</label>
        <input id="website" type="text" name="website" tabindex="-1" autocomplete="off" value="">
    </div>

    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        <a href="/" class="inline-flex h-10 items-center justify-center rounded-md border border-slate-300 dark:border-slate-600 px-4 text-sm font-medium text-slate-900 dark:text-slate-100">Cancel</a>
        <button type="submit" class="inline-flex h-10 items-center justify-center rounded-md bg-red-700 px-4 text-sm font-semibold text-white hover:bg-red-800">Submit Enrollment</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
    // "None" is mutually exclusive with the real choices in each checkbox group.
    document.addEventListener('change', function (event) {
        const target = event.target;

        if (!(target instanceof HTMLInputElement) || target.type !== 'checkbox' || !target.checked) {
            return;
        }

        const group = document.querySelectorAll('input[name="' + target.name + '"]');
        const selectedNone = target.value === 'NONE';

        group.forEach(function (checkbox) {
            if (checkbox !== target && (selectedNone || checkbox.value === 'NONE')) {
                checkbox.checked = false;
            }
        });
    });

    // Copy current address into permanent address.
    document.getElementById('copy-current-address')?.addEventListener('click', function () {
        const fields = [
            'house_number',
            'street_name',
            'barangay',
            'municipality',
            'province',
            'country',
            'zip_code',
            'address_status',
        ];

        fields.forEach(function (field) {
            const current = document.getElementById('current_' + field);
            const permanent = document.getElementById('permanent_' + field);

            if (!current || !permanent) {
                return;
            }

            permanent.value = current.value;
            permanent.dispatchEvent(new Event('input', { bubbles: true }));
            permanent.dispatchEvent(new Event('change', { bubbles: true }));
        });
    });
</script>
@endpush
