<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import VerificationController from '@/actions/App/Http/Controllers/VerificationController';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/verification';

type StatusInfo = { value: string; label: string; tone: string };
type StatusTab = StatusInfo & { count: number };

type Row = {
    id: number;
    name: string;
    lrn: string | null;
    sex: string | null;
    birth_date: string | null;
    grade_label: string;
    school_year: string;
    section: string | null;
    status: StatusInfo;
};

type Filters = {
    status: string | null;
    grade: string | null;
    school_year: string | null;
    sex: string | null;
    q: string;
    sort: string;
    dir: 'asc' | 'desc';
};

type Option = { value: string; label: string };

const props = defineProps<{
    enrollments: Row[];
    pagination: {
        page: number;
        last_page: number;
        total: number;
        from: number | null;
        to: number | null;
    };
    filters: Filters;
    statuses: StatusTab[];
    total: number;
    grades: Option[];
    sexes: Option[];
    schoolYears: string[];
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
    'h-9 rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30';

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

const search = ref(props.filters.q);

const columns: { key: string; label: string }[] = [
    { key: 'name', label: 'Name' },
    { key: 'lrn', label: 'LRN' },
    { key: 'sex', label: 'Sex' },
    { key: 'birth_date', label: 'Birth date' },
    { key: 'grade', label: 'Grade' },
    { key: 'school_year', label: 'School year' },
    { key: 'status', label: 'Status' },
];

/**
 * Visit the list with some filters changed. Any change goes back to page 1,
 * unless a page is given.
 */
function go(changes: Record<string, string | null | undefined>): void {
    const merged: Record<string, string | null | undefined> = {
        status: props.filters.status,
        grade: props.filters.grade,
        school_year: props.filters.school_year,
        sex: props.filters.sex,
        q: props.filters.q,
        sort: props.filters.sort,
        dir: props.filters.dir,
        ...changes,
    };

    const query: Record<string, string> = {};

    for (const [key, value] of Object.entries(merged)) {
        if (value !== null && value !== undefined && value !== '') {
            query[key] = value;
        }
    }

    router.get(VerificationController.index.url(), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function onSelect(key: string, event: Event): void {
    go({ [key]: (event.target as HTMLSelectElement).value });
}

function sortBy(key: string): void {
    const sameColumn = props.filters.sort === key;

    go({
        sort: key,
        dir: sameColumn && props.filters.dir === 'asc' ? 'desc' : 'asc',
    });
}

function reset(): void {
    search.value = '';
    router.get(
        VerificationController.index.url(),
        {},
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function arrow(key: string): string {
    if (props.filters.sort !== key) {
        return '';
    }

    return props.filters.dir === 'asc' ? ' ▲' : ' ▼';
}
</script>

<template>
    <Head title="Verification" />

    <div class="space-y-6 p-6">
        <Heading
            variant="small"
            title="Enrollment verification"
            description="Review enrollments and keep their details correct. Only an admin can change a status."
        />

        <div class="flex flex-wrap gap-1 border-b">
            <button
                type="button"
                class="-mb-px border-b-2 px-4 py-2 text-sm font-medium"
                :class="
                    filters.status === null
                        ? 'border-primary text-foreground'
                        : 'border-transparent text-muted-foreground hover:text-foreground'
                "
                @click="go({ status: null })"
            >
                All
                <span class="ml-1 text-xs text-muted-foreground">
                    ({{ total }})
                </span>
            </button>
            <button
                v-for="status in statuses"
                :key="status.value"
                type="button"
                class="-mb-px border-b-2 px-4 py-2 text-sm font-medium"
                :class="
                    filters.status === status.value
                        ? 'border-primary text-foreground'
                        : 'border-transparent text-muted-foreground hover:text-foreground'
                "
                @click="go({ status: status.value })"
            >
                {{ status.label }}
                <span class="ml-1 text-xs text-muted-foreground">
                    ({{ status.count }})
                </span>
            </button>
        </div>

        <div class="flex flex-wrap items-end gap-3">
            <div class="grid gap-1">
                <Label for="grade">Grade</Label>
                <select
                    id="grade"
                    :value="filters.grade ?? ''"
                    :class="selectClass"
                    @change="onSelect('grade', $event)"
                >
                    <option value="">All grades</option>
                    <option
                        v-for="grade in grades"
                        :key="grade.value"
                        :value="grade.value"
                    >
                        {{ grade.label }}
                    </option>
                </select>
            </div>

            <div class="grid gap-1">
                <Label for="school_year">School year</Label>
                <select
                    id="school_year"
                    :value="filters.school_year ?? ''"
                    :class="selectClass"
                    @change="onSelect('school_year', $event)"
                >
                    <option value="">All years</option>
                    <option
                        v-for="year in schoolYears"
                        :key="year"
                        :value="year"
                    >
                        {{ year }}
                    </option>
                </select>
            </div>

            <div class="grid gap-1">
                <Label for="sex">Sex</Label>
                <select
                    id="sex"
                    :value="filters.sex ?? ''"
                    :class="selectClass"
                    @change="onSelect('sex', $event)"
                >
                    <option value="">All</option>
                    <option
                        v-for="sex in sexes"
                        :key="sex.value"
                        :value="sex.value"
                    >
                        {{ sex.label }}
                    </option>
                </select>
            </div>

            <div class="grid gap-1">
                <Label for="search">Search</Label>
                <Input
                    id="search"
                    v-model="search"
                    type="search"
                    placeholder="Name or LRN"
                    class="w-56"
                    @keyup.enter="go({ q: search })"
                />
            </div>

            <Button type="button" @click="go({ q: search })">Search</Button>
            <Button type="button" variant="outline" @click="reset">
                Reset
            </Button>
        </div>

        <div class="overflow-x-auto rounded-lg border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left text-muted-foreground">
                    <tr>
                        <th
                            v-for="column in columns"
                            :key="column.key"
                            class="px-4 py-2 font-medium"
                        >
                            <button
                                type="button"
                                class="font-medium hover:text-foreground"
                                @click="sortBy(column.key)"
                            >
                                {{ column.label }}{{ arrow(column.key) }}
                            </button>
                        </th>
                        <th class="px-4 py-2 font-medium">Section</th>
                        <th class="px-4 py-2 text-right font-medium">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="enrollments.length === 0">
                        <td
                            colspan="9"
                            class="px-4 py-6 text-center text-muted-foreground"
                        >
                            No enrollments match these filters.
                        </td>
                    </tr>
                    <tr
                        v-for="row in enrollments"
                        :key="row.id"
                        class="border-t"
                    >
                        <td class="px-4 py-2">{{ row.name }}</td>
                        <td class="px-4 py-2 font-mono">
                            {{ row.lrn ?? '-' }}
                        </td>
                        <td class="px-4 py-2">{{ row.sex ?? '-' }}</td>
                        <td class="px-4 py-2">{{ row.birth_date ?? '-' }}</td>
                        <td class="px-4 py-2">{{ row.grade_label }}</td>
                        <td class="px-4 py-2">{{ row.school_year }}</td>
                        <td class="px-4 py-2">
                            <Badge
                                variant="outline"
                                :class="toneClass[row.status.tone]"
                            >
                                {{ row.status.label }}
                            </Badge>
                        </td>
                        <td class="px-4 py-2">{{ row.section ?? '-' }}</td>
                        <td class="px-4 py-2 text-right">
                            <Link
                                :href="VerificationController.edit.url(row.id)"
                                class="text-primary underline-offset-4 hover:underline"
                            >
                                Edit
                            </Link>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
            <p class="text-muted-foreground">
                <template v-if="pagination.total > 0">
                    Showing {{ pagination.from }} to {{ pagination.to }} of
                    {{ pagination.total }}
                </template>
                <template v-else>Nothing to show</template>
            </p>
            <div class="flex items-center gap-2">
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    :disabled="pagination.page <= 1"
                    @click="go({ page: String(pagination.page - 1) })"
                >
                    Previous
                </Button>
                <span class="text-muted-foreground">
                    Page {{ pagination.page }} of {{ pagination.last_page }}
                </span>
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    :disabled="pagination.page >= pagination.last_page"
                    @click="go({ page: String(pagination.page + 1) })"
                >
                    Next
                </Button>
            </div>
        </div>
    </div>
</template>
