<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
defineProps({ title: String, description: String });
</script>

<template>
    <Head :title="title" />
    <AuthenticatedLayout>
        <div class="mx-auto max-w-[1600px] space-y-5 px-4 py-6 sm:px-6 lg:px-9">
            <div>
                <h1 class="text-xl font-bold text-gray-900 dark:text-white">{{ title }}</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ description }}</p>
            </div>
            <p v-if="usePage().props.flash?.status" role="status" class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">{{ usePage().props.flash.status }}</p>
            <p v-for="(message, key) in usePage().props.errors" :key="key" role="alert" class="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:bg-rose-900/30 dark:text-rose-300">{{ message }}</p>
            <slot />
        </div>
    </AuthenticatedLayout>
</template>
