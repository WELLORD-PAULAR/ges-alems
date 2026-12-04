<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import VerificationController from '@/actions/App/Http/Controllers/VerificationController';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/verification';

type Option = { value: string; label: string };
type Lookup = { id: number; name: string };

type FieldType =
    | 'text'
    | 'date'
    | 'select'
    | 'checkboxes'
    | 'yesno'
    | 'textarea';

type Field = {
    name: string;
    label: string;
    type: FieldType;
    /** Which list of options a select or checkbox group uses. */
    options?: string;
    maxlength?: number;
    required?: boolean;
    wide?: boolean;
};

type Section = {
    key: string;
    title: string;
    fields: Field[];
};

const props = defineProps<{
    enrollment: {
        id: number;
        student_name: string;
        section: string | null;
        status: { value: string; label: string; tone: string };
        values: Record<string, Record<string, unknown>>;
    };
    canChangeStatus: boolean;
    statusOptions: Option[];
    choices: Record<string, Option[]>;
    grades: Option[];
    sexes: Option[];
    lookups: {
        mother_tongues: Lookup[];
        religions: Lookup[];
        indigenous_groups: Lookup[];
    };
    history: { id: number; summary: string; who: string; when: string }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Verification',
                href: index(),
            },
        ],
    },
});

const selectClass =
    'h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm !text-black shadow-sm transition outline-none focus:border-red-700 focus:ring-2 focus:ring-red-700/20';

/** The three parent blocks have the same seven fields. */
function personFields(prefix: string, who: string): Field[] {
    return [
        {
            name: `${prefix}_last_name`,
            label: `${who} last name`,
            type: 'text',
            maxlength: 50,
        },
        {
            name: `${prefix}_first_name`,
            label: `${who} first name`,
            type: 'text',
            maxlength: 50,
        },
        {
            name: `${prefix}_middle_name`,
            label: `${who} middle name`,
            type: 'text',
            maxlength: 50,
        },
        {
            name: `${prefix}_contact_number`,
            label: `${who} contact number`,
            type: 'text',
            maxlength: 20,
        },
        {
            name: `${prefix}_occupation`,
            label: `${who} occupation`,
            type: 'text',
            maxlength: 100,
        },
        {
            name: `${prefix}_relationship_status`,
            label: `${who} relationship status`,
            type: 'text',
            maxlength: 50,
        },
        {
            name: `${prefix}_communication`,
            label: `${who} communication`,
            type: 'text',
            maxlength: 50,
        },
    ];
}

/** The same eight fields for the current and the permanent address. */
function addressFields(prefix: string, label: string): Field[] {
    return [
        {
            name: `${prefix}_house_number`,
            label: `${label} house number`,
            type: 'text',
            maxlength: 20,
        },
        {
            name: `${prefix}_street_name`,
            label: `${label} street`,
            type: 'text',
            maxlength: 100,
        },
        {
            name: `${prefix}_barangay`,
            label: `${label} barangay`,
            type: 'text',
            maxlength: 100,
        },
        {
            name: `${prefix}_municipality`,
            label: `${label} municipality`,
            type: 'text',
            maxlength: 100,
        },
        {
            name: `${prefix}_province`,
            label: `${label} province`,
            type: 'text',
            maxlength: 100,
        },
        {
            name: `${prefix}_country`,
            label: `${label} country`,
            type: 'text',
            maxlength: 100,
        },
        {
            name: `${prefix}_zip_code`,
            label: `${label} zip code`,
            type: 'text',
            maxlength: 10,
        },
        {
            name: `${prefix}_address_status`,
            label: `${label} address status`,
            type: 'select',
            options: 'address_status',
        },
    ];
}

