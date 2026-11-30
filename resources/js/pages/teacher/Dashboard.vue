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
            grade:
                target.name === 'grade'
                    ? target.value
                    : props.filters.grade,
            status:
                target.name === 'status'
                    ? target.value
                    : props.filters.status,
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
</script>

<template>
    <Head title="Teacher Dashboard" />

    <div class="space-y-8 p-6">
        <!-- Dashboard Header -->
        <div>
            <h1 class="text-2xl font-bold tracking-tight">
                Teacher Dashboard
            </h1>

            <p class="mt-1 text-sm text-muted-foreground">
                View students enrolled in your assigned sections.
            </p>

            <p class="mt-2 text-sm font-medium">
                School Year: {{ schoolYear }}
            </p>
        </div>

        <!-- Student Overview -->
        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold">
                    Student Overview
                </h2>

                <p class="text-sm text-muted-foreground">
                    Enrollment verification status for your assigned sections.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-lg border bg-card p-5">
                    <p class="text-sm font-medium text-muted-foreground">
                        Verified
                    </p>

                    <p class="mt-2 text-3xl font-bold text-green-600">
                        {{ counts.verified }}
                    </p>
                </div>

                <div class="rounded-lg border bg-card p-5">
                    <p class="text-sm font-medium text-muted-foreground">
                        Pending
                    </p>

                    <p class="mt-2 text-3xl font-bold text-yellow-600">
                        {{ counts.pending }}
                    </p>
                </div>

                <div class="rounded-lg border bg-card p-5">
                    <p class="text-sm font-medium text-muted-foreground">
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
                <h2 class="text-lg font-semibold">
                    Student Records
                </h2>

                <p class="text-sm text-muted-foreground">
                    Filter students by grade level and verification status.
                </p>
            </div>

            <div class="flex flex-col gap-4 rounded-lg border bg-card p-4 sm:flex-row sm:items-end">
                <div class="grid flex-1 gap-2">
                    <label
                        for="grade-filter"
                        class="text-sm font-medium"
                    >
                        Grade Level
                    </label>

                    <select
                        id="grade-filter"
                        name="grade"
                        :value="filters.grade"
                        @change="applyFilters"
                        class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="all">
                            All Grades
                        </option>

                        <option
                            v-for="grade in grades"
                            :key="grade.value"
                            :value="grade.value"
                        >
                            {{ grade.label }}
                        </option>
                    </select>
                </div>

                <div class="grid flex-1 gap-2">
                    <label
                        for="status-filter"
                        class="text-sm font-medium"
                    >
                        Verification Status
                    </label>

                    <select
                        id="status-filter"
                        name="status"
                        :value="filters.status"
                        @change="applyFilters"
                        class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="all">
                            All Statuses
                        </option>

                        <option value="verified">
                            Verified
                        </option>

                        <option value="pending">
                            Pending
                        </option>

                        <option value="rejected">
                            Rejected
                        </option>
                    </select>
                </div>

                <button
                    type="button"
                    @click="clearFilters"
                    class="h-10 rounded-md border px-4 text-sm font-medium transition-colors hover:bg-accent"
                >
                    Clear Filters
                </button>
            </div>
        </section>

        <!-- Student Groups -->
        <section class="space-y-4">

            <!-- Verified Students -->
            <div class="overflow-hidden rounded-lg border">
                <div class="flex items-center justify-between border-b bg-muted/40 p-4">
                    <div>
                        <h3 class="font-semibold text-green-700">
                            Verified Students
                        </h3>

                        <p class="text-xs text-muted-foreground">
                            Students with verified enrollment records.
                        </p>
                    </div>

                    <span class="rounded-full bg-green-100 px-3 py-1 text-sm font-semibold text-green-700">
                        {{ groups.verified.length }}
                    </span>
                </div>

                <div v-if="groups.verified.length" class="divide-y">
                    <div
                        v-for="student in groups.verified"
                        :key="student.id"
                        class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div>
                            <p class="font-medium">
                                {{ student.student_name }}
                            </p>

                            <p class="text-sm text-muted-foreground">
                                {{ student.grade_label }}
                                <span v-if="student.section_name">
                                    · {{ student.section_name }}
                                </span>
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <span class="w-fit rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                Verified
                            </span>

                            <button
                                type="button"
                                disabled
                                title="Available in a future update"
                                class="rounded-md border px-3 py-2 text-xs font-medium text-muted-foreground opacity-60 cursor-not-allowed"
                            >
                                View Enrollment
                            </button>

                            <button
                                type="button"
                                disabled
                                title="Available in Slice 11"
                                class="rounded-md border px-3 py-2 text-xs font-medium text-muted-foreground opacity-60 cursor-not-allowed"
                            >
                                Download PDF
                            </button>
                        </div>
                    </div>
                </div>

                <p
                    v-else
                    class="p-6 text-center text-sm text-muted-foreground"
                >
                    No verified students found.
                </p>
            </div>

            <!-- Pending Students -->
            <div class="overflow-hidden rounded-lg border">
                <div class="flex items-center justify-between border-b bg-muted/40 p-4">
                    <div>
                        <h3 class="font-semibold text-yellow-700">
                            Pending Students
                        </h3>

                        <p class="text-xs text-muted-foreground">
                            Students awaiting enrollment verification.
                        </p>
                    </div>

                    <span class="rounded-full bg-yellow-100 px-3 py-1 text-sm font-semibold text-yellow-700">
                        {{ groups.pending.length }}
                    </span>
                </div>

                <div v-if="groups.pending.length" class="divide-y">
                    <div
                        v-for="student in groups.pending"
                        :key="student.id"
                        class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div>
                            <p class="font-medium">
                                {{ student.student_name }}
                            </p>

                            <p class="text-sm text-muted-foreground">
                                {{ student.grade_label }}
                                <span v-if="student.section_name">
                                    · {{ student.section_name }}
                                </span>
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <span class="w-fit rounded-full bg-yellow-100 px-3 py-1 text-xs font-semibold text-yellow-700">
                                Pending
                            </span>

                            <button
                                type="button"
                                disabled
                                title="Available in a future update"
                                class="rounded-md border px-3 py-2 text-xs font-medium text-muted-foreground opacity-60 cursor-not-allowed"
                            >
                                View Enrollment
                            </button>

                            <button
                                type="button"
                                disabled
                                title="Available in Slice 11"
                                class="rounded-md border px-3 py-2 text-xs font-medium text-muted-foreground opacity-60 cursor-not-allowed"
                            >
                                Download PDF
                            </button>
                        </div>
                    </div>
                </div>

                <p
                    v-else
                    class="p-6 text-center text-sm text-muted-foreground"
                >
                    No pending students found.
                </p>
            </div>

            <!-- Rejected Students -->
            <div class="overflow-hidden rounded-lg border">
                <div class="flex items-center justify-between border-b bg-muted/40 p-4">
                    <div>
                        <h3 class="font-semibold text-red-700">
                            Rejected Students
                        </h3>

                        <p class="text-xs text-muted-foreground">
                            Students with rejected enrollment records.
                        </p>
                    </div>

                    <span class="rounded-full bg-red-100 px-3 py-1 text-sm font-semibold text-red-700">
                        {{ groups.rejected.length }}
                    </span>
                </div>

                <div v-if="groups.rejected.length" class="divide-y">
                    <div
                        v-for="student in groups.rejected"
                        :key="student.id"
                        class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div>
                            <p class="font-medium">
                                {{ student.student_name }}
                            </p>

                            <p class="text-sm text-muted-foreground">
                                {{ student.grade_label }}
                                <span v-if="student.section_name">
                                    · {{ student.section_name }}
                                </span>
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <span class="w-fit rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                                Rejected
                            </span>

                            <button
                                type="button"
                                disabled
                                title="Available in a future update"
                                class="rounded-md border px-3 py-2 text-xs font-medium text-muted-foreground opacity-60 cursor-not-allowed"
                            >
                                View Enrollment
                            </button>

                            <button
                                type="button"
                                disabled
                                title="Available in Slice 11"
                                class="rounded-md border px-3 py-2 text-xs font-medium text-muted-foreground opacity-60 cursor-not-allowed"
                            >
                                Download PDF
                            </button>
                        </div>
                    </div>
                </div>

                <p
                    v-else
                    class="p-6 text-center text-sm text-muted-foreground"
                >
                    No rejected students found.
                </p>
            </div>
        </section>
    </div>
</template>
