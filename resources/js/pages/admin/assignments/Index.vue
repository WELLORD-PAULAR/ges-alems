<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AssignmentController from '@/actions/App/Http/Controllers/Admin/AssignmentController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/admin/assignments';

type AssignmentRow = {
    id: number;
    teacher_id: number;
    subject_id: number;
    section_id: number;
    teacher_name: string;
    subject_code: string;
    subject_name: string;
    section_name: string;
    grade_label: string;
    school_year: string;
    term: number;
    term_label: string;
};

type Filters = {
    school_year: string;
    term: number | null;
    teacher_id: number | null;
    section_id: number | null;
    subject_id: number | null;
};

type TermOption = { value: number; label: string };
type TeacherOption = { id: number; full_name: string };
type SubjectOption = {
    id: number;
    code: string;
    name: string;
    offered_term: number | null;
};
type SectionOption = {
    id: number;
    name: string;
    grade_level: string;
    grade_label: string;
    school_year: string;
};

const props = defineProps<{
    assignments: AssignmentRow[];
    filters: Filters;
    schoolYears: string[];
    terms: TermOption[];
    teachers: TeacherOption[];
    subjects: SubjectOption[];
    sections: SectionOption[];
    teacherTotal: number | null;
    sectionTotal: number | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Assignments',
                href: index(),
            },
        ],
    },
});

const selectClass =
    'h-10 w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 py-2 text-sm text-slate-900 dark:text-slate-100 shadow-sm outline-none transition focus:border-red-700 focus:ring-2 focus:ring-red-700/20';

const editing = ref<AssignmentRow | null>(null);
const formKey = ref(0);
// The form's year and term decide which sections and subjects it offers.
const formYear = ref(props.filters.school_year);
const formTerm = ref('');

const formSections = computed(() =>
    props.sections.filter((section) => section.school_year === formYear.value),
);

const formSubjects = computed(() =>
    props.subjects.filter(
        (subject) =>
            formTerm.value === '' ||
            subject.offered_term === null ||
            String(subject.offered_term) === formTerm.value,
    ),
);

const filterSections = computed(() =>
    props.sections.filter(
        (section) => section.school_year === props.filters.school_year,
    ),
);

function startEdit(row: AssignmentRow): void {
    editing.value = row;
    formYear.value = row.school_year;
    formTerm.value = String(row.term);
}

function resetForm(): void {
    editing.value = null;
    formYear.value = props.filters.school_year;
    formTerm.value = '';
    formKey.value++;
}

