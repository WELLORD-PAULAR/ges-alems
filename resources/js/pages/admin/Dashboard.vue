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

    <div class="p-6">
        <div class="mb-6">
            <h1 class="text-2xl font-bold">Admin Dashboard</h1>

            <p class="mt-1 text-sm text-muted-foreground">
                Welcome to the GEMS-AMES Admin Dashboard.
            </p>

            <p class="mt-2 text-sm font-medium">
                School Year: {{ schoolYear }}
            </p>
        </div>

        <div class="rounded-lg border p-6">
            <h2 class="text-lg font-semibold">Administration</h2>

            <p class="mt-2 text-sm text-muted-foreground">
                Admin-only dashboard. Modules will be added in later slices.
            </p>
        </div>

        <section class="space-y-4">
            <div>
                <h2
                    class="text-lg font-semibold text-slate-900 dark:text-slate-100"
                >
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
                    class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-red-200 hover:bg-red-50/50 hover:shadow-md dark:border-slate-700 dark:bg-slate-900 dark:hover:border-red-900 dark:hover:bg-red-950/40"
                >
                    <h3 class="font-semibold">
                        {{ module.title }}
                    </h3>

                    <p class="mt-2 text-sm text-muted-foreground">
                        {{ module.description }}
                    </p>

                    <p class="mt-4 text-sm font-medium">Open module ?</p>
                </Link>
            </div>
        </section>
    </div>
</template>
