<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import PublicLayout from '@/layouts/PublicLayout.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    fieldError,
    firstErrorStep,
    humanizeError,
    stepForField,
    totalSteps,
} from '@/lib/enrollmentErrors';
import { ref } from 'vue';

const currentStep = ref(1);

function hasErrors(errors: Record<string, string>): boolean {
    return Object.keys(errors).length > 0;
}

/**
 * "None" is mutually exclusive with the real choices in the checkbox groups.
 * Selecting None clears the rest; selecting a real choice clears None.
 */
function enforceNoneExclusive(event: Event): void {
    const target = event.target as HTMLInputElement;

    if (!target.checked) {
        return;
    }

    const group = document.querySelectorAll<HTMLInputElement>(
        `input[name="${target.name}"]`,
    );
    const selectedNone = target.value === 'NONE';

    group.forEach((checkbox) => {
        if (
            checkbox !== target &&
            (selectedNone || checkbox.value === 'NONE')
        ) {
            checkbox.checked = false;
        }
    });
}

function goToStep(step: number): void {
    currentStep.value = Math.min(Math.max(step, 1), totalSteps);
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

/**
 * After a failed submit, open the earliest step that has an error so the
 * message is never hidden on another step of the wizard.
 */
function jumpToFirstError(errors: Record<string, string>): void {
    const step = firstErrorStep(errors);

    if (step !== null) {
        goToStep(step);
    }
}

function goNext(): void {
    if (currentStep.value < totalSteps) {
        currentStep.value++;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
}

function goPrevious(): void {
    if (currentStep.value > 1) {
        currentStep.value--;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
}

defineOptions({
    layout: PublicLayout,
});

interface Option {
    label: string;
    value: string;
}

interface LookupOption {
    id: number;
    name: string;
}

const props = defineProps<{
    gradeLevels: Option[];
    sexOptions: Option[];
    /** The same choices the verification edit form offers. */
    options: {
        address_status: Option[];
        emergency_contact: Option[];
        medical_conditions: Option[];
        chronic_conditions: Option[];
        diagnosis: Option[];
        shpcd_subtype: Option[];
        vi_subtype: Option[];
        manifestations: Option[];
    };
    lookups: {
        motherTongues: LookupOption[];
        religions: LookupOption[];
        indigenousGroups: LookupOption[];
    };
}>();

// Searchable lookup options
const motherTongueOptions = ref<LookupOption[]>([
    ...props.lookups.motherTongues,
]);

const religionOptions = ref<LookupOption[]>([...props.lookups.religions]);

const indigenousGroupOptions = ref<LookupOption[]>([
    ...props.lookups.indigenousGroups,
]);

const motherTongueSearch = ref('');
const religionSearch = ref('');
const indigenousGroupSearch = ref('');

// Fetch lookup options from Laravel
async function fetchLookup(
    type: 'mother-tongues' | 'religions' | 'indigenous-groups',
    search: string,
): Promise<LookupOption[]> {
    const response = await fetch(
        `/lookups/${type}?search=${encodeURIComponent(search)}`,
        {
            headers: {
                Accept: 'application/json',
            },
        },
    );

    if (!response.ok) {
        throw new Error(`Unable to load ${type}.`);
    }

    return (await response.json()) as LookupOption[];
}

// Preserve the currently selected option when search results change
async function updateLookupOptions(
    type: 'mother-tongues' | 'religions' | 'indigenous-groups',
    search: string,
    selectName: string,
    currentOptions: LookupOption[],
): Promise<LookupOption[]> {
    const results = await fetchLookup(type, search);

    const select = document.querySelector<HTMLSelectElement>(
        `select[name="${selectName}"]`,
    );

    const selectedId = select?.value;

    if (
        selectedId &&
        !results.some((option) => String(option.id) === selectedId)
    ) {
        const selectedOption = currentOptions.find(
            (option) => String(option.id) === selectedId,
        );

        if (selectedOption) {
            results.unshift(selectedOption);
        }
    }

    return results;
}

async function searchMotherTongues(): Promise<void> {
    try {
        motherTongueOptions.value = await updateLookupOptions(
            'mother-tongues',
            motherTongueSearch.value,
            'mother_tongue_id',
            motherTongueOptions.value,
        );
    } catch (error) {
        console.error(error);
    }
}

async function searchReligions(): Promise<void> {
    try {
        religionOptions.value = await updateLookupOptions(
            'religions',
            religionSearch.value,
            'religion_id',
            religionOptions.value,
        );
    } catch (error) {
        console.error(error);
    }
}

async function searchIndigenousGroups(): Promise<void> {
    try {
        indigenousGroupOptions.value = await updateLookupOptions(
            'indigenous-groups',
            indigenousGroupSearch.value,
            'indigenous_group_id',
            indigenousGroupOptions.value,
        );
    } catch (error) {
        console.error(error);
    }
}

// Automatically convert ordinary text fields to uppercase
function uppercaseTextFields(event: Event): void {
    const target = event.target;

    if (
        !(target instanceof HTMLInputElement) &&
        !(target instanceof HTMLTextAreaElement)
    ) {
        return;
    }

    if (
        target instanceof HTMLInputElement &&
        (target.name === 'lrn' ||
            target.name === 'website' ||
            target.type !== 'text')
    ) {
        return;
    }

    const start = target.selectionStart;
    const end = target.selectionEnd;

    target.value = target.value.toLocaleUpperCase();

    if (start !== null && end !== null) {
        target.setSelectionRange(start, end);
    }
}

const fieldClass =
    'mt-1 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 py-2 text-sm text-black shadow-sm placeholder:text-slate-400 focus-visible:ring-red-600';

const selectClass =
    'mt-1 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 py-2 text-sm text-black shadow-sm focus:border-red-600 focus:outline-none focus:ring-1 focus:ring-red-600';

// Restrict LRN to 12 numeric characters
function sanitizeLrn(event: Event): void {
    const input = event.target as HTMLInputElement;
    input.value = input.value.replace(/\D/g, '').slice(0, 12);
}

// Format a PWD ID number as the user types: digits only, hyphens added for
// them, at most 16 digits (00-0000-000-0000000). The server re-checks it.
function formatPwdId(event: Event): void {
    const input = event.target as HTMLInputElement;
    const digits = input.value.replace(/\D/g, '').slice(0, 16);
    const groups = [
        digits.slice(0, 2),
        digits.slice(2, 6),
        digits.slice(6, 9),
        digits.slice(9, 16),
    ];

    input.value = groups.filter((group) => group !== '').join('-');
}

// Copy current address into permanent address
function copyCurrentAddress(event: Event): void {
    const button = event.currentTarget as HTMLButtonElement;
    const form = button.closest('form');

    if (!form) {
        return;
    }

    const addressFields = [
        'house_number',
        'street_name',
        'barangay',
        'municipality',
        'province',
        'country',
        'zip_code',
        'address_status',
    ];

    addressFields.forEach((field) => {
        const current = form.querySelector<
            HTMLInputElement | HTMLSelectElement
        >(`[name="current_${field}"]`);

        const permanent = form.querySelector<
            HTMLInputElement | HTMLSelectElement
        >(`[name="permanent_${field}"]`);

        if (current && permanent) {
            permanent.value = current.value;

            permanent.dispatchEvent(new Event('input', { bubbles: true }));

            permanent.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });
}
</script>

<template>
    <div>
        <Head title="Student Enrollment" />

        <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
            <!-- Page Header -->
            <div class="mb-8">
                <h1 class="text-lg font-bold text-red-700 dark:text-red-400">
                    Student Enrollment
                </h1>

                <p class="mt-1 text-sm text-slate-900 dark:text-slate-100">
                    Please complete the enrollment form. Fields marked with an
                    asterisk (*) are required.
                </p>
            </div>

            <!-- Enrollment Progress -->
            <div class="mb-10">
                <p
                    class="text-sm leading-none font-semibold text-slate-900 dark:text-slate-100"
                >
                    Step {{ currentStep }} of {{ totalSteps }}
                </p>

                <div
                    class="mt-1 grid grid-cols-6 gap-1"
                    role="progressbar"
                    :aria-valuemin="1"
                    :aria-valuemax="totalSteps"
                    :aria-valuenow="currentStep"
                    :aria-valuetext="`Step ${currentStep} of ${totalSteps}`"
                    aria-label="Enrollment progress"
                >
                    <div
                        v-for="step in totalSteps"
                        :key="step"
                        class="h-2 rounded-full transition-colors duration-300"
                        :class="
                            step <= currentStep
                                ? 'bg-red-700'
                                : 'bg-slate-300 dark:bg-slate-700'
                        "
                    ></div>
                </div>
            </div>

            <Form
                action="/enroll"
                method="post"
                :options="{ preserveScroll: true }"
                class="space-y-8"
                v-slot="{ errors, processing }"
                @input="uppercaseTextFields"
                @error="jumpToFirstError"
            >
                <!-- Error summary: every error, even on a step the user cannot see -->
                <div
                    v-if="hasErrors(errors)"
                    role="alert"
                    aria-live="polite"
                    class="rounded-xl border border-red-300 bg-red-50 p-5 text-red-900 shadow-sm dark:border-red-800 dark:bg-red-950/40 dark:text-red-200"
                >
                    <h2 class="text-base font-bold">
                        Please fix the following before submitting:
                    </h2>

                    <ul class="mt-3 list-disc space-y-2 pl-5 text-sm">
                        <li v-for="(message, field) in errors" :key="field">
                            <button
                                type="button"
                                class="font-semibold underline underline-offset-2 hover:text-red-700 dark:hover:text-red-300"
                                :aria-label="`Go to step ${stepForField(String(field))}`"
                                @click="goToStep(stepForField(String(field)))"
                            >
                                Step {{ stepForField(String(field)) }}
                            </button>
                            &mdash; {{ humanizeError(message) }}
                        </li>
                    </ul>
                </div>

                <!-- 1. Enrollment Details -->
                <section
                    v-show="currentStep === 1"
                    class="rounded-xl border border-slate-200 bg-slate-100 p-6 text-slate-900 shadow-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                >
                    <div class="mb-6">
                        <h2
                            class="text-lg font-bold text-red-700 dark:text-red-400"
                        >
                            1. Enrollment Details
                        </h2>

                        <p
                            class="mt-1 text-sm text-slate-900 dark:text-slate-100"
                        >
                            Provide the student's enrollment information.
                        </p>
                    </div>

                    <div class="grid gap-5 md:grid-cols-2">
                        <div>
                            <Label for="grade_level">
                                Grade Level <span class="text-red-600">*</span>
                            </Label>

                            <select
                                id="grade_level"
                                name="grade_level"
                                required
                                :class="selectClass"
                            >
                                <option value="" disabled selected>
                                    Select grade level
                                </option>

                                <option
                                    v-for="grade in gradeLevels"
                                    :key="grade.value"
                                    :value="grade.value"
                                >
                                    {{ grade.label }}
                                </option>
                            </select>

                            <InputError :message="errors.grade_level" />
                        </div>

                        <div>
                            <Label for="lrn">
                                Learner Reference Number (LRN)
                                <span class="text-red-600">*</span>
                            </Label>

                            <Input
                                id="lrn"
                                name="lrn"
                                type="text"
                                inputmode="numeric"
                                maxlength="12"
                                placeholder="Enter 12-digit LRN"
                                required
                                :class="fieldClass"
                                @input="sanitizeLrn"
                            />

                            <p
                                class="text-sm font-medium text-slate-900 dark:text-slate-100"
                            >
                                Enter exactly 12 digits.
                            </p>

                            <InputError :message="errors.lrn" />
                        </div>
                    </div>
                </section>

                <!-- 2. Personal Information -->
                <section
                    v-show="currentStep === 2"
                    class="rounded-xl border border-slate-200 bg-slate-100 p-6 text-slate-900 shadow-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                >
                    <div class="mb-6">
                        <h2
                            class="text-lg font-bold text-red-700 dark:text-red-400"
                        >
                            2. Personal Information
                        </h2>

                        <p
                            class="mt-1 text-sm text-slate-900 dark:text-slate-100"
                        >
                            Provide the student's personal details.
                        </p>
                    </div>

                    <div class="grid gap-5 md:grid-cols-2">
                        <div>
                            <Label for="first_name">
                                First Name <span class="text-red-600">*</span>
                            </Label>

                            <Input
                                id="first_name"
                                name="first_name"
                                type="text"
                                maxlength="50"
                                required
                                :class="fieldClass"
                            />

                            <InputError :message="errors.first_name" />
                        </div>

                        <div>
                            <Label for="middle_name"> Middle Name </Label>

                            <Input
                                id="middle_name"
                                name="middle_name"
                                type="text"
                                maxlength="50"
                                :class="fieldClass"
                            />

                            <InputError :message="errors.middle_name" />
                        </div>

                        <div>
                            <Label for="last_name">
                                Last Name <span class="text-red-600">*</span>
                            </Label>

                            <Input
                                id="last_name"
                                name="last_name"
                                type="text"
                                maxlength="50"
                                required
                                :class="fieldClass"
                            />

                            <InputError :message="errors.last_name" />
                        </div>

                        <div>
                            <Label for="extension"> Name Extension </Label>

                            <Input
                                id="extension"
                                name="extension"
                                type="text"
                                maxlength="10"
                                placeholder="e.g. Jr., III"
                                :class="fieldClass"
                            />

                            <InputError :message="errors.extension" />
                        </div>

                        <div>
                            <Label for="birth_date">
                                Date of Birth
                                <span class="text-red-600">*</span>
                            </Label>

                            <Input
                                id="birth_date"
                                name="birth_date"
                                type="date"
                                required
                                :class="fieldClass"
                            />

                            <InputError :message="errors.birth_date" />
                        </div>

                        <div>
                            <Label for="sex">
                                Sex <span class="text-red-600">*</span>
                            </Label>

                            <select
                                id="sex"
                                name="sex"
                                required
                                :class="selectClass"
                            >
                                <option value="" disabled selected>
                                    Select sex
                                </option>

                                <option
                                    v-for="option in sexOptions"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </option>
                            </select>

                            <InputError :message="errors.sex" />
                        </div>

                        <div class="md:col-span-2">
                            <Label for="place_of_birth"> Place of Birth </Label>

                            <Input
                                id="place_of_birth"
                                name="place_of_birth"
                                type="text"
                                maxlength="100"
                                placeholder="Enter place of birth"
                                :class="fieldClass"
                            />

                            <InputError :message="errors.place_of_birth" />
                        </div>

                        <div class="md:col-span-2">
                            <Label for="psa_bcn">
                                PSA Birth Certificate Number
                            </Label>

                            <Input
                                id="psa_bcn"
                                name="psa_bcn"
                                type="text"
                                inputmode="numeric"
                                maxlength="20"
                                placeholder="If available"
                                :class="fieldClass"
                            />

                            <p
                                class="text-sm text-slate-700 dark:text-slate-300"
                            >
                                Optional. Leave blank if not yet available.
                            </p>

                            <InputError :message="errors.psa_bcn" />
                        </div>

                        <!-- Mother Tongue -->
                        <div>
                            <Label for="mother_tongue_search">
                                Mother Tongue
                            </Label>

                            <Input
                                id="mother_tongue_search"
                                v-model="motherTongueSearch"
                                type="text"
                                placeholder="Search mother tongue..."
                                :class="fieldClass"
                                @input="searchMotherTongues"
                            />

                            <select
                                id="mother_tongue_id"
                                name="mother_tongue_id"
                                :class="selectClass"
                            >
                                <option value="">Select mother tongue</option>

                                <option
                                    v-for="item in motherTongueOptions"
                                    :key="item.id"
                                    :value="item.id"
                                >
                                    {{ item.name }}
                                </option>
                            </select>

                            <p
                                v-if="motherTongueOptions.length === 0"
                                class="mt-1 text-xs text-muted-foreground"
                            >
                                Mother tongue options are currently unavailable.
                            </p>

                            <InputError :message="errors.mother_tongue_id" />
                        </div>

                        <!-- Religion -->
                        <div>
                            <Label for="religion_search"> Religion </Label>

                            <Input
                                id="religion_search"
                                v-model="religionSearch"
                                type="text"
                                placeholder="Search religion..."
                                :class="fieldClass"
                                @input="searchReligions"
                            />

                            <select
                                id="religion_id"
                                name="religion_id"
                                :class="selectClass"
                            >
                                <option value="">Select religion</option>

                                <option
                                    v-for="item in religionOptions"
                                    :key="item.id"
                                    :value="item.id"
                                >
                                    {{ item.name }}
                                </option>
                            </select>

                            <p
                                v-if="religionOptions.length === 0"
                                class="mt-1 text-xs text-muted-foreground"
                            >
                                Religion options are currently unavailable.
                            </p>

                            <InputError :message="errors.religion_id" />
                        </div>

                        <!-- Indigenous Group -->
                        <div class="md:col-span-2">
                            <Label for="indigenous_group_search">
                                Indigenous Group
                            </Label>

                            <Input
                                id="indigenous_group_search"
                                v-model="indigenousGroupSearch"
                                type="text"
                                placeholder="Search indigenous group..."
                                :class="fieldClass"
                                @input="searchIndigenousGroups"
                            />

                            <select
                                id="indigenous_group_id"
                                name="indigenous_group_id"
                                :class="selectClass"
                            >
                                <option value="">
                                    Select indigenous group
                                </option>

                                <option
                                    v-for="item in indigenousGroupOptions"
                                    :key="item.id"
                                    :value="item.id"
                                >
                                    {{ item.name }}
                                </option>
                            </select>

                            <p
                                v-if="indigenousGroupOptions.length === 0"
                                class="mt-1 text-xs text-muted-foreground"
                            >
                                Indigenous group options are currently
                                unavailable.
                            </p>

                            <InputError :message="errors.indigenous_group_id" />
                        </div>
                    </div>
                </section>

                <!-- 3. Address Information -->
                <section
                    v-show="currentStep === 3"
                    class="rounded-xl border border-slate-200 bg-slate-100 p-6 text-slate-900 shadow-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                >
                    <div class="mb-6">
                        <h2
                            class="text-lg font-bold text-red-700 dark:text-red-400"
                        >
                            3. Address Information
                        </h2>

                        <p
                            class="mt-1 text-sm text-slate-900 dark:text-slate-100"
                        >
                            Provide the student's current and permanent
                            addresses.
                        </p>
                    </div>

                    <!-- Current Address -->
                    <div class="mb-8">
                        <h3
                            class="text-lg font-bold text-red-700 dark:text-red-400"
                        >
                            Current Address
                        </h3>

                        <div class="grid gap-5 md:grid-cols-2">
                            <div>
                                <Label for="current_house_number">
                                    House Number
                                </Label>

                                <Input
                                    id="current_house_number"
                                    name="current_house_number"
                                    maxlength="50"
                                    :class="fieldClass"
                                />

                                <InputError
                                    :message="errors.current_house_number"
                                />
                            </div>

                            <div>
                                <Label for="current_street_name">
                                    Street Name
                                </Label>

                                <Input
                                    id="current_street_name"
                                    name="current_street_name"
                                    maxlength="100"
                                    :class="fieldClass"
                                />

                                <InputError
                                    :message="errors.current_street_name"
                                />
                            </div>

                            <div>
                                <Label for="current_barangay"> Barangay </Label>

                                <Input
                                    id="current_barangay"
                                    name="current_barangay"
                                    maxlength="100"
                                    :class="fieldClass"
                                />

                                <InputError
                                    :message="errors.current_barangay"
                                />
                            </div>

                            <div>
                                <Label for="current_municipality">
                                    Municipality / City
                                    <span class="text-red-600">*</span>
                                </Label>

                                <Input
                                    id="current_municipality"
                                    name="current_municipality"
                                    maxlength="100"
                                    required
                                    :class="fieldClass"
                                />

                                <InputError
                                    :message="errors.current_municipality"
                                />
                            </div>

                            <div>
                                <Label for="current_province">
                                    Province <span class="text-red-600">*</span>
                                </Label>

                                <Input
                                    id="current_province"
                                    name="current_province"
                                    maxlength="100"
                                    required
                                    :class="fieldClass"
                                />

                                <InputError
                                    :message="errors.current_province"
                                />
                            </div>

                            <div>
                                <Label for="current_country"> Country </Label>

                                <Input
                                    id="current_country"
                                    name="current_country"
                                    value="Philippines"
                                    maxlength="100"
                                    :class="fieldClass"
                                />

                                <InputError :message="errors.current_country" />
                            </div>

                            <div>
                                <Label for="current_zip_code"> ZIP Code </Label>

                                <Input
                                    id="current_zip_code"
                                    name="current_zip_code"
                                    maxlength="10"
                                    :class="fieldClass"
                                />

                                <InputError
                                    :message="errors.current_zip_code"
                                />
                            </div>

                            <div>
                                <Label for="current_address_status">
                                    Address Status
                                </Label>

                                <select
                                    id="current_address_status"
                                    name="current_address_status"
                                    :class="selectClass"
                                >
                                    <option value="">
                                        Select address status
                                    </option>
                                    <option
                                        v-for="option in options.address_status"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </option>
                                </select>

                                <InputError
                                    :message="errors.current_address_status"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Permanent Address -->
                    <div>
                        <div
                            class="mb-4 flex flex-col justify-between gap-3 sm:flex-row sm:items-center"
                        >
                            <h3
                                class="text-lg font-bold text-red-700 dark:text-red-400"
                            >
                                Permanent Address
                            </h3>

                            <Button
                                type="button"
                                variant="outline"
                                @click="copyCurrentAddress"
                            >
                                Copy Current Address
                            </Button>
                        </div>

                        <div class="grid gap-5 md:grid-cols-2">
                            <div>
                                <Label for="permanent_house_number">
                                    House Number
                                </Label>

                                <Input
                                    id="permanent_house_number"
                                    name="permanent_house_number"
                                    maxlength="50"
                                    :class="fieldClass"
                                />

                                <InputError
                                    :message="errors.permanent_house_number"
                                />
                            </div>

                            <div>
                                <Label for="permanent_street_name">
                                    Street Name
                                </Label>

                                <Input
                                    id="permanent_street_name"
                                    name="permanent_street_name"
                                    maxlength="100"
                                    :class="fieldClass"
                                />

                                <InputError
                                    :message="errors.permanent_street_name"
                                />
                            </div>

                            <div>
                                <Label for="permanent_barangay">
                                    Barangay
                                </Label>

                                <Input
                                    id="permanent_barangay"
                                    name="permanent_barangay"
                                    maxlength="100"
                                    :class="fieldClass"
                                />

                                <InputError
                                    :message="errors.permanent_barangay"
                                />
                            </div>

                            <div>
                                <Label for="permanent_municipality">
                                    Municipality / City
                                </Label>

                                <Input
                                    id="permanent_municipality"
                                    name="permanent_municipality"
                                    maxlength="100"
                                    :class="fieldClass"
                                />

                                <InputError
                                    :message="errors.permanent_municipality"
                                />
                            </div>

                            <div>
                                <Label for="permanent_province">
                                    Province
                                </Label>

                                <Input
                                    id="permanent_province"
                                    name="permanent_province"
                                    maxlength="100"
                                    :class="fieldClass"
                                />

                                <InputError
                                    :message="errors.permanent_province"
                                />
                            </div>

                            <div>
                                <Label for="permanent_country"> Country </Label>

                                <Input
                                    id="permanent_country"
                                    name="permanent_country"
                                    value="Philippines"
                                    maxlength="100"
                                    :class="fieldClass"
                                />

                                <InputError
                                    :message="errors.permanent_country"
                                />
                            </div>

                            <div>
                                <Label for="permanent_zip_code">
                                    ZIP Code
                                </Label>

                                <Input
                                    id="permanent_zip_code"
                                    name="permanent_zip_code"
                                    maxlength="10"
                                    :class="fieldClass"
                                />

                                <InputError
                                    :message="errors.permanent_zip_code"
                                />
                            </div>

                            <div>
                                <Label for="permanent_address_status">
                                    Address Status
                                </Label>

                                <select
                                    id="permanent_address_status"
                                    name="permanent_address_status"
                                    :class="selectClass"
                                >
                                    <option value="">
                                        Select address status
                                    </option>
                                    <option
                                        v-for="option in options.address_status"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </option>
                                </select>

                                <InputError
                                    :message="errors.permanent_address_status"
                                />
                            </div>
                        </div>
                    </div>
                </section>

                <!-- 4. Parents and Guardian Information -->
                <section
                    v-show="currentStep === 4"
                    class="rounded-xl border border-slate-200 bg-slate-100 p-6 text-slate-900 shadow-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                >
                    <div class="mb-6">
                        <h2
                            class="text-lg font-bold text-red-700 dark:text-red-400"
                        >
                            4. Parents and Guardian Information
                        </h2>

                        <p
                            class="mt-1 text-sm text-slate-900 dark:text-slate-100"
                        >
                            Provide the available information for the student's
                            father, mother, or guardian.
                        </p>

                        <p
                            class="mt-2 text-sm text-slate-900 dark:text-slate-100"
                        >
                            At least one parent or guardian's first name and
                            last name must be provided.
                        </p>
                    </div>

                    <!-- Father -->
                    <div class="mb-8">
                        <h3
                            class="mb-4 text-lg font-bold text-red-700 dark:text-red-400"
                        >
                            Father's Information
                        </h3>

                        <div class="grid gap-5 md:grid-cols-2">
                            <div>
                                <Label for="father_first_name"
                                    >First Name</Label
                                >
                                <Input
                                    id="father_first_name"
                                    name="father_first_name"
                                    maxlength="50"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.father_first_name"
                                />
                            </div>

                            <div>
                                <Label for="father_middle_name"
                                    >Middle Name</Label
                                >
                                <Input
                                    id="father_middle_name"
                                    name="father_middle_name"
                                    maxlength="50"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.father_middle_name"
                                />
                            </div>

                            <div>
                                <Label for="father_last_name">Last Name</Label>
                                <Input
                                    id="father_last_name"
                                    name="father_last_name"
                                    maxlength="50"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.father_last_name"
                                />
                            </div>

                            <div>
                                <Label for="father_contact_number"
                                    >Contact Number</Label
                                >
                                <Input
                                    id="father_contact_number"
                                    name="father_contact_number"
                                    type="tel"
                                    maxlength="20"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.father_contact_number"
                                />
                            </div>

                            <div>
                                <Label for="father_occupation"
                                    >Occupation</Label
                                >
                                <Input
                                    id="father_occupation"
                                    name="father_occupation"
                                    maxlength="100"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.father_occupation"
                                />
                            </div>

                            <div>
                                <Label for="father_relationship_status"
                                    >Relationship Status</Label
                                >
                                <Input
                                    id="father_relationship_status"
                                    name="father_relationship_status"
                                    maxlength="50"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.father_relationship_status"
                                />
                            </div>

                            <div>
                                <Label for="father_communication"
                                    >Preferred Communication</Label
                                >
                                <Input
                                    id="father_communication"
                                    name="father_communication"
                                    maxlength="50"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.father_communication"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Mother -->
                    <div class="mb-8">
                        <h3
                            class="text-lg font-bold text-red-700 dark:text-red-400"
                        >
                            Mother's Information
                        </h3>

                        <div class="grid gap-5 md:grid-cols-2">
                            <div>
                                <Label for="mother_first_name"
                                    >First Name</Label
                                >
                                <Input
                                    id="mother_first_name"
                                    name="mother_first_name"
                                    maxlength="50"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.mother_first_name"
                                />
                            </div>

                            <div>
                                <Label for="mother_middle_name"
                                    >Middle Name</Label
                                >
                                <Input
                                    id="mother_middle_name"
                                    name="mother_middle_name"
                                    maxlength="50"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.mother_middle_name"
                                />
                            </div>

                            <div>
                                <Label for="mother_last_name">Last Name</Label>
                                <Input
                                    id="mother_last_name"
                                    name="mother_last_name"
                                    maxlength="50"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.mother_last_name"
                                />
                            </div>

                            <div>
                                <Label for="mother_contact_number"
                                    >Contact Number</Label
                                >
                                <Input
                                    id="mother_contact_number"
                                    name="mother_contact_number"
                                    type="tel"
                                    maxlength="20"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.mother_contact_number"
                                />
                            </div>

                            <div>
                                <Label for="mother_occupation"
                                    >Occupation</Label
                                >
                                <Input
                                    id="mother_occupation"
                                    name="mother_occupation"
                                    maxlength="100"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.mother_occupation"
                                />
                            </div>

                            <div>
                                <Label for="mother_relationship_status"
                                    >Relationship Status</Label
                                >
                                <Input
                                    id="mother_relationship_status"
                                    name="mother_relationship_status"
                                    maxlength="50"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.mother_relationship_status"
                                />
                            </div>

                            <div>
                                <Label for="mother_communication"
                                    >Preferred Communication</Label
                                >
                                <Input
                                    id="mother_communication"
                                    name="mother_communication"
                                    maxlength="50"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.mother_communication"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Guardian -->
                    <div>
                        <h3
                            class="mb-4 text-lg font-bold text-red-700 dark:text-red-400"
                        >
                            Guardian's Information
                        </h3>

                        <div class="grid gap-5 md:grid-cols-2">
                            <div>
                                <Label for="guardian_first_name"
                                    >First Name</Label
                                >
                                <Input
                                    id="guardian_first_name"
                                    name="guardian_first_name"
                                    maxlength="50"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.guardian_first_name"
                                />
                            </div>

                            <div>
                                <Label for="guardian_middle_name"
                                    >Middle Name</Label
                                >
                                <Input
                                    id="guardian_middle_name"
                                    name="guardian_middle_name"
                                    maxlength="50"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.guardian_middle_name"
                                />
                            </div>

                            <div>
                                <Label for="guardian_last_name"
                                    >Last Name</Label
                                >
                                <Input
                                    id="guardian_last_name"
                                    name="guardian_last_name"
                                    maxlength="50"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.guardian_last_name"
                                />
                            </div>

                            <div>
                                <Label for="guardian_contact_number"
                                    >Contact Number</Label
                                >
                                <Input
                                    id="guardian_contact_number"
                                    name="guardian_contact_number"
                                    type="tel"
                                    maxlength="20"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.guardian_contact_number"
                                />
                            </div>

                            <div>
                                <Label for="guardian_occupation"
                                    >Occupation</Label
                                >
                                <Input
                                    id="guardian_occupation"
                                    name="guardian_occupation"
                                    maxlength="100"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.guardian_occupation"
                                />
                            </div>

                            <div>
                                <Label for="guardian_relationship_status"
                                    >Relationship Status</Label
                                >
                                <Input
                                    id="guardian_relationship_status"
                                    name="guardian_relationship_status"
                                    maxlength="50"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="
                                        errors.guardian_relationship_status
                                    "
                                />
                            </div>

                            <div>
                                <Label for="guardian_communication"
                                    >Preferred Communication</Label
                                >
                                <Input
                                    id="guardian_communication"
                                    name="guardian_communication"
                                    maxlength="50"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.guardian_communication"
                                />
                            </div>

                            <div>
                                <Label for="emergency_contact"
                                    >Emergency Contact</Label
                                >
                                <select
                                    id="emergency_contact"
                                    name="emergency_contact"
                                    :class="selectClass"
                                >
                                    <option value="">
                                        Select who to contact
                                    </option>
                                    <option
                                        v-for="option in options.emergency_contact"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </option>
                                </select>
                                <InputError
                                    :message="errors.emergency_contact"
                                />
                            </div>
                        </div>
                    </div>
                </section>

                <!-- 5. Medical Information -->
                <section
                    v-show="currentStep === 5"
                    class="rounded-xl border border-slate-200 bg-slate-100 p-6 text-slate-900 shadow-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                >
                    <div class="mb-6">
                        <h2
                            class="text-lg font-bold text-red-700 dark:text-red-400"
                        >
                            5. Medical Information
                        </h2>

                        <p
                            class="mt-1 text-sm text-slate-900 dark:text-slate-100"
                        >
                            Please provide relevant medical information to help
                            the school support your child's health and safety.
                            All fields in this section are optional.
                        </p>
                    </div>

                    <!-- Allergies -->
                    <div class="mb-8">
                        <h3
                            class="mb-4 text-lg font-bold text-red-700 dark:text-red-400"
                        >
                            Allergies
                        </h3>

                        <div class="grid gap-5 md:grid-cols-2">
                            <div>
                                <Label for="allergy_medicine"
                                    >Medicine Allergies</Label
                                >
                                <Input
                                    id="allergy_medicine"
                                    name="allergy_medicine"
                                    maxlength="100"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.allergy_medicine"
                                />
                            </div>

                            <div>
                                <Label for="allergy_pollen"
                                    >Pollen Allergies</Label
                                >
                                <Input
                                    id="allergy_pollen"
                                    name="allergy_pollen"
                                    maxlength="100"
                                    :class="fieldClass"
                                />
                                <InputError :message="errors.allergy_pollen" />
                            </div>

                            <div>
                                <Label for="allergy_food">Food Allergies</Label>
                                <Input
                                    id="allergy_food"
                                    name="allergy_food"
                                    maxlength="100"
                                    :class="fieldClass"
                                />
                                <InputError :message="errors.allergy_food" />
                            </div>

                            <div>
                                <Label for="allergy_others"
                                    >Other Allergies</Label
                                >
                                <Input
                                    id="allergy_others"
                                    name="allergy_others"
                                    maxlength="100"
                                    :class="fieldClass"
                                />
                                <InputError :message="errors.allergy_others" />
                            </div>
                        </div>
                    </div>

                    <!-- Existing Medical Conditions -->
                    <div class="mb-8">
                        <h3
                            class="mb-2 text-lg font-bold text-red-700 dark:text-red-400"
                        >
                            Existing Medical Conditions
                        </h3>

                        <p
                            class="mb-4 text-sm text-slate-900 dark:text-slate-100"
                        >
                            Select all conditions that apply.
                        </p>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <label
                                v-for="option in options.medical_conditions"
                                :key="option.value"
                                class="flex items-center gap-2 text-sm text-slate-900 dark:text-slate-100"
                            >
                                <input
                                    type="checkbox"
                                    name="medical_conditions[]"
                                    :value="option.value"
                                    class="h-4 w-4 accent-red-700"
                                    @change="enforceNoneExclusive"
                                />
                                {{ option.label }}
                            </label>
                        </div>

                        <InputError
                            :message="fieldError(errors, 'medical_conditions')"
                        />

                        <div class="mt-4">
                            <Label for="medical_conditions_others"
                                >Other Medical Conditions</Label
                            >
                            <Input
                                id="medical_conditions_others"
                                name="medical_conditions_others"
                                maxlength="100"
                                :class="fieldClass"
                            />
                            <InputError
                                :message="errors.medical_conditions_others"
                            />
                        </div>
                    </div>

                    <!-- Surgery History -->
                    <div class="mb-8">
                        <h3
                            class="mb-4 text-lg font-bold text-red-700 dark:text-red-400"
                        >
                            Surgery History
                        </h3>

                        <div class="grid gap-5 md:grid-cols-2">
                            <div>
                                <Label for="surgery_date"
                                    >Date of Surgery</Label
                                >
                                <Input
                                    id="surgery_date"
                                    name="surgery_date"
                                    type="date"
                                    :class="fieldClass"
                                />
                                <InputError :message="errors.surgery_date" />
                            </div>

                            <div>
                                <Label for="surgery_hospital"
                                    >Hospital or Medical Facility</Label
                                >
                                <Input
                                    id="surgery_hospital"
                                    name="surgery_hospital"
                                    maxlength="100"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.surgery_hospital"
                                />
                            </div>

                            <div class="md:col-span-2">
                                <Label for="surgery_body_part"
                                    >Surgery Performed / Body Part</Label
                                >
                                <Input
                                    id="surgery_body_part"
                                    name="surgery_body_part"
                                    maxlength="100"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.surgery_body_part"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Current Medication -->
                    <div class="mb-8">
                        <h3
                            class="mb-4 text-lg font-bold text-red-700 dark:text-red-400"
                        >
                            Current Medication
                        </h3>

                        <div class="grid gap-5 md:grid-cols-2">
                            <div>
                                <Label for="medication_type"
                                    >Medication Name / Type</Label
                                >
                                <Input
                                    id="medication_type"
                                    name="medication_type"
                                    maxlength="100"
                                    :class="fieldClass"
                                />
                                <InputError :message="errors.medication_type" />
                            </div>

                            <div>
                                <Label for="medication_dosage_schedule"
                                    >Dosage and Schedule</Label
                                >
                                <Input
                                    id="medication_dosage_schedule"
                                    name="medication_dosage_schedule"
                                    maxlength="100"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.medication_dosage_schedule"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Chronic Conditions -->
                    <div class="mb-8">
                        <h3
                            class="mb-2 text-lg font-bold text-red-700 dark:text-red-400"
                        >
                            Chronic Conditions
                        </h3>

                        <p
                            class="mb-4 text-sm text-slate-900 dark:text-slate-100"
                        >
                            Select all applicable long-term health conditions.
                        </p>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <label
                                v-for="option in options.chronic_conditions"
                                :key="option.value"
                                class="flex items-center gap-2 text-sm text-slate-900 dark:text-slate-100"
                            >
                                <input
                                    type="checkbox"
                                    name="chronic_conditions[]"
                                    :value="option.value"
                                    class="h-4 w-4 accent-red-700"
                                    @change="enforceNoneExclusive"
                                />
                                {{ option.label }}
                            </label>
                        </div>

                        <InputError
                            :message="fieldError(errors, 'chronic_conditions')"
                        />

                        <div class="mt-4 grid gap-5 md:grid-cols-2">
                            <div>
                                <Label for="cancer_type"
                                    >Cancer Type (if applicable)</Label
                                >
                                <Input
                                    id="cancer_type"
                                    name="cancer_type"
                                    maxlength="100"
                                    :class="fieldClass"
                                />
                                <InputError :message="errors.cancer_type" />
                            </div>

                            <div>
                                <Label for="chronic_conditions_others"
                                    >Other Chronic Conditions</Label
                                >
                                <Input
                                    id="chronic_conditions_others"
                                    name="chronic_conditions_others"
                                    maxlength="100"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.chronic_conditions_others"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- COVID Exposure -->
                    <div class="mb-8">
                        <h3
                            class="mb-4 text-lg font-bold text-red-700 dark:text-red-400"
                        >
                            COVID-19 Exposure
                        </h3>

                        <div>
                            <Label for="exposed_to_covid">
                                Has the student been exposed to COVID-19?
                            </Label>

                            <select
                                id="exposed_to_covid"
                                name="exposed_to_covid"
                                :class="selectClass"
                            >
                                <option value="0">No</option>
                                <option value="1">Yes</option>
                            </select>

                            <InputError :message="errors.exposed_to_covid" />
                        </div>
                    </div>

                    <!-- Additional Medical Information -->
                    <div>
                        <h3
                            class="mb-4 text-lg font-bold text-red-700 dark:text-red-400"
                        >
                            Additional Information
                        </h3>

                        <div>
                            <Label for="pertinent_information">
                                Other Relevant Medical Information
                            </Label>

                            <textarea
                                id="pertinent_information"
                                name="pertinent_information"
                                maxlength="255"
                                rows="4"
                                class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-black shadow-sm focus:border-red-600 focus:ring-1 focus:ring-red-600 focus:outline-none dark:border-slate-600 dark:bg-slate-900"
                                placeholder="Enter any other relevant information..."
                            ></textarea>

                            <InputError
                                :message="errors.pertinent_information"
                            />
                        </div>
                    </div>
                </section>

                <!-- 6. Special Needs Information -->
                <section
                    v-show="currentStep === 6"
                    class="rounded-xl border border-slate-200 bg-slate-100 p-6 text-slate-900 shadow-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                >
                    <div class="mb-6">
                        <h2
                            class="text-lg font-bold text-red-700 dark:text-red-400"
                        >
                            6. Special Needs Information
                        </h2>

                        <p
                            class="mt-1 text-sm text-slate-700 dark:text-slate-300"
                        >
                            Please provide the following information if the
                            learner has special needs or a diagnosed condition.
                            All fields are optional.
                        </p>
                    </div>

                    <div class="space-y-6">
                        <!-- Diagnosis -->
                        <div>
                            <Label
                                class="font-semibold text-slate-900 dark:text-slate-100"
                            >
                                Diagnosis
                            </Label>

                            <p
                                class="mb-3 text-sm text-slate-700 dark:text-slate-300"
                            >
                                Select all that apply. Select None if there is
                                no diagnosed condition.
                            </p>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <label
                                    v-for="option in options.diagnosis"
                                    :key="option.value"
                                    class="flex items-center gap-2"
                                >
                                    <input
                                        type="checkbox"
                                        name="diagnosis[]"
                                        :value="option.value"
                                        class="rounded border-slate-300 text-red-600 focus:ring-red-600 dark:border-slate-600"
                                        @change="enforceNoneExclusive"
                                    />
                                    {{ option.label }}
                                </label>
                            </div>
                            <InputError
                                :message="fieldError(errors, 'diagnosis')"
                            />

                            <div class="mt-3">
                                <Label
                                    for="diagnosis_others"
                                    class="text-slate-900 dark:text-slate-100"
                                >
                                    Other Diagnosis
                                </Label>
                                <Input
                                    id="diagnosis_others"
                                    name="diagnosis_others"
                                    maxlength="100"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.diagnosis_others"
                                />
                            </div>
                        </div>

                        <!-- SHPCD Subtype -->
                        <div>
                            <Label
                                for="shpcd_subtype"
                                class="font-semibold text-slate-900 dark:text-slate-100"
                            >
                                SHPCD Subtype
                            </Label>

                            <select
                                id="shpcd_subtype"
                                name="shpcd_subtype"
                                :class="selectClass"
                            >
                                <option value="">None</option>
                                <option
                                    v-for="option in options.shpcd_subtype"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </option>
                            </select>
                            <InputError :message="errors.shpcd_subtype" />
                        </div>

                        <!-- Visual Impairment Subtype -->
                        <div>
                            <Label
                                for="vi_subtype"
                                class="font-semibold text-slate-900 dark:text-slate-100"
                            >
                                Visual Impairment (VI) Subtype
                            </Label>

                            <select
                                id="vi_subtype"
                                name="vi_subtype"
                                :class="selectClass"
                            >
                                <option value="">None</option>
                                <option
                                    v-for="option in options.vi_subtype"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </option>
                            </select>
                            <InputError :message="errors.vi_subtype" />
                        </div>

                        <!-- Manifestations -->
                        <div>
                            <Label
                                class="font-semibold text-slate-900 dark:text-slate-100"
                            >
                                Manifestations
                            </Label>

                            <p
                                class="mb-3 text-sm text-slate-700 dark:text-slate-300"
                            >
                                Select any known manifestations, if applicable.
                            </p>

                            <div class="grid grid-cols-1 gap-3">
                                <label
                                    v-for="option in options.manifestations"
                                    :key="option.value"
                                    class="flex items-center gap-2"
                                >
                                    <input
                                        type="checkbox"
                                        name="manifestations[]"
                                        :value="option.value"
                                        class="rounded border-slate-300 text-red-600 focus:ring-red-600 dark:border-slate-600"
                                        @change="enforceNoneExclusive"
                                    />
                                    {{ option.label }}
                                </label>
                            </div>
                            <InputError
                                :message="fieldError(errors, 'manifestations')"
                            />

                            <div class="mt-3">
                                <Label
                                    for="manifestations_others"
                                    class="text-slate-900 dark:text-slate-100"
                                >
                                    Other Manifestations
                                </Label>
                                <Input
                                    id="manifestations_others"
                                    name="manifestations_others"
                                    maxlength="100"
                                    :class="fieldClass"
                                />
                                <InputError
                                    :message="errors.manifestations_others"
                                />
                            </div>
                        </div>

                        <!-- PWD ID -->
                        <div>
                            <Label
                                for="pwd_id_number"
                                class="font-semibold text-slate-900 dark:text-slate-100"
                            >
                                PWD ID number
                            </Label>

                            <p
                                class="mb-1 text-sm text-slate-700 dark:text-slate-300"
                            >
                                Leave blank if the learner has no PWD ID.
                            </p>

                            <Input
                                id="pwd_id_number"
                                name="pwd_id_number"
                                type="text"
                                inputmode="numeric"
                                maxlength="19"
                                pattern="\d{2}-\d{4}-\d{3}-\d{7}"
                                title="Use the format 00-0000-000-0000000"
                                placeholder="00-0000-000-0000000"
                                autocomplete="off"
                                :class="fieldClass"
                                @input="formatPwdId"
                            />

                            <InputError :message="errors.pwd_id_number" />
                        </div>
                    </div>
                </section>

                <!-- Honeypot field: leave hidden -->
                <div
                    class="absolute top-auto left-[-9999px] h-px w-px overflow-hidden"
                    aria-hidden="true"
                >
                    <Label for="website"> Website </Label>

                    <Input
                        id="website"
                        name="website"
                        type="text"
                        tabindex="-1"
                        autocomplete="off"
                    />
                </div>

                <!-- Wizard Navigation -->
                <div
                    class="flex flex-col-reverse justify-between gap-3 sm:flex-row"
                >
                    <Button
                        v-if="currentStep > 1"
                        type="button"
                        variant="outline"
                        class="w-full sm:w-auto"
                        @click="goPrevious"
                    >
                        Previous
                    </Button>

                    <div v-else></div>

                    <Button
                        v-if="currentStep < totalSteps"
                        type="button"
                        class="w-full sm:w-auto"
                        @click="goNext"
                    >
                        Next
                    </Button>

                    <Button
                        v-else
                        type="submit"
                        class="w-full sm:w-auto"
                        :disabled="processing"
                    >
                        <Spinner v-if="processing" class="mr-2" />
                        {{ processing ? 'Submitting...' : 'Submit Enrollment' }}
                    </Button>
                </div>
            </Form>
        </div>
    </div>
</template>
