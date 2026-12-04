<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

type Column = {
    key: string;
    label: string;
};

type ColumnGroup = {
    key: string;
    label: string;
    columns: Column[];
};

type Section = {
    id: number;
    name: string;
    grade_level: string;
};

type BreakdownRow = {
    name: string;
    male: number;
    female: number;
    total: number;
};

type Summary = {
    total: number;
    fourPsBeneficiaries: number;
    indigenousGroups: BreakdownRow[];
    motherTongues: BreakdownRow[];
    religions: BreakdownRow[];
};

const props = defineProps<{
    schoolYear: string;
    schoolYears: string[];
    sectionId: number | null;
    sections: Section[];
    columnGroups: ColumnGroup[];
    defaultColumns: string[];
    summary: Summary;
}>();

const selectedSchoolYear = ref(props.schoolYear);
const selectedSectionId = ref(
    props.sectionId !== null ? String(props.sectionId) : '',
);
const selectedColumns = ref<string[]>([...props.defaultColumns]);

const isDownloading = ref(false);

const selectClass =
    'h-11 w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 text-sm text-slate-900 dark:text-slate-100 shadow-sm outline-none transition focus:border-red-700 focus:ring-2 focus:ring-red-700/20';

const allColumnKeys = computed(() =>
    props.columnGroups.flatMap((group) =>
        group.columns.map((column) => column.key),
    ),
);

const selectedCount = computed(() => selectedColumns.value.length);

const allSelected = computed(
    () =>
        allColumnKeys.value.length > 0 &&
        allColumnKeys.value.every((key) => selectedColumns.value.includes(key)),
);

const breakdownGroups = computed(() => [
    {
        key: 'indigenousGroups',
        title: 'Indigenous Groups',
        description: 'Student population by indigenous group',
        rows: props.summary.indigenousGroups,
    },
    {
        key: 'motherTongues',
        title: 'Mother Tongues',
        description: 'Student population by mother tongue',
        rows: props.summary.motherTongues,
    },
    {
        key: 'religions',
        title: 'Religions',
        description: 'Student population by religion',
        rows: props.summary.religions,
    },
]);

watch(
    () => props.schoolYear,
    (value) => {
        selectedSchoolYear.value = value;
    },
);

watch(
    () => props.sectionId,
    (value) => {
        selectedSectionId.value = value !== null ? String(value) : '';
    },
);

function isColumnSelected(key: string): boolean {
    return selectedColumns.value.includes(key);
}

function toggleColumn(key: string): void {
    if (isColumnSelected(key)) {
        selectedColumns.value = selectedColumns.value.filter(
            (item) => item !== key,
        );
        return;
    }

    selectedColumns.value = [...selectedColumns.value, key];
}

function toggleGroup(group: ColumnGroup): void {
    const keys = group.columns.map((column) => column.key);
    const groupIsSelected = keys.every((key) =>
        selectedColumns.value.includes(key),
    );

    if (groupIsSelected) {
        selectedColumns.value = selectedColumns.value.filter(
            (key) => !keys.includes(key),
        );
        return;
    }

    selectedColumns.value = [...new Set([...selectedColumns.value, ...keys])];
}

function toggleAllColumns(): void {
    selectedColumns.value = allSelected.value ? [] : [...allColumnKeys.value];
}

function resetColumns(): void {
    selectedColumns.value = [...props.defaultColumns];
}

