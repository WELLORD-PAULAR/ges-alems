<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import SubjectController from '@/actions/App/Http/Controllers/Admin/SubjectController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/admin/subjects';

type SubjectRow = {
    id: number;
    code: string;
    name: string;
    offered_term: number | null;
    term_label: string;
    assignments_count: number;
};

type TermOption = {
    value: number;
    label: string;
};

defineProps<{
    subjects: SubjectRow[];
    terms: TermOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Subjects',
                href: index(),
            },
        ],
    },
});

const editing = ref<SubjectRow | null>(null);

function remove(subject: SubjectRow): void {
    if (!window.confirm(`Delete ${subject.name} (${subject.code})?`)) {
        return;
    }

    router.delete(SubjectController.destroy.url(subject.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Subjects" />

    <div
        class="min-h-full space-y-6 bg-slate-50 p-6 text-slate-900 sm:p-8 dark:bg-slate-950 dark:text-slate-100"
    >
        <div>
            <h1
                class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100"
            >
                Subject Management
            </h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Manage academic subjects and the terms in which they are
                offered.
            </p>
        </div>

        <div class="grid items-start gap-6 lg:grid-cols-[22rem_1fr]">
            <section
                class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900"
            >
                <div
                    class="mb-5 border-b border-slate-100 pb-4 dark:border-slate-800"
                >
                    <h2
                        class="text-lg font-semibold text-slate-900 dark:text-slate-100"
                    >
                        {{ editing ? 'Edit subject' : 'Add subject' }}
                    </h2>
                    <p
                        class="mt-1 text-sm leading-relaxed text-slate-500 dark:text-slate-400"
                    >
                        {{
                            editing
                                ? `Editing ${editing.name}`
                                : 'Codes must be unique. Leave the term blank to offer the subject every term.'
                        }}
                    </p>
                </div>

                <Form
                    :key="editing ? `edit-${editing.id}` : 'create'"
                    v-bind="
                        editing
                            ? SubjectController.update.form(editing.id)
                            : SubjectController.store.form()
                    "
                    reset-on-success
                    :options="{ preserveScroll: true }"
                    class="space-y-5"
                    v-slot="{ errors, processing }"
                    @success="editing = null"
                >
                    <div class="grid gap-2">
                        <Label
                            for="code"
                            class="font-medium text-slate-700 dark:text-slate-300"
                        >
                            Subject code
                        </Label>
                        <Input
                            id="code"
                            name="code"
                            :default-value="editing?.code ?? ''"
                            required
                            maxlength="30"
                            placeholder="e.g. ENG"
                            class="border-slate-300 bg-white focus-visible:ring-red-700 dark:border-slate-600 dark:bg-slate-900"
                        />
                        <InputError :message="errors.code" />
                    </div>

                    <div class="grid gap-2">
                        <Label
                            for="name"
                            class="font-medium text-slate-700 dark:text-slate-300"
                        >
                            Subject name
                        </Label>
                        <Input
                            id="name"
                            name="name"
                            :default-value="editing?.name ?? ''"
                            required
                            maxlength="100"
                            placeholder="e.g. English"
                            class="border-slate-300 bg-white focus-visible:ring-red-700 dark:border-slate-600 dark:bg-slate-900"
                        />
                        <InputError :message="errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label
                            for="offered_term"
                            class="font-medium text-slate-700 dark:text-slate-300"
                        >
                            Offered term
                        </Label>

                        <select
                            id="offered_term"
                            name="offered_term"
                            class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm !text-black shadow-sm transition outline-none focus:border-red-700 focus:ring-2 focus:ring-red-700/20 dark:border-slate-600 dark:bg-slate-900"
                            style="color: #000000; background-color: #ffffff"
                        >
                            <option
                                value=""
                                class="bg-white !text-black dark:bg-slate-900"
                                style="color: #000000"
                            >
                                All terms (year-round)
                            </option>

                            <option
                                v-for="term in terms"
                                :key="term.value"
                                :value="term.value"
                                :selected="editing?.offered_term === term.value"
                                class="bg-white !text-black dark:bg-slate-900"
                                style="color: #000000"
                            >
                                {{ term.label }}
                            </option>
                        </select>

                        <InputError :message="errors.offered_term" />
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-2">
                        <Button
                            type="submit"
                            :disabled="processing"
                            data-test="save-subject-button"
                            class="bg-red-700 text-white hover:bg-red-800"
                        >
                            {{ editing ? 'Update subject' : 'Add subject' }}
                        </Button>

                        <Button
                            v-if="editing"
                            type="button"
                            variant="outline"
                            class="border-slate-300 text-slate-700 hover:bg-slate-100 dark:border-slate-600 dark:text-slate-300 dark:hover:bg-slate-800"
                            @click="editing = null"
                        >
                            Cancel
                        </Button>
                    </div>
                </Form>
            </section>

            <section
                class="min-w-0 rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900"
            >
                <div
                    class="mb-5 flex flex-col gap-2 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800"
                >
                    <div>
                        <h2
                            class="text-lg font-semibold text-slate-900 dark:text-slate-100"
                        >
                            Subjects
                        </h2>
                        <p
                            class="mt-1 text-sm text-slate-500 dark:text-slate-400"
                        >
                            Academic subjects and their assigned terms.
                        </p>
                    </div>

                    <Badge variant="secondary" class="w-fit">
                        {{ subjects.length }}
                        {{ subjects.length === 1 ? 'subject' : 'subjects' }}
                    </Badge>
                </div>

                <div
                    class="overflow-x-auto rounded-lg border border-slate-200 dark:border-slate-700"
                >
                    <table class="w-full text-left text-sm">
                        <thead
                            class="bg-red-50/70 text-xs tracking-wide text-slate-600 uppercase dark:bg-red-950/40 dark:text-slate-400"
                        >
                            <tr>
                                <th class="px-4 py-3 font-semibold">Code</th>
                                <th class="px-4 py-3 font-semibold">Name</th>
                                <th class="px-4 py-3 font-semibold">Term</th>
                                <th class="px-4 py-3 text-right font-semibold">
                                    Actions
                                </th>
                            </tr>
                        </thead>

                        <tbody
                            class="divide-y divide-slate-100 dark:divide-slate-800"
                        >
                            <tr v-if="subjects.length === 0">
                                <td
                                    colspan="4"
                                    class="px-4 py-10 text-center text-slate-500 dark:text-slate-400"
                                >
                                    <p
                                        class="font-medium text-slate-700 dark:text-slate-300"
                                    >
                                        No subjects yet
                                    </p>
                                    <p class="mt-1 text-xs">
                                        Add the first subject using the form.
                                    </p>
                                </td>
                            </tr>

                            <tr
                                v-for="subject in subjects"
                                :key="subject.id"
                                class="transition hover:bg-red-50/30 dark:hover:bg-red-950/30"
                            >
                                <td
                                    class="px-4 py-3 font-mono font-medium whitespace-nowrap text-slate-700 dark:text-slate-300"
                                >
                                    {{ subject.code }}
                                </td>

                                <td
                                    class="px-4 py-3 font-medium text-slate-900 dark:text-slate-100"
                                >
                                    {{ subject.name }}
                                </td>

                                <td class="px-4 py-3 whitespace-nowrap">
                                    <Badge
                                        :variant="
                                            subject.offered_term === null
                                                ? 'outline'
                                                : 'secondary'
                                        "
                                        class="!text-black"
                                        style="color: #000000"
                                    >
                                        {{ subject.term_label }}
                                    </Badge>
                                </td>

                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-2">
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="default"
                                            class="bg-blue-600 text-white hover:bg-blue-700 focus-visible:ring-blue-600"
                                            @click="editing = subject"
                                        >
                                            Edit
                                        </Button>

                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="destructive"
                                            class="bg-red-600 text-white hover:bg-red-700 focus-visible:ring-red-600 disabled:bg-red-300 disabled:text-white"
                                            :disabled="
                                                subject.assignments_count > 0
                                            "
                                            :title="
                                                subject.assignments_count > 0
                                                    ? 'Assigned to a teacher, so it cannot be deleted'
                                                    : undefined
                                            "
                                            @click="remove(subject)"
                                        >
                                            Delete
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</template>
