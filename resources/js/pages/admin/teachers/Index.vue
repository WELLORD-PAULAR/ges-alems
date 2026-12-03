<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import TeacherController from '@/actions/App/Http/Controllers/Admin/TeacherController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/admin/teachers';

type TeacherRow = {
    id: number;
    full_name: string;
    first_name: string;
    middle_name: string | null;
    last_name: string;
    employee_no: string | null;
    email: string;
    assignments_count: number;
};

type AccountOption = {
    id: number;
    name: string;
    email: string;
};

type AccountMode = 'existing' | 'new';

const props = defineProps<{
    teachers: TeacherRow[];
    accounts: AccountOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Teachers',
                href: index(),
            },
        ],
    },
});

function defaultMode(): AccountMode {
    return props.accounts.length > 0 ? 'existing' : 'new';
}

const editing = ref<TeacherRow | null>(null);
const mode = ref<AccountMode>(defaultMode());
const formKey = ref(0);

function resetForm(): void {
    editing.value = null;
    mode.value = defaultMode();
    formKey.value++;
}

function remove(teacher: TeacherRow): void {
    if (!window.confirm(`Delete ${teacher.full_name}?`)) {
        return;
    }

    router.delete(TeacherController.destroy.url(teacher.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Teachers" />

    <div class="min-h-full space-y-6 bg-slate-50 p-6 text-slate-900 sm:p-8">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                Teacher Management
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Manage teacher information and their staff login accounts.
            </p>
        </div>

        <div class="grid items-start gap-6 lg:grid-cols-[24rem_1fr]">
            <section
                class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"
            >
                <div class="mb-5 border-b border-slate-100 pb-4">
                    <h2 class="text-lg font-semibold text-slate-900">
                        {{ editing ? 'Edit teacher' : 'Add teacher' }}
                    </h2>
                    <p class="mt-1 text-sm leading-relaxed text-slate-500">
                        {{
                            editing
                                ? `Editing ${editing.full_name}`
                                : 'Each teacher needs a login account with the Teacher role.'
                        }}
                    </p>
                </div>

                <Form
                    :key="`${editing ? `edit-${editing.id}` : 'create'}-${formKey}`"
                    v-bind="
                        editing
                            ? TeacherController.update.form(editing.id)
                            : TeacherController.store.form()
                    "
                    :options="{ preserveScroll: true }"
                    class="space-y-5"
                    v-slot="{ errors, processing }"
                    @success="resetForm"
                >
                    <div class="grid gap-2">
                        <Label
                            for="first_name"
                            class="font-medium text-slate-700"
                        >
                            First name
                        </Label>
                        <Input
                            id="first_name"
                            name="first_name"
                            :default-value="editing?.first_name ?? ''"
                            required
                            maxlength="50"
                            class="border-slate-300 bg-white focus-visible:ring-red-700"
                        />
                        <InputError :message="errors.first_name" />
                    </div>
                <div class="grid gap-2">
                    <Label for="middle_name">Middle name</Label>
                    <Input
                        id="middle_name"
                        name="middle_name"
                        :default-value="editing?.middle_name ?? ''"
                        maxlength="50"
                    />
                    <InputError :message="errors.middle_name" />
                </div>

                <div class="grid gap-2">
                    <Label for="last_name">Last name</Label>
                    <Input
                        id="last_name"
                        name="last_name"
                        :default-value="editing?.last_name ?? ''"
                        required
                        maxlength="50"
                    />
                    <InputError :message="errors.last_name" />
                </div>

                <div class="grid gap-2">
                    <Label for="employee_no">Employee number</Label>
                    <Input
                        id="employee_no"
                        name="employee_no"
                        :default-value="editing?.employee_no ?? ''"
                        maxlength="30"
                        placeholder="Optional, must be unique"
                    />
                    <InputError :message="errors.employee_no" />
                </div>

                <p v-if="editing" class="text-sm text-muted-foreground">
                    Login account: {{ editing.email }}
                </p>

                <fieldset v-else class="space-y-3 rounded-lg border p-3">
                    <legend class="px-1 text-sm font-medium">
                        Login account
                    </legend>

                    <div class="grid gap-2">
                        <Label
                            for="middle_name"
                            class="font-medium text-slate-700"
                        >
                            Middle name
                        </Label>
                        <Input
                            id="middle_name"
                            name="middle_name"
                            :default-value="editing?.middle_name ?? ''"
                            maxlength="50"
                            class="border-slate-300 bg-white focus-visible:ring-red-700"
                        />
                        <InputError :message="errors.middle_name" />
                    </div>

                    <div class="grid gap-2">
                        <Label
                            for="last_name"
                            class="font-medium text-slate-700"
                        >
                            Last name
                        </Label>
                        <Input
                            id="last_name"
                            name="last_name"
                            :default-value="editing?.last_name ?? ''"
                            required
                            maxlength="50"
                            class="border-slate-300 bg-white focus-visible:ring-red-700"
                        />
                        <InputError :message="errors.last_name" />
                    </div>

                    <div class="grid gap-2">
                        <Label
                            for="employee_no"
                            class="font-medium text-slate-700"
                        >
                            Employee number
                        </Label>
                        <Input
                            id="employee_no"
                            name="employee_no"
                            :default-value="editing?.employee_no ?? ''"
                            maxlength="30"
                            placeholder="Optional, must be unique"
                            class="border-slate-300 bg-white focus-visible:ring-red-700"
                        />
                        <InputError :message="errors.employee_no" />
                    </div>

                    <div
                        v-if="editing"
                        class="rounded-lg border border-slate-200 bg-slate-50 p-3"
                    >
                        <p
                            class="text-xs font-medium tracking-wide text-slate-500 uppercase"
                        >
                            Linked login account
                        </p>
                        <p class="mt-1 text-sm font-medium text-slate-800">
                            {{ editing.email }}
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            The linked login account cannot be changed here.
                        </p>
                    </div>

                    <fieldset
                        v-else
                        class="space-y-4 rounded-lg border border-slate-200 p-4"
                    >
                        <legend
                            class="px-2 text-sm font-semibold text-slate-800"
                        >
                            Login account
                        </legend>

                        <label
                            class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 p-3 transition hover:border-red-200 hover:bg-red-50/40"
                            :class="
                                mode === 'existing'
                                    ? 'border-red-300 bg-red-50/50'
                                    : ''
                            "
                        >
                            <input
                                type="radio"
                                name="account_mode"
                                value="existing"
                                :checked="mode === 'existing'"
                                class="mt-1 accent-red-700"
                                @change="mode = 'existing'"
                            />
                            <span>
                                <span
                                    class="block text-sm font-medium text-slate-800"
                                >
                                    Link an existing teacher account
                                </span>
                                <span class="mt-1 block text-xs text-slate-500">
                                    Use an existing account that has not been
                                    linked.
                                </span>
                            </span>
                        </label>

                        <div
                            v-if="mode === 'existing'"
                            class="grid gap-2 pl-2 sm:pl-7"
                        >
                            <Label
                                for="user_id"
                                class="font-medium text-slate-700"
                            >
                                Select account
                            </Label>
                            <select
                                id="user_id"
                                name="user_id"
                                class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-700 shadow-sm transition outline-none focus:border-red-700 focus:ring-2 focus:ring-red-700/20"
                            >
                                <option value="">Select an account</option>
                                <option
                                    v-for="account in accounts"
                                    :key="account.id"
                                    :value="account.id"
                                >
                                    {{ account.name }} ({{ account.email }})
                                </option>
                            </select>
                            <p
                                v-if="accounts.length === 0"
                                class="text-xs text-slate-500"
                            >
                                No unlinked teacher accounts. Create a login
                                instead.
                            </p>
                            <InputError :message="errors.user_id" />
                        </div>

                        <label
                            class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 p-3 transition hover:border-red-200 hover:bg-red-50/40"
                            :class="
                                mode === 'new'
                                    ? 'border-red-300 bg-red-50/50'
                                    : ''
                            "
                        >
                            <input
                                type="radio"
                                name="account_mode"
                                value="new"
                                :checked="mode === 'new'"
                                class="mt-1 accent-red-700"
                                @change="mode = 'new'"
                            />
                            <span>
                                <span
                                    class="block text-sm font-medium text-slate-800"
                                >
                                    Create a login now
                                </span>
                                <span class="mt-1 block text-xs text-slate-500">
                                    Create a new account for this teacher.
                                </span>
                            </span>
                        </label>

                        <div
                            v-if="mode === 'new'"
                            class="grid gap-4 pl-2 sm:pl-7"
                        >
                            <div class="grid gap-2">
                                <Label
                                    for="email"
                                    class="font-medium text-slate-700"
                                >
                                    Email
                                </Label>
                                <Input
                                    id="email"
                                    name="email"
                                    type="email"
                                    autocomplete="off"
                                    class="border-slate-300 bg-white focus-visible:ring-red-700"
                                />
                                <InputError :message="errors.email" />
                            </div>
                            <div class="grid gap-2">
                                <Label
                                    for="password"
                                    class="font-medium text-slate-700"
                                >
                                    Temporary password
                                </Label>
                                <Input
                                    id="password"
                                    name="password"
                                    type="password"
                                    autocomplete="new-password"
                                    class="border-slate-300 bg-white focus-visible:ring-red-700"
                                />
                                <InputError :message="errors.password" />
                            </div>
                        </div>

                        <InputError :message="errors.account_mode" />
                    </fieldset>

                    <div class="flex flex-wrap items-center gap-2 pt-2">
                        <Button
                            type="submit"
                            :disabled="processing"
                            data-test="save-teacher-button"
                            class="bg-red-700 text-white hover:bg-red-800"
                        >
                            {{ editing ? 'Update teacher' : 'Add teacher' }}
                        </Button>
                        <Button
                            v-if="editing"
                            type="button"
                            variant="outline"
                            class="border-slate-300 text-slate-700 hover:bg-slate-100"
                            @click="resetForm"
                        >
                            Cancel
                        </Button>
                    </div>
                </Form>
            </section>

            <section
                class="min-w-0 rounded-xl border border-slate-200 bg-white p-5 shadow-sm"
            >
                <div
                    class="mb-5 flex flex-col gap-2 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">
                            Teachers
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Sorted by last name, then first name.
                        </p>
                    </div>
                    <span
                        class="w-fit rounded-full bg-red-50 px-3 py-1 text-xs font-semibold text-red-700"
                    >
                        {{ teachers.length }}
                        {{ teachers.length === 1 ? 'teacher' : 'teachers' }}
                    </span>
                </div>

                <div class="overflow-x-auto rounded-lg border border-slate-200">
                    <table class="w-full text-left text-sm">
                        <thead
                            class="bg-red-50/70 text-xs tracking-wide text-slate-600 uppercase"
                        >
                            <tr>
                                <th class="px-4 py-3 font-semibold">Name</th>
                                <th class="px-4 py-3 font-semibold">
                                    Employee #
                                </th>
                                <th class="px-4 py-3 font-semibold">Login</th>
                                <th class="px-4 py-3 text-right font-semibold">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-if="teachers.length === 0">
                                <td
                                    colspan="4"
                                    class="px-4 py-10 text-center text-slate-500"
                                >
                                    <p class="font-medium text-slate-700">
                                        No teachers yet
                                    </p>
                                    <p class="mt-1 text-xs">
                                        Add the first teacher using the form.
                                    </p>
                                </td>
                            </tr>
                            <tr
                                v-for="teacher in teachers"
                                :key="teacher.id"
                                class="transition hover:bg-red-50/30"
                            >
                                <td
                                    class="px-4 py-3 font-medium whitespace-nowrap text-slate-900"
                                >
                                    {{ teacher.full_name }}
                                </td>
                                <td
                                    class="px-4 py-3 font-mono whitespace-nowrap text-slate-600"
                                >
                                    {{ teacher.employee_no ?? '-' }}
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ teacher.email }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-2">
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="default"
                                            class="bg-blue-600 text-white hover:bg-blue-700 focus-visible:ring-blue-600"
                                            @click="editing = teacher"
                                        >
                                            Edit
                                        </Button>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="destructive"
                                            class="bg-red-600 text-white hover:bg-red-700 focus-visible:ring-red-600 disabled:bg-red-300 disabled:text-white"
                                            :disabled="
                                                teacher.assignments_count > 0
                                            "
                                            :title="
                                                teacher.assignments_count > 0
                                                    ? 'Has assignments, so it cannot be deleted'
                                                    : undefined
                                            "
                                            @click="remove(teacher)"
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
                            <td class="px-4 py-2">{{ teacher.full_name }}</td>
                            <td class="px-4 py-2 font-mono">
                                {{ teacher.employee_no ?? '-' }}
                            </td>
                            <td class="px-4 py-2">{{ teacher.email }}</td>
                            <td class="px-4 py-2">
                                <div class="flex justify-end gap-2">
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        @click="editing = teacher"
                                    >
                                        Edit
                                    </Button>
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="destructive"
                                        :disabled="
                                            teacher.assignments_count > 0
                                        "
                                        :title="
                                            teacher.assignments_count > 0
                                                ? 'Has assignments, so it cannot be deleted'
                                                : undefined
                                        "
                                        @click="remove(teacher)"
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
</template>