function applyFilters(): void {
    router.get(
        '/admin/masterlist',
        {
            school_year: selectedSchoolYear.value,
            section_id: selectedSectionId.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

function downloadCsv(): void {
    if (selectedColumns.value.length === 0 || isDownloading.value) {
        return;
    }

    isDownloading.value = true;

    const params = new URLSearchParams();

    params.set('school_year', selectedSchoolYear.value);

    if (selectedSectionId.value) {
        params.set('section_id', selectedSectionId.value);
    }

    selectedColumns.value.forEach((column) => {
        params.append('columns[]', column);
    });

    window.location.href = `/admin/masterlist/download?${params.toString()}`;

    window.setTimeout(() => {
        isDownloading.value = false;
    }, 2000);
}
</script>

<template>
    <Head title="Masterlist Export" />

    <div
        class="min-h-screen space-y-6 bg-slate-50 p-4 text-slate-900 sm:p-6 lg:p-8 dark:bg-slate-950 dark:text-slate-100"
    >
        <!-- Page heading -->
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <div class="mb-2 flex items-center gap-2">
                    <span
                        class="rounded-full bg-red-100 px-3 py-1 text-xs font-bold tracking-wide text-red-700 uppercase dark:bg-red-950/60 dark:text-red-400"
                    >
                        GES-ALEMS
                    </span>
                    <span
                        class="text-xs font-medium text-slate-500 dark:text-slate-400"
                    >
                        Admin Module
                    </span>
                </div>

                <h1
                    class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-slate-100"
                >
                    Masterlist Export
                </h1>

                <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                    View enrollment summaries and export student records to CSV.
                </p>
            </div>

            <a
                href="/admin/dashboard"
                class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
            >
                Back to Dashboard
            </a>
        </div>

        <!-- Filters -->
        <section
            class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900"
        >
            <div class="mb-4">
                <h2
                    class="text-base font-bold text-slate-900 dark:text-slate-100"
                >
                    Masterlist Filters
                </h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Choose the school year and optionally narrow the records to
                    one section.
                </p>
            </div>

            <div class="grid gap-4 md:grid-cols-[1fr_1fr_auto] md:items-end">
                <div>
                    <label
                        for="school-year"
                        class="mb-2 block text-sm font-semibold text-slate-800 dark:text-slate-200"
                    >
                        School Year
                    </label>

                    <select
                        id="school-year"
                        v-model="selectedSchoolYear"
                        :class="selectClass"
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

                <div>
                    <label
                        for="section"
                        class="mb-2 block text-sm font-semibold text-slate-800 dark:text-slate-200"
                    >
                        Section
                    </label>

                    <select
                        id="section"
                        v-model="selectedSectionId"
                        :class="selectClass"
                    >
                        <option value="">All Sections</option>

                        <option
                            v-for="section in sections"
                            :key="section.id"
                            :value="String(section.id)"
                        >
                            {{ section.name }} ({{ section.grade_level }})
                        </option>
                    </select>
                </div>

                <button
                    type="button"
                    class="h-11 rounded-lg bg-red-700 px-6 text-sm font-bold text-white shadow-sm transition hover:bg-red-800 focus:ring-2 focus:ring-red-700 focus:ring-offset-2 focus:outline-none"
                    @click="applyFilters"
                >
                    Apply Filters
                </button>
            </div>
        </section>

        <!-- Summary cards -->
        <section>
            <div class="mb-3">
                <h2
                    class="text-base font-bold text-slate-900 dark:text-slate-100"
                >
                    Enrollment Summary
                </h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Summary for school year {{ schoolYear }}
                    <span v-if="sectionId !== null"> · Selected section </span>
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div
                    class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900"
                >
                    <div class="flex items-center justify-between">
                        <p
                            class="text-sm font-semibold text-slate-600 dark:text-slate-400"
                        >
                            Total Enrollments
                        </p>
                        <span
                            class="rounded-lg bg-red-50 p-2 text-red-700 dark:bg-red-950/40 dark:text-red-400"
                        >
                            <svg
                                class="h-5 w-5"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m16-13a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM22 21v-2a4 4 0 0 0-3-3.87"
                                />
                            </svg>
                        </span>
                    </div>

                    <p
                        class="mt-3 text-3xl font-bold text-slate-900 tabular-nums dark:text-slate-100"
                    >
                        {{ summary.total.toLocaleString() }}
                    </p>

                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Enrollments matching the selected filters
                    </p>
                </div>

                <div
                    class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900"
                >
                    <div class="flex items-center justify-between">
                        <p
                            class="text-sm font-semibold text-slate-600 dark:text-slate-400"
                        >
                            4Ps Beneficiaries
                        </p>
                        <span
                            class="rounded-lg bg-orange-50 p-2 text-orange-700"
                        >
                            <svg
                                class="h-5 w-5"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M12 3v18m9-9H3m15.36-6.36-12.72 12.72m0-12.72 12.72 12.72"
                                />
                            </svg>
                        </span>
                    </div>

                    <p
                        class="mt-3 text-3xl font-bold text-slate-900 tabular-nums dark:text-slate-100"
                    >
                        {{ summary.fourPsBeneficiaries.toLocaleString() }}
                    </p>

                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Records with a 4Ps household number
                    </p>
                </div>
            </div>
        </section>

        <!-- Demographic breakdowns -->
        <section class="space-y-4">
            <div>
                <h2
                    class="text-base font-bold text-slate-900 dark:text-slate-100"
                >
                    Student Demographic Breakdown
                </h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Male and female enrollment counts grouped by lookup
                    category.
                </p>
            </div>

            <div class="grid gap-4 xl:grid-cols-3">
                <div
                    v-for="group in breakdownGroups"
                    :key="group.key"
                    class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900"
                >
                    <div
                        class="border-b border-slate-200 px-5 py-4 dark:border-slate-700"
                    >
                        <h3
                            class="font-bold text-slate-900 dark:text-slate-100"
                        >
                            {{ group.title }}
                        </h3>
                        <p
                            class="mt-1 text-xs text-slate-500 dark:text-slate-400"
                        >
                            {{ group.description }}
                        </p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead
                                class="bg-slate-50 text-xs tracking-wide text-slate-600 uppercase dark:bg-slate-950 dark:text-slate-400"
                            >
                                <tr>
                                    <th class="px-4 py-3 font-bold">
                                        Category
                                    </th>
                                    <th class="px-3 py-3 text-right font-bold">
                                        Male
                                    </th>
                                    <th class="px-3 py-3 text-right font-bold">
                                        Female
                                    </th>
                                    <th class="px-4 py-3 text-right font-bold">
                                        Total
                                    </th>
                                </tr>
                            </thead>

                            <tbody
                                class="divide-y divide-slate-100 dark:divide-slate-800"
                            >
                                <tr
                                    v-for="row in group.rows"
                                    :key="row.name"
                                    class="transition hover:bg-slate-50 dark:hover:bg-slate-800"
                                >
                                    <td
                                        class="max-w-40 px-4 py-3 font-medium text-slate-800 dark:text-slate-200"
                                    >
                                        {{ row.name }}
                                    </td>
                                    <td
                                        class="px-3 py-3 text-right text-slate-700 tabular-nums dark:text-slate-300"
                                    >
                                        {{ row.male.toLocaleString() }}
                                    </td>
                                    <td
                                        class="px-3 py-3 text-right text-slate-700 tabular-nums dark:text-slate-300"
                                    >
                                        {{ row.female.toLocaleString() }}
                                    </td>
                                    <td
                                        class="px-4 py-3 text-right font-bold text-slate-900 tabular-nums dark:text-slate-100"
                                    >
                                        {{ row.total.toLocaleString() }}
                                    </td>
                                </tr>

                                <tr v-if="group.rows.length === 0">
                                    <td
                                        colspan="4"
                                        class="px-4 py-8 text-center text-sm text-slate-500 dark:text-slate-400"
                                    >
                                        No records found.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- Column picker -->
        <section
            class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 dark:border-slate-700 dark:bg-slate-900"
        >
            <div
                class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
            >
                <div>
                    <h2
                        class="text-base font-bold text-slate-900 dark:text-slate-100"
                    >
                        CSV Column Selection
                    </h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        Choose which student information should appear in the
                        exported file.
                    </p>
                </div>

                <span
                    class="inline-flex w-fit items-center rounded-full bg-red-50 px-3 py-1 text-xs font-bold text-red-700 dark:bg-red-950/40 dark:text-red-400"
                >
                    {{ selectedCount }} selected
                </span>
            </div>

            <div
                class="mt-5 flex flex-wrap items-center gap-3 border-b border-slate-200 pb-4 dark:border-slate-700"
            >
                <button
                    type="button"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    @click="toggleAllColumns"
                >
                    {{
                        allSelected ? 'Clear All Columns' : 'Select All Columns'
                    }}
                </button>

                <button
                    type="button"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                    @click="resetColumns"
                >
                    Restore Default Selection
                </button>
            </div>

            <div class="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <div
                    v-for="group in columnGroups"
                    :key="group.key"
                    class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-700 dark:bg-slate-900/70"
                >
                    <div class="mb-3 flex items-center justify-between gap-2">
                        <h3
                            class="text-sm font-bold text-slate-900 dark:text-slate-100"
                        >
                            {{ group.label }}
                        </h3>

                        <button
                            type="button"
                            class="text-xs font-semibold text-red-700 hover:text-red-900 dark:text-red-400"
                            @click="toggleGroup(group)"
                        >
                            {{
                                group.columns.every((column) =>
                                    selectedColumns.includes(column.key),
                                )
                                    ? 'Clear'
                                    : 'Select All'
                            }}
                        </button>
                    </div>

                    <div class="space-y-2">
                        <label
                            v-for="column in group.columns"
                            :key="column.key"
                            class="flex cursor-pointer items-start gap-2.5 rounded-lg px-2 py-1.5 transition hover:bg-white dark:hover:bg-slate-800"
                        >
                            <input
                                type="checkbox"
                                :checked="isColumnSelected(column.key)"
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-red-700 accent-red-700 focus:ring-red-700 dark:border-slate-600 dark:text-red-400"
                                @change="toggleColumn(column.key)"
                            />

                            <span
                                class="text-sm text-slate-700 dark:text-slate-300"
                            >
                                {{ column.label }}
                            </span>
                        </label>
                    </div>

                    <p
                        v-if="
                            group.key === 'medical' ||
                            group.key === 'special_needs'
                        "
                        class="mt-3 border-t border-slate-200 pt-3 text-xs leading-relaxed text-amber-700 dark:border-slate-700 dark:text-amber-400"
                    >
                        Optional sensitive information. Select only when needed.
                    </p>
                </div>
            </div>

            <div
                class="mt-6 flex flex-col gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:items-center sm:justify-between dark:border-slate-700"
            >
                <p
                    class="text-xs leading-relaxed text-slate-500 dark:text-slate-400"
                >
                    Only approved column keys are accepted by the server.
                    Medical and special-needs columns are excluded from the
                    default selection.
                </p>

                <button
                    type="button"
                    :disabled="selectedColumns.length === 0 || isDownloading"
                    class="inline-flex h-11 shrink-0 items-center justify-center gap-2 rounded-lg bg-red-700 px-6 text-sm font-bold text-white shadow-sm transition hover:bg-red-800 focus:ring-2 focus:ring-red-700 focus:ring-offset-2 focus:outline-none disabled:cursor-not-allowed disabled:bg-slate-400"
                    @click="downloadCsv"
                >
                    <svg
                        class="h-4 w-4"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M12 3v12m0 0 4-4m-4 4-4-4m-4 8v2h16v-2"
                        />
                    </svg>

                    {{ isDownloading ? 'Preparing CSV...' : 'Download CSV' }}
                </button>
            </div>

            <p
                v-if="selectedColumns.length === 0"
                class="mt-3 text-right text-xs font-medium text-red-700 dark:text-red-400"
            >
                Select at least one column before downloading.
            </p>
        </section>
    </div>
</template>
