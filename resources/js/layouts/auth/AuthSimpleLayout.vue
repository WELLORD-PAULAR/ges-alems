<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="flex min-h-svh w-full flex-col items-center justify-center bg-slate-50 px-4 py-10 text-slate-900 sm:px-6 dark:bg-slate-950 dark:text-slate-100"
    >
        <div class="flex w-full max-w-md flex-col gap-7">
            <!-- Branding -->
            <div class="flex flex-col items-center gap-4">
                <Link
                    :href="home()"
                    class="flex flex-col items-center gap-3 font-medium"
                >
                    <div
                        class="flex size-16 items-center justify-center rounded-2xl bg-red-700 text-white shadow-lg shadow-red-900/15"
                    >
                        <AppLogoIcon class="size-10 fill-current text-white" />
                    </div>
                </Link>

                <div class="space-y-2 text-center">
                    <h1
                        class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100"
                    >
                        {{ title }}
                    </h1>

                    <p class="text-sm text-slate-500 dark:text-slate-400">
                        {{ description }}
                    </p>
                </div>
            </div>

            <!-- Page Content -->
            <slot />

            <!-- Footer -->
            <p class="text-center text-xs text-slate-400 dark:text-slate-500">
                GEMS-ALEMS · Account Authentication
            </p>
        </div>
    </div>
</template>