const sections: Section[] = [
    {
        key: 'student',
        title: 'Personal information',
        fields: [
            {
                name: 'last_name',
                label: 'Last name',
                type: 'text',
                maxlength: 50,
                required: true,
            },
            {
                name: 'first_name',
                label: 'First name',
                type: 'text',
                maxlength: 50,
                required: true,
            },
            {
                name: 'middle_name',
                label: 'Middle name',
                type: 'text',
                maxlength: 50,
            },
            {
                name: 'extension',
                label: 'Extension',
                type: 'text',
                maxlength: 10,
            },
            { name: 'birth_date', label: 'Birth date', type: 'date' },
            { name: 'sex', label: 'Sex', type: 'select', options: 'sex' },
            {
                name: 'place_of_birth',
                label: 'Place of birth',
                type: 'text',
                maxlength: 100,
            },
            {
                name: 'psa_bcn',
                label: 'PSA birth certificate number',
                type: 'text',
                maxlength: 20,
            },
            {
                name: 'mother_tongue_id',
                label: 'Mother tongue',
                type: 'select',
                options: 'mother_tongue',
            },
            {
                name: 'religion_id',
                label: 'Religion',
                type: 'select',
                options: 'religion',
            },
            {
                name: 'indigenous_group_id',
                label: 'Indigenous group',
                type: 'select',
                options: 'indigenous_group',
            },
        ],
    },
    {
        key: 'enrollment',
        title: 'Enrollment details',
        fields: [
            {
                name: 'grade_level',
                label: 'Grade level',
                type: 'select',
                options: 'grade',
                required: true,
            },
            {
                name: 'school_year',
                label: 'School year',
                type: 'text',
                maxlength: 9,
                required: true,
            },
            { name: 'lrn', label: 'LRN', type: 'text', maxlength: 12 },
            {
                name: 'learning_classification',
                label: 'Learning classification',
                type: 'select',
                options: 'learning_classification',
            },
            {
                name: 'last_grade_level_completed',
                label: 'Last grade level completed',
                type: 'text',
                maxlength: 10,
            },
            {
                name: 'last_school_year_completed',
                label: 'Last school year completed',
                type: 'text',
                maxlength: 20,
            },
            {
                name: 'last_school_attended',
                label: 'Last school attended',
                type: 'text',
                maxlength: 100,
            },
            {
                name: 'last_school_id',
                label: 'Last school ID',
                type: 'text',
                maxlength: 10,
            },
            {
                name: 'attended_early_learning_program_name',
                label: 'Early learning program',
                type: 'text',
                maxlength: 100,
            },
            {
                name: 'four_ps_household_number',
                label: '4Ps household number',
                type: 'text',
                maxlength: 30,
            },
            {
                name: 'learning_modality',
                label: 'Learning modality',
                type: 'checkboxes',
                options: 'learning_modality',
                wide: true,
            },
        ],
    },
    {
        key: 'address',
        title: 'Address',
        fields: [
            ...addressFields('current', 'Current'),
            ...addressFields('permanent', 'Permanent'),
        ],
    },
    {
        key: 'parents',
        title: 'Parents and guardian',
        fields: [
            ...personFields('father', 'Father'),
            ...personFields('mother', 'Mother'),
            ...personFields('guardian', 'Guardian'),
            {
                name: 'emergency_contact',
                label: 'Emergency contact',
                type: 'select',
                options: 'emergency_contact',
            },
        ],
    },
    {
        key: 'medical',
        title: 'Medical information',
        fields: [
            {
                name: 'allergy_medicine',
                label: 'Allergy: medicine',
                type: 'text',
                maxlength: 100,
            },
            {
                name: 'allergy_pollen',
                label: 'Allergy: pollen',
                type: 'text',
                maxlength: 100,
            },
            {
                name: 'allergy_food',
                label: 'Allergy: food',
                type: 'text',
                maxlength: 100,
            },
            {
                name: 'allergy_others',
                label: 'Allergy: others',
                type: 'text',
                maxlength: 100,
            },
            {
                name: 'medical_conditions',
                label: 'Medical conditions',
                type: 'checkboxes',
                options: 'medical_conditions',
                wide: true,
            },
            {
                name: 'medical_conditions_others',
                label: 'Medical conditions: others',
                type: 'text',
                maxlength: 100,
            },
            { name: 'surgery_date', label: 'Surgery date', type: 'date' },
            {
                name: 'surgery_hospital',
                label: 'Surgery hospital',
                type: 'text',
                maxlength: 100,
            },
            {
                name: 'surgery_body_part',
                label: 'Surgery body part',
                type: 'text',
                maxlength: 100,
            },
            {
                name: 'medication_type',
                label: 'Medication type',
                type: 'text',
                maxlength: 100,
            },
            {
                name: 'medication_dosage_schedule',
                label: 'Medication dosage and schedule',
                type: 'text',
                maxlength: 100,
            },
            {
                name: 'chronic_conditions',
                label: 'Family history / chronic conditions',
                type: 'checkboxes',
                options: 'chronic_conditions',
                wide: true,
            },
            {
                name: 'cancer_type',
                label: 'Cancer type',
                type: 'text',
                maxlength: 100,
            },
            {
                name: 'chronic_conditions_others',
                label: 'Chronic conditions: others',
                type: 'text',
                maxlength: 100,
            },
            {
                name: 'exposed_to_covid',
                label: 'Exposed to COVID-19',
                type: 'yesno',
            },
            {
                name: 'pertinent_information',
                label: 'Other pertinent information',
                type: 'textarea',
                maxlength: 255,
                wide: true,
            },
        ],
    },
    {
        key: 'special_needs',
        title: 'Special needs',
        fields: [
            {
                name: 'diagnosis',
                label: 'Diagnosis',
                type: 'checkboxes',
                options: 'diagnosis',
                wide: true,
            },
            {
                name: 'diagnosis_others',
                label: 'Diagnosis: others',
                type: 'text',
                maxlength: 100,
            },
            {
                name: 'shpcd_subtype',
                label: 'SHP/CD type',
                type: 'select',
                options: 'shpcd_subtype',
            },
            {
                name: 'vi_subtype',
                label: 'Visual impairment type',
                type: 'select',
                options: 'vi_subtype',
            },
            {
                name: 'manifestations',
                label: 'Manifestations',
                type: 'checkboxes',
                options: 'manifestations',
                wide: true,
            },
            {
                name: 'manifestations_others',
                label: 'Manifestations: others',
                type: 'text',
                maxlength: 100,
            },
            {
                name: 'pwd_id_number',
                label: 'PWD ID number (00-0000-000-0000000, blank if none)',
                type: 'text',
                maxlength: 19,
            },
        ],
    },
];

