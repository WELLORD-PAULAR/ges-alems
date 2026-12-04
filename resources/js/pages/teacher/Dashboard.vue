<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';

type GradeOption = {
    value: string;
    label: string;
    sort_order: number;
};

type StudentRow = {
    id: number;
    grade: string | null;
    grade_label: string;
    grade_sort: number;
    section_name: string | null;
    student_name: string;
    status: string;
};

type StudentGroups = {
    verified: StudentRow[];
    pending: StudentRow[];
    rejected: StudentRow[];
};

type DashboardFilters = {
    grade: string;
    status: string;
};

const props = defineProps<{
    schoolYear: string;
    filters: DashboardFilters;
    grades: GradeOption[];
    groups: StudentGroups;
    counts: {
        verified: number;
        pending: number;
        rejected: number;
    };
}>();

function applyFilters(event: Event): void {
    const target = event.target as HTMLSelectElement;

    router.get(
        '/teacher/dashboard',
        {
            grade: target.name === 'grade' ? target.value : props.filters.grade,
            status:
                target.name === 'status' ? target.value : props.filters.status,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

function clearFilters(): void {
    router.get(
        '/teacher/dashboard',
        {
            grade: 'all',
            status: 'all',
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

const selectClass =
    'h-10 w-full rounded-md border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm text-slate-800 dark:text-slate-200 shadow-sm outline-none transition hover:border-slate-400 focus:border-red-700 focus:ring-2 focus:ring-red-700/15';

const optionClass =
    'bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-200';
</script>

<template>
    <Head title="Teacher Dashboard" />

    <div class="p-6">
        <div class="mb-6">
            <h1 class="text-2xl font-bold">Teacher Dashboard</h1>

            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                View students enrolled in your assigned sections.
            </p>
        </div>

        <div class="rounded-lg border p-6">
            <h2 class="text-lg font-semibold">Teacher Area</h2>

            <p class="mt-2 text-sm text-muted-foreground">
                Student verification and teacher features will be added in later
                slices.
            </p>
        </div>

        <!-- Student Overview -->
        <section class="space-y-4">
            <div>
                <h2
                    class="text-lg font-semibold text-slate-900 dark:text-slate-100"
                >
                    Student Overview
                </h2>

                <p class="text-sm text-slate-500 dark:text-slate-400">
                    Enrollment verification status for your assigned sections.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div
                    class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:shadow-md dark:border-slate-700 dark:bg-slate-900"
                >
                    <p
                        class="text-sm font-medium text-slate-500 dark:text-slate-400"
                    >
                        Verified
                    </p>

                    <p class="mt-2 text-3xl font-bold text-green-600">
                        {{ counts.verified }}
                    </p>
                </div>

                <div
                    class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:shadow-md dark:border-slate-700 dark:bg-slate-900"
                >
                    <p
                        class="text-sm font-medium text-slate-500 dark:text-slate-400"
                    >
                        Pending
                    </p>

                    <p class="mt-2 text-3xl font-bold text-yellow-600">
                        {{ counts.pending }}
                    </p>
                </div>

                <div
                    class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:shadow-md dark:border-slate-700 dark:bg-slate-900"
                >
                    <p
                        class="text-sm font-medium text-slate-500 dark:text-slate-400"
                    >
                        Rejected
                    </p>

                    <p class="mt-2 text-3xl font-bold text-red-600">
                        {{ counts.rejected }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Student Filters -->
        <section class="space-y-4">
            <div>
                <h2
                    class="text-lg font-semibold text-slate-900 dark:text-slate-100"
                >
                    Student Records
                </h2>

                <p class="text-sm text-slate-500 dark:text-slate-400">
                    Filter students by grade level and verification status.
                </p>
            </div>

            <div
                class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-end dark:border-slate-700 dark:bg-slate-900"
            >
                <div class="grid flex-1 gap-2">
                    <label
                        for="grade-filter"
                        class="text-sm font-medium text-slate-700 dark:text-slate-300"
                    >
                        Grade Level
                    </label>

                    <select
                        id="grade-filter"
                        name="grade"
                        :value="filters.grade"
                        :class="selectClass"
                        @change="applyFilters"
                    >
                        <option value="all" :class="optionClass">
                            All Grades
                        </option>

                        <option
                            v-for="grade in grades"
                            :key="grade.value"
                            :value="grade.value"
                            :class="optionClass"
                        >
                            {{ grade.label }}
                        </option>
                    </select>
                </div>

                <div class="grid flex-1 gap-2">
                    <label
                        for="status-filter"
                        class="text-sm font-medium text-slate-700 dark:text-slate-300"
                    >
                        Verification Status
                    </label>

                    <select
                        id="status-filter"
                        name="status"
                        :value="filters.status"
                        :class="selectClass"
                        @change="applyFilters"
                    >
                        <option value="all" :class="optionClass">
                            All Statuses
                        </option>

                        <option value="verified" :class="optionClass">
                            Verified
                        </option>

                        <option value="pending" :class="optionClass">
                            Pending
                        </option>

                        <option value="rejected" :class="optionClass">
                            Rejected
                        </option>
                    </select>
                </div>

                <button
                    type="button"
                    @click="clearFilters"
                    class="h-10 rounded-md border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition hover:border-red-300 hover:bg-red-50 hover:text-red-700 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-red-800 dark:hover:bg-red-950/40"
                >
                    Clear Filters
                </button>
            </div>
        </section>

        <!-- Student Groups -->
        <section class="space-y-4">
            <!-- Verified Students -->
            <div
                class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900"
            >
                <div
                    class="flex items-center justify-between border-b border-slate-100 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950"
                >
                    <div>
                        <h3
                            class="font-semibold text-green-700 dark:text-green-400"
                        >
                            Verified Students
                        </h3>

                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Students with verified enrollment records.
                        </p>
                    </div>

                    <span
                        class="rounded-full bg-green-100 px-3 py-1 text-sm font-semibold text-green-700 dark:bg-green-950/60 dark:text-green-400"
                    >
                        {{ groups.verified.length }}
                    </span>
                </div>

                <div
                    v-if="groups.verified.length"
                    class="divide-y divide-slate-100 dark:divide-slate-800"
                >
                    <div
                        v-for="student in groups.verified"
                        :key="student.id"
                        class="flex flex-col gap-3 p-4 transition hover:bg-slate-50 sm:flex-row sm:items-center sm:justify-between dark:hover:bg-slate-800"
                    >
                        <div>
                            <p
                                class="font-medium text-slate-800 dark:text-slate-200"
                            >
                                {{ student.student_name }}
                            </p>

                            <p
                                class="text-sm text-slate-500 dark:text-slate-400"
                            >
                                {{ student.grade_label }}
                                <span v-if="student.section_name">
                                    · {{ student.section_name }}
                                </span>
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="w-fit rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700 dark:bg-green-950/60 dark:text-green-400"
                            >
                                Verified
                            </span>

                            <button
                                type="button"
                                disabled
                                title="Available in a future update"
                                class="cursor-not-allowed rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-400 opacity-60 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-500"
                            >
                                View Enrollment
                            </button>

                            <button
                                type="button"
                                disabled
                                title="Available in Slice 11"
                                class="cursor-not-allowed rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-400 opacity-60 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-500"
                            >
                                Download PDF
                            </button>
                        </div>
                    </div>
                </div>

                <p
                    v-else
                    class="p-6 text-center text-sm text-slate-500 dark:text-slate-400"
                >
                    No verified students found.
                </p>
            </div>

            <!-- Pending Students -->
            <div
                class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900"
            >
                <div
                    class="flex items-center justify-between border-b border-slate-100 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950"
                >
                    <div>
                        <h3 class="font-semibold text-yellow-700">
                            Pending Students
                        </h3>

                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Students awaiting enrollment verification.
                        </p>
                    </div>

                    <span
                        class="rounded-full bg-yellow-100 px-3 py-1 text-sm font-semibold text-yellow-700"
                    >
                        {{ groups.pending.length }}
                    </span>
                </div>

                <div
                    v-if="groups.pending.length"
                    class="divide-y divide-slate-100 dark:divide-slate-800"
                >
                    <div
                        v-for="student in groups.pending"
                        :key="student.id"
                        class="flex flex-col gap-3 p-4 transition hover:bg-slate-50 sm:flex-row sm:items-center sm:justify-between dark:hover:bg-slate-800"
                    >
                        <div>
                            <p
                                class="font-medium text-slate-800 dark:text-slate-200"
                            >
                                {{ student.student_name }}
                            </p>

                            <p
                                class="text-sm text-slate-500 dark:text-slate-400"
                            >
                                {{ student.grade_label }}
                                <span v-if="student.section_name">
                                    · {{ student.section_name }}
                                </span>
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="w-fit rounded-full bg-yellow-100 px-3 py-1 text-xs font-semibold text-yellow-700"
                            >
                                Pending
                            </span>

                            <button
                                type="button"
                                disabled
                                title="Available in a future update"
                                class="cursor-not-allowed rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-400 opacity-60 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-500"
                            >
                                View Enrollment
                            </button>

                            <button
                                type="button"
                                disabled
                                title="Available in Slice 11"
                                class="cursor-not-allowed rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-400 opacity-60 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-500"
                            >
                                Download PDF
                            </button>
                        </div>
                    </div>
                </div>

                <p
                    v-else
                    class="p-6 text-center text-sm text-slate-500 dark:text-slate-400"
                >
                    No pending students found.
                </p>
            </div>

            <!-- Rejected Students -->
            <div
                class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900"
            >
                <div
                    class="flex items-center justify-between border-b border-slate-100 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950"
                >
                    <div>
                        <h3
                            class="font-semibold text-red-700 dark:text-red-400"
                        >
                            Rejected Students
                        </h3>

                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Students with rejected enrollment records.
                        </p>
                    </div>

                    <span
                        class="rounded-full bg-red-100 px-3 py-1 text-sm font-semibold text-red-700 dark:bg-red-950/60 dark:text-red-400"
                    >
                        {{ groups.rejected.length }}
                    </span>
                </div>

                <div
                    v-if="groups.rejected.length"
                    class="divide-y divide-slate-100 dark:divide-slate-800"
                >
                    <div
                        v-for="student in groups.rejected"
                        :key="student.id"
                        class="flex flex-col gap-3 p-4 transition hover:bg-slate-50 sm:flex-row sm:items-center sm:justify-between dark:hover:bg-slate-800"
                    >
                        <div>
                            <p
                                class="font-medium text-slate-800 dark:text-slate-200"
                            >
                                {{ student.student_name }}
                            </p>

                            <p
                                class="text-sm text-slate-500 dark:text-slate-400"
                            >
                                {{ student.grade_label }}
                                <span v-if="student.section_name">
                                    · {{ student.section_name }}
                                </span>
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="w-fit rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700 dark:bg-red-950/60 dark:text-red-400"
                            >
                                Rejected
                            </span>

                            <button
                                type="button"
                                disabled
                                title="Available in a future update"
                                class="cursor-not-allowed rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-400 opacity-60 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-500"
                            >
                                View Enrollment
                            </button>

                            <button
                                type="button"
                                disabled
                                title="Available in Slice 11"
                                class="cursor-not-allowed rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-400 opacity-60 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-500"
                            >
                                Download PDF
                            </button>
                        </div>
                    </div>
                </div>

                <p
                    v-else
                    class="p-6 text-center text-sm text-slate-500 dark:text-slate-400"
                >
                    No rejected students found.
                </p>
            </div>
        </section>
    </div>
</template>
