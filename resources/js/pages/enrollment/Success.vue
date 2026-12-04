<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Check } from '@lucide/vue';
import PublicLayout from '@/layouts/PublicLayout.vue';

defineProps<{
    /** Only present right after a submission; null on a direct visit or refresh. */
    submission: {
        reference: string;
        name: string;
        lrn: string | null;
        school_year: string;
        submitted_on: string | null;
    } | null;
}>();
</script>

<template>
    <Head title="Enrollment Submitted" />

    <PublicLayout>
        <main
            class="mx-auto flex min-h-[70vh] max-w-3xl items-center justify-center px-4 py-12"
        >
            <section
                class="w-full rounded-xl border border-slate-200 bg-slate-100 p-8 text-center shadow-sm sm:p-12 dark:border-slate-700 dark:bg-slate-900"
            >
                <div
                    class="mx-auto mb-6 flex h-16 w-16 items-center justify-center rounded-full bg-green-100 text-green-700 dark:bg-green-950/60 dark:text-green-400"
                >
                    <Check class="h-8 w-8" aria-hidden="true" />
                </div>

                <h1
                    class="mb-4 text-2xl font-bold text-red-700 sm:text-3xl dark:text-red-400"
                >
                    Enrollment Submitted Successfully!
                </h1>

                <p class="mb-4 text-slate-900 dark:text-slate-100">
                    Thank you for submitting your enrollment application. Your
                    information has been received and is now awaiting
                    verification by the school.
                </p>

                <dl
                    v-if="submission"
                    class="mx-auto mb-6 max-w-md rounded-lg border border-slate-200 bg-white p-4 text-left text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                    data-test="submission-summary"
                >
                    <div class="flex justify-between gap-4 py-1">
                        <dt class="font-semibold">Reference number</dt>
                        <dd>{{ submission.reference }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-1">
                        <dt class="font-semibold">Learner</dt>
                        <dd class="text-right">{{ submission.name }}</dd>
                    </div>
                    <div
                        v-if="submission.lrn"
                        class="flex justify-between gap-4 py-1"
                    >
                        <dt class="font-semibold">LRN</dt>
                        <dd>{{ submission.lrn }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-1">
                        <dt class="font-semibold">School year</dt>
                        <dd>{{ submission.school_year }}</dd>
                    </div>
                    <div
                        v-if="submission.submitted_on"
                        class="flex justify-between gap-4 py-1"
                    >
                        <dt class="font-semibold">Submitted on</dt>
                        <dd>{{ submission.submitted_on }}</dd>
                    </div>
                </dl>

                <p
                    v-if="submission"
                    class="mb-8 text-sm text-slate-700 dark:text-slate-300"
                >
                    Please write down or screenshot your reference number. This
                    summary is shown only once.
                </p>
                <p
                    v-else
                    class="mb-8 text-sm text-slate-700 dark:text-slate-300"
                >
                    Please keep your enrollment information available in case
                    the school needs to verify any details.
                </p>

                <Link
                    href="/"
                    class="inline-flex items-center justify-center rounded-md bg-red-700 px-6 py-3 font-semibold text-white transition hover:bg-red-800"
                >
                    Return to Home
                </Link>
            </section>
        </main>
    </PublicLayout>
</template>