const optionSets = computed<Record<string, Option[]>>(() => ({
    sex: props.sexes,
    grade: props.grades,
    mother_tongue: props.lookups.mother_tongues.map((item) => ({
        value: String(item.id),
        label: item.name,
    })),
    religion: props.lookups.religions.map((item) => ({
        value: String(item.id),
        label: item.name,
    })),
    indigenous_group: props.lookups.indigenous_groups.map((item) => ({
        value: String(item.id),
        label: item.name,
    })),
    ...props.choices,
}));

const toneClass: Record<string, string> = {
    success:
        'border-transparent bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
    warning:
        'border-transparent bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
    danger: 'border-transparent bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
    info: 'border-transparent bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
    neutral:
        'border-transparent bg-zinc-100 text-zinc-800 dark:bg-zinc-800 dark:text-zinc-300',
};

function valueOf(group: string, name: string): unknown {
    return props.enrollment.values[group]?.[name] ?? null;
}

function textValue(group: string, name: string): string {
    const value = valueOf(group, name);

    return value === null || value === undefined ? '' : String(value);
}

function listValue(group: string, name: string): string[] {
    const value = valueOf(group, name);

    return Array.isArray(value) ? value.map(String) : [];
}

function formatWhen(iso: string): string {
    return new Date(iso).toLocaleString();
}
</script>

