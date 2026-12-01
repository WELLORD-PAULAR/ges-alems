<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

type DashboardCounts = {
    total: number;
    pending: number;
    verified: number;
    rejected: number;
};

defineProps<{
    schoolYear: string;
    counts: DashboardCounts;
}>();

const modules = [
    {
        title: 'Masterlist',
        description:
            'View student records, customize CSV columns, and export enrollment data.',
        href: '/admin/masterlist',
    },
    {
        title: 'Subjects',
        description: 'Manage school subjects and offered terms.',
        href: '/admin/subjects',
    },
    {
        title: 'Teachers',
        description: 'Manage teacher accounts and information.',
        href: '/admin/teachers',
    },
    {
        title: 'Sections',
        description: 'Create and manage grade-level sections.',
        href: '/admin/sections',
    },
    {
        title: 'Sectioning',
        description: 'Assign enrolled students to sections.',
        href: '/admin/sectioning',
    },
    {
        title: 'Assignments',
        description: 'Manage teacher, subject, and section assignments.',
        href: '/admin/assignments',
    },
];
</script>

<template>
    <Head title="Admin Dashboard" />

    <div class="min-h-full space-y-8 bg-slate-50 p-6 text-slate-900 sm:p-8">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                Admin Dashboard
            </h1>

            <p class="mt-1 text-sm text-muted-foreground">
                Welcome to the GEMS-AMES Admin Dashboard.
            </p>

            <p class="mt-2 text-sm font-medium">
                School Year: {{ schoolYear }}
            </p>
        </div>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">
                    Enrollment Overview
                </h2>

                <p class="text-sm text-muted-foreground">
                    Current school year enrollment statistics.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div
                    class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:shadow-md"
                >
                    <p class="text-sm font-medium text-muted-foreground">
                        Total Enrollments
                    </p>

                    <p class="mt-2 text-3xl font-bold">
                        {{ counts.total }}
                    </p>
                </div>

                <div
                    class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:shadow-md"
                >
                    <p class="text-sm font-medium text-muted-foreground">
                        Pending
                    </p>

                    <p class="mt-2 text-3xl font-bold text-yellow-600">
                        {{ counts.pending }}
                    </p>
                </div>

                <div
                    class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:shadow-md"
                >
                    <p class="text-sm font-medium text-muted-foreground">
                        Verified
                    </p>

                    <p class="mt-2 text-3xl font-bold text-green-600">
                        {{ counts.verified }}
                    </p>
                </div>

                <div
                    class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:shadow-md"
                >
                    <p class="text-sm font-medium text-muted-foreground">
                        Rejected
                    </p>

                    <p class="mt-2 text-3xl font-bold text-red-600">
                        {{ counts.rejected }}
                    </p>
                </div>
            </div>

            <p class="text-xs text-muted-foreground">
                Note: Total enrollments may exceed the sum of the three status
                counts because withdrawn, transferred, and dropped enrollments
                are included in the total.
            </p>
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">
                    Administration Modules
                </h2>

                <p class="text-sm text-muted-foreground">
                    Select a module to manage school records.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <Link
                    v-for="module in modules"
                    :key="module.title"
                    :href="module.href"
                    class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-red-200 hover:bg-red-50/50 hover:shadow-md"
                >
                    <h3 class="font-semibold">
                        {{ module.title }}
                    </h3>

                    <p class="mt-2 text-sm text-muted-foreground">
                        {{ module.description }}
                    </p>

                    <p class="mt-4 text-sm font-medium text-red-600">
                        Open module ->
                    </p>
                </Link>
            </div>
        </section>
    </div>
</template>