function applyFilters(changes: Partial<Record<keyof Filters, string>>): void {
    const merged: Record<string, string> = {
        school_year: props.filters.school_year,
    };

    for (const key of [
        'term',
        'teacher_id',
        'section_id',
        'subject_id',
    ] as const) {
        const current = props.filters[key];

        if (current !== null) {
            merged[key] = String(current);
        }
    }

    // Sections belong to one school year, so a new year clears that filter.
    if (changes.school_year !== undefined) {
        delete merged.section_id;
    }

    for (const [key, value] of Object.entries(changes)) {
        if (value === undefined || value === '') {
            delete merged[key];
        } else {
            merged[key] = value;
        }
    }

    router.get(AssignmentController.index.url(), merged, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function onFilter(key: keyof Filters, event: Event): void {
    applyFilters({ [key]: (event.target as HTMLSelectElement).value });
}

function clearFilters(): void {
    router.get(
        AssignmentController.index.url(),
        { school_year: props.filters.school_year },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function remove(row: AssignmentRow): void {
    if (
        !window.confirm(
            `Delete ${row.teacher_name}'s ${row.subject_name} assignment for ${row.section_name}?`,
        )
    ) {
        return;
    }

    router.delete(AssignmentController.destroy.url(row.id), {
        preserveScroll: true,
    });
}

function removeForTeacher(): void {
    const teacher = props.teachers.find(
        (option) => option.id === props.filters.teacher_id,
    );

    if (!teacher || props.filters.teacher_id === null) {
        return;
    }

    if (
        !window.confirm(
            `Delete all ${props.teacherTotal ?? 0} assignment(s) of ${teacher.full_name} in ${props.filters.school_year}? Other school years are not affected.`,
        )
    ) {
        return;
    }

    router.delete(
        AssignmentController.destroyForTeacher.url(props.filters.teacher_id, {
            query: { school_year: props.filters.school_year },
        }),
        { preserveScroll: true },
    );
}

function removeForSection(): void {
    const section = props.sections.find(
        (option) => option.id === props.filters.section_id,
    );

    if (!section || props.filters.section_id === null) {
        return;
    }

    if (
        !window.confirm(
            `Delete all ${props.sectionTotal ?? 0} assignment(s) of ${section.name} (${section.school_year})?`,
        )
    ) {
        return;
    }

    router.delete(
        AssignmentController.destroyForSection.url(props.filters.section_id),
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head title="Assignments" />

    <div
        class="min-h-full space-y-6 bg-slate-50 p-6 text-slate-900 sm:p-8 dark:bg-slate-950 dark:text-slate-100"
    >
        <div>
            <h1
                class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-100"
            >
                Assignment Management
            </h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Assign teachers to subjects and sections for each school year
                and term.
            </p>
        </div>

        <div class="grid gap-6 lg:grid-cols-[24rem_1fr]">
            <section
                class="h-fit space-y-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900"
            >
                <div
                    class="border-b border-slate-100 pb-4 dark:border-slate-800"
                >
                    <Heading
                        variant="small"
                        :title="editing ? 'Edit assignment' : 'Add assignment'"
                        :description="
                            editing
                                ? 'Changing an assignment replaces all of its details.'
                                : 'A teacher teaches one subject to one section in one term.'
                        "
                    />
                </div>

                <Form
                    :key="`${editing ? `edit-${editing.id}` : 'create'}-${formKey}`"
                    v-bind="
                        editing
                            ? AssignmentController.update.form(editing.id)
                            : AssignmentController.store.form()
                    "
                    :options="{ preserveScroll: true }"
                    class="space-y-4"
                    v-slot="{ errors, processing }"
                    @success="resetForm"
                >
                    <InputError :message="errors.assignment" />

                    <div class="grid gap-2">
                        <Label
                            for="teacher_id"
                            class="text-slate-700 dark:text-slate-300"
                        >
                            Teacher
                        </Label>
                        <select
                            id="teacher_id"
                            name="teacher_id"
                            required
                            :class="selectClass"
                        >
                            <option value="">Select a teacher</option>
                            <option
                                v-for="teacher in teachers"
                                :key="teacher.id"
                                :value="teacher.id"
                                :selected="editing?.teacher_id === teacher.id"
                            >
                                {{ teacher.full_name }}
                            </option>
                        </select>
                        <InputError :message="errors.teacher_id" />
                    </div>

                    <div class="grid gap-2">
                        <Label
                            for="school_year"
                            class="text-slate-700 dark:text-slate-300"
                        >
                            School year
                        </Label>
                        <select
                            id="school_year"
                            name="school_year"
                            required
                            :class="selectClass"
                            @change="
                                formYear = ($event.target as HTMLSelectElement)
                                    .value
                            "
                        >
                            <option
                                v-for="year in schoolYears"
                                :key="year"
                                :value="year"
                                :selected="year === formYear"
                            >
                                {{ year }}
                            </option>
                        </select>
                        <InputError :message="errors.school_year" />
                    </div>

                    <div class="grid gap-2">
                        <Label
                            for="term"
                            class="text-slate-700 dark:text-slate-300"
                        >
                            Term
                        </Label>
                        <select
                            id="term"
                            name="term"
                            required
                            :class="selectClass"
                            @change="
                                formTerm = ($event.target as HTMLSelectElement)
                                    .value
                            "
                        >
                            <option value="" :selected="formTerm === ''">
                                Select a term
                            </option>
                            <option
                                v-for="term in terms"
                                :key="term.value"
                                :value="term.value"
                                :selected="String(term.value) === formTerm"
                            >
                                {{ term.label }}
                            </option>
                        </select>
                        <InputError :message="errors.term" />
                    </div>

                    <div class="grid gap-2">
                        <Label
                            for="section_id"
                            class="text-slate-700 dark:text-slate-300"
                        >
                            Section
                        </Label>
                        <select
                            id="section_id"
                            name="section_id"
                            required
                            :class="selectClass"
                        >
                            <option value="">Select a section</option>
                            <option
                                v-for="section in formSections"
                                :key="section.id"
                                :value="section.id"
                                :selected="editing?.section_id === section.id"
                            >
                                {{ section.name }} ({{ section.grade_label }})
                            </option>
                        </select>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Only sections of {{ formYear }} are listed.
                        </p>
                        <InputError :message="errors.section_id" />
                    </div>

                    <div class="grid gap-2">
                        <Label
                            for="subject_id"
                            class="text-slate-700 dark:text-slate-300"
                        >
                            Subject
                        </Label>
                        <select
                            id="subject_id"
                            name="subject_id"
                            required
                            :class="selectClass"
                        >
                            <option value="">Select a subject</option>
                            <option
                                v-for="subject in formSubjects"
                                :key="subject.id"
                                :value="subject.id"
                                :selected="editing?.subject_id === subject.id"
                            >
                                {{ subject.code }} - {{ subject.name }}
                            </option>
                        </select>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Pick a term first to see only the subjects offered
                            in it.
                        </p>
                        <InputError :message="errors.subject_id" />
                    </div>

                    <div
                        class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4 dark:border-slate-800"
                    >
                        <Button
                            type="submit"
                            :disabled="processing"
                            data-test="save-assignment-button"
                            class="bg-red-700 text-white hover:bg-red-800"
                        >
                            {{
                                editing ? 'Update assignment' : 'Add assignment'
                            }}
                        </Button>
                        <Button
                            v-if="editing"
                            type="button"
                            variant="outline"
                            class="border-slate-300 text-slate-700 hover:bg-slate-100 dark:border-slate-600 dark:text-slate-300 dark:hover:bg-slate-800"
                            @click="resetForm"
                        >
                            Cancel
                        </Button>
                    </div>
                </Form>
            </section>

            <section class="min-w-0 space-y-5">
                <div
                    class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900"
                >
                    <div
                        class="border-b border-slate-100 pb-4 dark:border-slate-800"
                    >
                        <Heading
                            variant="small"
                            :title="`Assignments for ${filters.school_year}`"
                            description="Narrow the list, or pick a teacher or section to delete all of theirs at once."
                        />
                    </div>

                    <div class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        <div class="grid gap-1.5">
                            <Label
                                for="f_year"
                                class="text-xs font-medium text-slate-600 dark:text-slate-400"
                            >
                                School year
                            </Label>
                            <select
                                id="f_year"
                                :value="filters.school_year"
                                :class="selectClass"
                                @change="onFilter('school_year', $event)"
                            >
                                <option
                                    v-for="year in schoolYears"
                                    :key="year"
                                    :value="year"
                                >
                                    {{ year }}
                                </option>
                            </select>
                        </div>

                        <div class="grid gap-1.5">
                            <Label
                                for="f_term"
                                class="text-xs font-medium text-slate-600 dark:text-slate-400"
                            >
                                Term
                            </Label>
                            <select
                                id="f_term"
                                :value="
                                    filters.term === null
                                        ? ''
                                        : String(filters.term)
                                "
                                :class="selectClass"
                                @change="onFilter('term', $event)"
                            >
                                <option value="">All terms</option>
                                <option
                                    v-for="term in terms"
                                    :key="term.value"
                                    :value="String(term.value)"
                                >
                                    {{ term.label }}
                                </option>
                            </select>
                        </div>

                        <div class="grid gap-1.5">
                            <Label
                                for="f_teacher"
                                class="text-xs font-medium text-slate-600 dark:text-slate-400"
                            >
                                Teacher
                            </Label>
                            <select
                                id="f_teacher"
                                :value="
                                    filters.teacher_id === null
                                        ? ''
                                        : String(filters.teacher_id)
                                "
                                :class="selectClass"
                                @change="onFilter('teacher_id', $event)"
                            >
                                <option value="">All teachers</option>
                                <option
                                    v-for="teacher in teachers"
                                    :key="teacher.id"
                                    :value="String(teacher.id)"
                                >
                                    {{ teacher.full_name }}
                                </option>
                            </select>
                        </div>

                        <div class="grid gap-1.5">
                            <Label
                                for="f_section"
                                class="text-xs font-medium text-slate-600 dark:text-slate-400"
                            >
                                Section
                            </Label>
                            <select
                                id="f_section"
                                :value="
                                    filters.section_id === null
                                        ? ''
                                        : String(filters.section_id)
                                "
                                :class="selectClass"
                                @change="onFilter('section_id', $event)"
                            >
                                <option value="">All sections</option>
                                <option
                                    v-for="section in filterSections"
                                    :key="section.id"
                                    :value="String(section.id)"
                                >
                                    {{ section.name }} ({{
                                        section.grade_label
                                    }})
                                </option>
                            </select>
                        </div>

                        <div class="grid gap-1.5">
                            <Label
                                for="f_subject"
                                class="text-xs font-medium text-slate-600 dark:text-slate-400"
                            >
                                Subject
                            </Label>
                            <select
                                id="f_subject"
                                :value="
                                    filters.subject_id === null
                                        ? ''
                                        : String(filters.subject_id)
                                "
                                :class="selectClass"
                                @change="onFilter('subject_id', $event)"
                            >
                                <option value="">All subjects</option>
                                <option
                                    v-for="subject in subjects"
                                    :key="subject.id"
                                    :value="String(subject.id)"
                                >
                                    {{ subject.code }} - {{ subject.name }}
                                </option>
                            </select>
                        </div>

                        <div class="flex items-end">
                            <Button
                                type="button"
                                variant="outline"
                                class="w-full border-slate-300 text-slate-700 hover:bg-slate-100 sm:w-auto dark:border-slate-600 dark:text-slate-300 dark:hover:bg-slate-800"
                                @click="clearFilters"
                            >
                                Reset filters
                            </Button>
                        </div>
                    </div>
                </div>

                <div
                    v-if="teacherTotal !== null || sectionTotal !== null"
                    class="rounded-xl border border-red-100 bg-white p-4 shadow-sm dark:bg-slate-900"
                >
                    <div class="mb-3">
                        <h3
                            class="text-sm font-semibold text-slate-900 dark:text-slate-100"
                        >
                            Bulk assignment actions
                        </h3>
                        <p
                            class="mt-1 text-xs text-slate-500 dark:text-slate-400"
                        >
                            These actions permanently delete multiple
                            assignments.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <Button
                            v-if="teacherTotal !== null"
                            type="button"
                            size="sm"
                            variant="destructive"
                            class="bg-red-600 text-white hover:bg-red-700 focus-visible:ring-red-600 disabled:bg-red-300 disabled:text-white"
                            :disabled="teacherTotal === 0"
                            @click="removeForTeacher"
                        >
                            Delete this teacher's
                            {{ teacherTotal }} assignment(s) in
                            {{ filters.school_year }}
                        </Button>
                        <Button
                            v-if="sectionTotal !== null"
                            type="button"
                            size="sm"
                            variant="destructive"
                            class="bg-red-600 text-white hover:bg-red-700 focus-visible:ring-red-600 disabled:bg-red-300 disabled:text-white"
                            :disabled="sectionTotal === 0"
                            @click="removeForSection"
                        >
                            Delete this section's
                            {{ sectionTotal }} assignment(s)
                        </Button>
                    </div>
                </div>

                <div
                    class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900"
                >
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <div>
                            <h3
                                class="text-base font-semibold text-slate-900 dark:text-slate-100"
                            >
                                Assignment records
                            </h3>
                            <p
                                class="mt-1 text-xs text-slate-500 dark:text-slate-400"
                            >
                                Showing assignments matching the selected
                                filters.
                            </p>
                        </div>
                        <Badge
                            variant="secondary"
                            class="border border-red-100 bg-red-50 text-red-800 dark:bg-red-950/40 dark:text-red-300"
                        >
                            {{ assignments.length }} records
                        </Badge>
                    </div>

                    <div
                        class="overflow-x-auto rounded-lg border border-slate-200 dark:border-slate-700"
                    >
                        <table class="w-full text-sm">
                            <thead
                                class="bg-red-50/70 text-left text-xs tracking-wide text-slate-600 uppercase dark:bg-red-950/40 dark:text-slate-400"
                            >
                                <tr>
                                    <th class="px-4 py-3 font-semibold">
                                        Term
                                    </th>
                                    <th class="px-4 py-3 font-semibold">
                                        Section
                                    </th>
                                    <th class="px-4 py-3 font-semibold">
                                        Subject
                                    </th>
                                    <th class="px-4 py-3 font-semibold">
                                        Teacher
                                    </th>
                                    <th
                                        class="px-4 py-3 text-right font-semibold"
                                    >
                                        Actions
                                    </th>
                                </tr>
                            </thead>

                            <tbody
                                class="divide-y divide-slate-100 dark:divide-slate-800"
                            >
                                <tr v-if="assignments.length === 0">
                                    <td
                                        colspan="5"
                                        class="px-4 py-10 text-center text-slate-500 dark:text-slate-400"
                                    >
                                        <div
                                            class="font-medium text-slate-700 dark:text-slate-300"
                                        >
                                            No assignments found
                                        </div>
                                        <p class="mt-1 text-xs">
                                            No assignments match these filters.
                                        </p>
                                    </td>
                                </tr>

                                <tr
                                    v-for="row in assignments"
                                    :key="row.id"
                                    class="transition-colors hover:bg-red-50/30 dark:hover:bg-red-950/30"
                                >
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <Badge
                                            variant="secondary"
                                            class="bg-red-50 text-red-800 dark:bg-red-950/40 dark:text-red-300"
                                        >
                                            {{ row.term_label }}
                                        </Badge>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div
                                            class="font-medium text-slate-900 dark:text-slate-100"
                                        >
                                            {{ row.section_name }}
                                        </div>
                                        <span
                                            class="text-xs text-slate-500 dark:text-slate-400"
                                        >
                                            {{ row.grade_label }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div
                                            class="font-medium text-slate-900 dark:text-slate-100"
                                        >
                                            {{ row.subject_name }}
                                        </div>
                                        <span
                                            class="font-mono text-xs text-slate-500 dark:text-slate-400"
                                        >
                                            {{ row.subject_code }}
                                        </span>
                                    </td>
                                    <td
                                        class="px-4 py-3 whitespace-nowrap text-slate-700 dark:text-slate-300"
                                    >
                                        {{ row.teacher_name }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div class="flex justify-end gap-2">
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="default"
                                                class="bg-blue-600 text-white hover:bg-blue-700 focus-visible:ring-blue-600"
                                                @click="startEdit(row)"
                                            >
                                                Edit
                                            </Button>
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="destructive"
                                                class="bg-red-600 text-white hover:bg-red-700 focus-visible:ring-red-600 disabled:bg-red-300 disabled:text-white"
                                                @click="remove(row)"
                                            >
                                                Delete
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>
    </div>
</template>