<template>
    <Head :title="`Edit ${enrollment.student_name}`" />

    <div class="min-h-full space-y-6 bg-slate-50 p-6 text-slate-900 sm:p-8">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    {{ enrollment.student_name }}
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{
                        enrollment.section
                            ? `Section: ${enrollment.section}`
                            : 'Not placed in a section'
                    }}
                </p>
            </div>
            <Link
                :href="index()"
                class="text-sm font-medium text-red-700 underline-offset-4 hover:underline"
            >
                Back to the list
            </Link>
        </div>

        <Form
            v-bind="VerificationController.update.form(enrollment.id)"
            :options="{ preserveScroll: true }"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <section
                class="space-y-3 rounded-xl border border-slate-200 bg-white p-5 shadow-sm"
            >
                <h2
                    class="border-b border-slate-100 pb-3 text-lg font-semibold text-slate-900"
                >
                    Verification status
                </h2>

                <div v-if="canChangeStatus" class="grid max-w-sm gap-2">
                    <Label for="verification" class="text-slate-700"
                        >Status</Label
                    >
                    <select
                        id="verification"
                        name="verification"
                        :class="selectClass"
                    >
                        <option
                            v-for="option in statusOptions"
                            :key="option.value"
                            :value="option.value"
                            :selected="option.value === enrollment.status.value"
                        >
                            {{ option.label }}
                            {{
                                option.value === enrollment.status.value
                                    ? '(current)'
                                    : ''
                            }}
                        </option>
                    </select>
                    <p class="text-xs text-slate-500">
                        Only the statuses this student can move to are listed.
                        Becoming Withdrawn, Dropped or Transferred Out clears
                        their section.
                    </p>
                    <InputError :message="errors.verification" />
                </div>

                <div v-else class="space-y-1">
                    <Badge
                        variant="outline"
                        :class="toneClass[enrollment.status.tone]"
                    >
                        {{ enrollment.status.label }}
                    </Badge>
                    <p class="text-xs text-slate-500">
                        Only an admin can change a student's status.
                    </p>
                    <InputError :message="errors.verification" />
                </div>
            </section>

            <section
                v-for="section in sections"
                :key="section.key"
                class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm"
            >
                <h2
                    class="border-b border-slate-100 pb-3 text-lg font-semibold text-slate-900"
                >
                    {{ section.title }}
                </h2>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div
                        v-for="field in section.fields"
                        :key="field.name"
                        class="grid content-start gap-2"
                        :class="field.wide ? 'sm:col-span-2' : ''"
                    >
                        <Label
                            :for="`${section.key}-${field.name}`"
                            class="text-slate-700"
                        >
                            {{ field.label }}
                        </Label>

                        <Input
                            v-if="
                                field.type === 'text' || field.type === 'date'
                            "
                            :id="`${section.key}-${field.name}`"
                            :name="`${section.key}[${field.name}]`"
                            :type="field.type === 'date' ? 'date' : 'text'"
                            :default-value="textValue(section.key, field.name)"
                            :maxlength="field.maxlength"
                            :required="field.required"
                            class="border-slate-300 bg-white !text-black focus-visible:ring-red-700 dark:bg-white"
                        />

                        <textarea
                            v-else-if="field.type === 'textarea'"
                            :id="`${section.key}-${field.name}`"
                            :name="`${section.key}[${field.name}]`"
                            :value="textValue(section.key, field.name)"
                            :maxlength="field.maxlength"
                            rows="3"
                            :class="`${selectClass} h-auto`"
                        />

                        <select
                            v-else-if="field.type === 'select'"
                            :id="`${section.key}-${field.name}`"
                            :name="`${section.key}[${field.name}]`"
                            :required="field.required"
                            :class="selectClass"
                        >
                            <option value="">
                                {{ field.required ? 'Select one' : 'None' }}
                            </option>
                            <option
                                v-for="option in optionSets[
                                    field.options ?? ''
                                ] ?? []"
                                :key="option.value"
                                :value="option.value"
                                :selected="
                                    option.value ===
                                    textValue(section.key, field.name)
                                "
                            >
                                {{ option.label }}
                            </option>
                        </select>

                        <select
                            v-else-if="field.type === 'yesno'"
                            :id="`${section.key}-${field.name}`"
                            :name="`${section.key}[${field.name}]`"
                            :class="selectClass"
                        >
                            <option
                                value="0"
                                :selected="!valueOf(section.key, field.name)"
                            >
                                No
                            </option>
                            <option
                                value="1"
                                :selected="!!valueOf(section.key, field.name)"
                            >
                                Yes
                            </option>
                        </select>

                        <div
                            v-else-if="field.type === 'checkboxes'"
                            class="flex flex-wrap gap-x-5 gap-y-2"
                        >
                            <label
                                v-for="option in optionSets[
                                    field.options ?? ''
                                ] ?? []"
                                :key="option.value"
                                class="flex items-center gap-2 text-sm text-slate-700"
                            >
                                <input
                                    type="checkbox"
                                    class="accent-red-700"
                                    :name="`${section.key}[${field.name}][]`"
                                    :value="option.value"
                                    :checked="
                                        listValue(
                                            section.key,
                                            field.name,
                                        ).includes(option.value)
                                    "
                                />
                                {{ option.label }}
                            </label>
                        </div>

                        <InputError
                            :message="errors[`${section.key}.${field.name}`]"
                        />
                    </div>
                </div>
            </section>

            <div class="flex items-center gap-3">
                <Button
                    type="submit"
                    :disabled="processing"
                    class="bg-red-700 text-white hover:bg-red-800"
                    data-test="save-enrollment-button"
                >
                    Save changes
                </Button>
                <Link
                    :href="index()"
                    class="text-sm text-slate-500 hover:text-slate-900"
                >
                    Cancel
                </Link>
            </div>
        </Form>

        <section
            class="space-y-3 rounded-xl border border-slate-200 bg-white p-5 shadow-sm"
        >
            <h2
                class="border-b border-slate-100 pb-3 text-lg font-semibold text-slate-900"
            >
                Recent changes
            </h2>
            <p v-if="history.length === 0" class="text-sm text-slate-500">
                No status or section changes have been recorded yet.
            </p>
            <ul v-else class="space-y-2 text-sm text-slate-700">
                <li v-for="entry in history" :key="entry.id">
                    <span>{{ entry.summary }}</span>
                    <span class="text-slate-500">
                        By {{ entry.who }} on {{ formatWhen(entry.when) }}
                    </span>
                </li>
            </ul>
        </section>
    </div>
</template>
