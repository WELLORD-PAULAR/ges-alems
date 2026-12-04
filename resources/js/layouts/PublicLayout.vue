<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Moon, Sun } from '@lucide/vue';
import { useAppearance } from '@/composables/useAppearance';

const { resolvedAppearance, updateAppearance } = useAppearance();

function toggleAppearance(): void {
    updateAppearance(resolvedAppearance.value === 'dark' ? 'light' : 'dark');
}
</script>

<template>
    <div
        class="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100"
    >
        <a
            href="#main-content"
            class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-red-700 focus:shadow-lg dark:focus:bg-slate-900 dark:focus:text-red-400"
        >
            Skip to content
        </a>

        <header
            class="border-b border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900"
        >
            <div
                class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8"
            >
                <Link href="/" class="flex items-center gap-3">
                    <div
                        class="flex size-11 items-center justify-center rounded-xl bg-red-700 text-lg font-bold text-white"
                    >
                        G
                    </div>

                    <div>
                        <p
                            class="text-lg font-bold tracking-tight text-slate-900 dark:text-slate-100"
                        >
                            GES-ALEMS
                        </p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Enrollment Management System
                        </p>
                    </div>
                </Link>

                <div class="flex items-center gap-2">
                    <Link
                        href="/"
                        class="rounded-md px-2 py-1 text-sm font-medium text-slate-600 transition hover:text-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700 dark:text-slate-400"
                    >
                        Home
                    </Link>

                    <button
                        type="button"
                        class="rounded-lg border border-slate-200 p-2 text-slate-600 transition hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                        :aria-label="
                            resolvedAppearance === 'dark'
                                ? 'Switch to light mode'
                                : 'Switch to dark mode'
                        "
                        :aria-pressed="resolvedAppearance === 'dark'"
                        @click="toggleAppearance"
                    >
                        <Sun
                            v-if="resolvedAppearance === 'dark'"
                            class="size-5"
                            aria-hidden="true"
                        />
                        <Moon v-else class="size-5" aria-hidden="true" />
                    </button>
                </div>
            </div>
        </header>

        <main
            id="main-content"
            class="mx-auto min-h-[calc(100vh-145px)] max-w-7xl bg-slate-50 px-4 py-8 text-slate-900 sm:px-6 lg:px-8 dark:bg-slate-950 dark:text-slate-100"
        >
            <slot />
        </main>

        <footer
            class="border-t border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900"
        >
            <div
                class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-5 text-center text-xs text-slate-500 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8 lg:text-left dark:text-slate-400"
            >
                <p>GES-ALEMS &mdash; Enrollment Management System</p>
                <p>
                    &copy; {{ new Date().getFullYear() }}. All rights reserved.
                </p>
            </div>
        </footer>
    </div>
</template>
