<script setup lang="ts">
import { Head, router, useHttp } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import SectioningController from '@/actions/App/Http/Controllers/Admin/SectioningController';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/admin/sectioning';

type StudentRow = {
    enrollment_id: number;
    full_name: string;
    lrn: string | null;
    verification: { value: string; label: string; tone: string };
    section_id: number | null;
};

type SectionOption = { id: number; name: string };
type GradeOption = { value: string; label: string };
type StatusOption = { value: string; label: string };

type BulkResult = {
    enrollment_id: number;
    ok: boolean;
    message: string | null;
};

type BulkResponse = {
    saved: number;
    failed: number;
    results: BulkResult[];
};

const props = defineProps<{
    schoolYear: string;
    schoolYears: string[];
    grade: string;
    status: string | null;
    grades: GradeOption[];
    statuses: StatusOption[];
    students: StudentRow[];
    sections: SectionOption[];
    gradeCounts: Record<string, number>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Sectioning',
                href: index(),
            },
        ],
    },
});

const selectClass =
    'h-9 rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 py-1 text-sm text-slate-700 dark:text-slate-300 shadow-sm outline-none transition focus:border-red-700 focus:ring-2 focus:ring-red-700/15';

const pending = ref<Record<number, number | null>>({});
const rowErrors = ref<Record<number, string>>({});
const search = ref('');

const pendingCount = computed(() => Object.keys(pending.value).length);

const visibleStudents = computed(() => {
    const term = search.value.trim().toLowerCase();

    if (term === '') {
        return props.students;
    }

    return props.students.filter(
        (student) =>
            student.full_name.toLowerCase().includes(term) ||
            (student.lrn ?? '').toLowerCase().includes(term),
    );
});

function go(changes: {
    school_year?: string;
    grade?: string;
    status?: string | null;
}): void {
    const query: Record<string, string> = {
        school_year: changes.school_year ?? props.schoolYear,
        grade: changes.grade ?? props.grade,
    };

    const status = changes.status === undefined ? props.status : changes.status;

    if (status) {
        query.status = status;
    }

    router.get(SectioningController.index.url(), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function onYearChange(event: Event): void {
    go({ school_year: (event.target as HTMLSelectElement).value });
}

function onStatusChange(event: Event): void {
    go({ status: (event.target as HTMLSelectElement).value || null });
}

function resetFilters(): void {
    search.value = '';
    go({ status: null });
}

function valueFor(student: StudentRow): string {
    const value =
        student.enrollment_id in pending.value
            ? pending.value[student.enrollment_id]
            : student.section_id;

    return value === null || value === undefined ? '' : String(value);
}

function onSectionChange(student: StudentRow, raw: string): void {
    const next = raw === '' ? null : Number(raw);

    delete rowErrors.value[student.enrollment_id];

    if (next === student.section_id) {
        delete pending.value[student.enrollment_id];

        return;
    }

    pending.value[student.enrollment_id] = next;
}

function discard(): void {
    pending.value = {};
    rowErrors.value = {};
}

function saveOne(student: StudentRow): void {
    const sectionId = pending.value[student.enrollment_id] ?? null;

    router.put(
        SectioningController.assign.url(student.enrollment_id),
        { section_id: sectionId },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                delete pending.value[student.enrollment_id];
                delete rowErrors.value[student.enrollment_id];
            },
            onError: (errors) => {
                rowErrors.value[student.enrollment_id] =
                    errors.section_id ?? 'Could not save this change.';
            },
        },
    );
}

const bulk = useHttp<
    { assignments: { enrollment_id: number; section_id: number | null }[] },
    BulkResponse
>({ assignments: [] });

async function saveAll(): Promise<void> {
    bulk.assignments = Object.entries(pending.value).map(
        ([enrollmentId, sectionId]) => ({
            enrollment_id: Number(enrollmentId),
            section_id: sectionId,
        }),
    );

    let response: BulkResponse | undefined;

    try {
        response = await bulk.submit(SectioningController.bulk());
    } catch {
        toast.error('Could not save the changes. Please try again.');

        return;
    }

    if (!response) {
        return;
    }

    for (const result of response.results) {
        if (result.ok) {
            delete pending.value[result.enrollment_id];
            delete rowErrors.value[result.enrollment_id];
        } else {
            rowErrors.value[result.enrollment_id] =
                result.message ?? 'Could not save this change.';
        }
    }

    if (response.failed === 0) {
        toast.success(`Saved ${response.saved} assignment(s).`);
    } else {
        toast.error(
            `Saved ${response.saved}, but ${response.failed} could not be saved. See the rows marked in red.`,
        );
    }

    router.reload({ only: ['students', 'gradeCounts'] });
}

