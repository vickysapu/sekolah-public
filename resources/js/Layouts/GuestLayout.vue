<script setup>
import { Link } from '@inertiajs/vue3';
import ThemeToggle from '@/Components/ThemeToggle.vue';
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center bg-slate-50 px-4 py-10 dark:bg-slate-900">
        <div class="absolute right-4 top-4">
            <ThemeToggle />
        </div>

        <Link href="/" class="rounded-md text-2xl font-bold tracking-tight text-brand-700 dark:text-brand-300">
            SEKOLAH
        </Link>

        <main class="guest-card mt-6 w-full max-w-md rounded-xl border border-slate-200 bg-white px-6 py-6 shadow-sm dark:border-slate-700 dark:bg-slate-800">
            <slot />
        </main>
    </div>
</template>