function reviewStudent(
    student: StudentRow,
    status: 'VERIFIED' | 'REJECTED',
): void {
    const action = status === 'VERIFIED' ? 'verify' : 'reject';

    if (
        !window.confirm(
            `Are you sure you want to ${action} ${student.full_name}'s enrollment?`,
        )
    ) {
        return;
    }

    router.put(
        SectioningController.review.url(student.enrollment_id),
        { status },
        {
            preserveScroll: true,
            onSuccess: () => {
                router.reload({ only: ['students', 'gradeCounts'] });
            },
        },
    );
}
</script>

<template>
    <Head title="Sectioning" />

    <div
        class="min-h-full space-y-6 bg-slate-50 p-6 text-slate-900 sm:p-8 dark:bg-slate-950 dark:text-slate-100"
    >
        <!-- Page heading and filters -->
        <div
            class="flex flex-col gap-5 xl:flex-row xl:items-end xl:justify-between"
        >
            <div>
                <Heading
                    variant="small"
                    title="Sectioning"
                    description="Place students in a section of their own grade level. Nothing is saved until you save it."
                />
            </div>

            <div class="flex flex-wrap items-end gap-3">
                <div class="grid min-w-36 gap-1.5">
                    <Label
                        for="school_year"
                        class="text-slate-600 dark:text-slate-400"
                    >
                        School year
                    </Label>
                    <select
                        id="school_year"
                        :value="schoolYear"
                        :class="selectClass"
                        @change="onYearChange"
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

                <div class="grid min-w-36 gap-1.5">
                    <Label
                        for="status"
                        class="text-slate-600 dark:text-slate-400"
                    >
                        Status
                    </Label>
                    <select
                        id="status"
                        :value="status ?? ''"
                        :class="selectClass"
                        @change="onStatusChange"
                    >
                        <option value="">All students</option>
                        <option
                            v-for="option in statuses"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </option>
                    </select>
                </div>

                <div class="grid gap-1.5">
                    <Label
                        for="search"
                        class="text-slate-600 dark:text-slate-400"
                    >
                        Search
                    </Label>
                    <Input
                        id="search"
                        v-model="search"
                        type="search"
                        placeholder="Name or LRN"
                        class="w-52 border-slate-300 bg-white focus-visible:border-red-700 focus-visible:ring-red-700/15 dark:border-slate-600 dark:bg-slate-900"
                    />
                </div>

                <Button
                    type="button"
                    variant="outline"
                    class="border-slate-300 bg-white text-slate-700 hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    @click="resetFilters"
                >
                    Reset filters
                </Button>
            </div>
        </div>

        <!-- Grade tabs -->
        <div
            class="rounded-xl border border-slate-200 bg-white px-4 pt-3 shadow-sm dark:border-slate-700 dark:bg-slate-900"
        >
            <div class="flex flex-wrap gap-1">
                <button
                    v-for="option in grades"
                    :key="option.value"
                    type="button"
                    class="-mb-px border-b-2 px-4 py-3 text-sm font-medium transition"
                    :class="
                        option.value === grade
                            ? 'border-red-700 text-red-700 dark:text-red-400'
                            : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-800 dark:text-slate-400'
                    "
                    @click="go({ grade: option.value })"
                >
                    {{ option.label }}
                    <span
                        class="ml-1.5 rounded-full px-2 py-0.5 text-xs"
                        :class="
                            option.value === grade
                                ? 'bg-red-50 text-red-700 dark:bg-red-950/40 dark:text-red-400'
                                : 'bg-slate-100 text-slate-500 dark:bg-slate-900 dark:text-slate-400'
                        "
                    >
                        {{ gradeCounts[option.value] ?? 0 }}
                    </span>
                </button>
            </div>
        </div>

        <!-- No sections notice -->
        <div
            v-if="sections.length === 0"
            class="rounded-xl border border-dashed border-amber-300 bg-amber-50 p-4 text-sm text-amber-800 dark:bg-amber-950/40 dark:text-amber-300"
        >
            <div class="flex items-start gap-3">
                <span class="mt-0.5 font-semibold">Notice</span>
                <p>
                    There are no sections for this grade in
                    {{ schoolYear }} yet. Add them on the Sections page first.
                </p>
            </div>
        </div>

        <!-- Student table -->
        <div
            class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900"
        >
            <div
                class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4 dark:border-slate-800"
            >
                <div>
                    <h3
                        class="font-semibold text-slate-900 dark:text-slate-100"
                    >
                        Student assignments
                    </h3>
                    <p
                        class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"
                    >
                        Select a section for each student, then save your
                        changes.
                    </p>
                </div>

                <span
                    class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600 dark:bg-slate-900 dark:text-slate-400"
                >
                    {{ visibleStudents.length }} student(s)
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead
                        class="bg-red-50/70 text-left text-xs tracking-wide text-slate-600 uppercase dark:bg-red-950/40 dark:text-slate-400"
                    >
                        <tr>
                            <th class="px-5 py-3 font-semibold">Student</th>
                            <th class="px-5 py-3 font-semibold">LRN</th>
                            <th class="px-5 py-3 font-semibold">Status</th>
                            <th class="px-5 py-3 font-semibold">Section</th>
                            <th class="px-5 py-3 text-right font-semibold">
                                Save
                            </th>
                            <th class="px-5 py-3 text-right font-semibold">
                                Review
                            </th>
                        </tr>
                    </thead>

                    <tbody
                        class="divide-y divide-slate-100 dark:divide-slate-800"
                    >
                        <tr v-if="visibleStudents.length === 0">
                            <td
                                colspan="6"
                                class="px-5 py-10 text-center text-sm text-slate-500 dark:text-slate-400"
                            >
                                No students found for these filters.
                            </td>
                        </tr>

                        <tr
                            v-for="student in visibleStudents"
                            :key="student.enrollment_id"
                            class="align-top transition hover:bg-red-50/30 dark:hover:bg-red-950/30"
                            :class="
                                rowErrors[student.enrollment_id]
                                    ? 'bg-red-50 dark:bg-red-950/40'
                                    : ''
                            "
                        >
                            <td class="px-5 py-4">
                                <span
                                    class="font-medium text-slate-800 dark:text-slate-200"
                                >
                                    {{ student.full_name }}
                                </span>
                            </td>

                            <td
                                class="px-5 py-4 font-mono text-xs text-slate-600 dark:text-slate-400"
                            >
                                {{ student.lrn ?? '-' }}
                            </td>

                            <td class="px-5 py-4">
                                <Badge
                                    variant="outline"
                                    class="border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-300"
                                >
                                    {{ student.verification.label }}
                                </Badge>
                            </td>

                            <td class="min-w-48 px-5 py-4">
                                <select
                                    :value="valueFor(student)"
                                    :class="selectClass"
                                    :aria-label="`Section for ${student.full_name}`"
                                    @change="
                                        onSectionChange(
                                            student,
                                            ($event.target as HTMLSelectElement)
                                                .value,
                                        )
                                    "
                                >
                                    <option value="">Unsectioned</option>
                                    <option
                                        v-for="section in sections"
                                        :key="section.id"
                                        :value="String(section.id)"
                                    >
                                        {{ section.name }}
                                    </option>
                                </select>

                                <p
                                    v-if="rowErrors[student.enrollment_id]"
                                    class="mt-1.5 text-xs font-medium text-red-700 dark:text-red-400"
                                >
                                    {{ rowErrors[student.enrollment_id] }}
                                </p>
                            </td>

                            <td class="px-5 py-4 text-right">
                                <Button
                                    v-if="student.enrollment_id in pending"
                                    type="button"
                                    size="sm"
                                    class="bg-red-700 text-white hover:bg-red-800"
                                    @click="saveOne(student)"
                                >
                                    Save
                                </Button>
                            </td>

                            <td class="px-5 py-4 text-right">
                                <div
                                    v-if="
                                        student.verification.value ===
                                        'PROCESSING'
                                    "
                                    class="flex justify-end gap-2"
                                >
                                    <Button
                                        type="button"
                                        size="sm"
                                        class="bg-red-700 text-white hover:bg-red-800"
                                        @click="
                                            reviewStudent(student, 'VERIFIED')
                                        "
                                    >
                                        Verify
                                    </Button>

                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        class="border-red-200 bg-white text-red-700 hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-400 dark:hover:bg-red-950/40"
                                        @click="
                                            reviewStudent(student, 'REJECTED')
                                        "
                                    >
                                        Reject
                                    </Button>
                                </div>

                                <span
                                    v-else
                                    class="text-xs text-slate-400 dark:text-slate-500"
                                >
                                    Reviewed
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Sticky bulk action bar -->
        <div
            class="sticky bottom-4 z-10 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-lg dark:border-slate-700 dark:bg-slate-900"
        >
            <div>
                <p
                    class="text-sm font-semibold text-slate-800 dark:text-slate-200"
                >
                    {{ pendingCount }} unsaved change(s)
                </p>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                    Save all to apply your pending section assignments.
                </p>
            </div>

            <div class="flex gap-2">
                <Button
                    type="button"
                    variant="outline"
                    class="border-slate-300 bg-white text-slate-700 hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    :disabled="pendingCount === 0 || bulk.processing"
                    @click="discard"
                >
                    Discard
                </Button>

                <Button
                    type="button"
                    class="bg-red-700 text-white hover:bg-red-800"
                    :disabled="pendingCount === 0 || bulk.processing"
                    data-test="save-all-button"
                    @click="saveAll"
                >
                    Save all ({{ pendingCount }})
                </Button>
            </div>
        </div>
    </div>
</template>
