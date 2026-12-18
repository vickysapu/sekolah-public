<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

defineProps({ logs: Object });
</script>

<template>
    <Head title="Log Audit" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Log Audit</h2>
        </template>

        <div class="mx-auto max-w-5xl px-4 py-6 text-gray-800 dark:text-gray-200">
            <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr><th class="px-4 py-2">Waktu</th><th class="px-4 py-2">Pelaku</th><th class="px-4 py-2">Aksi</th><th class="px-4 py-2">Objek</th><th class="px-4 py-2">Detail</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="l in logs.data" :key="l.id" class="border-t border-gray-200 dark:border-gray-700">
                            <td class="px-4 py-2">{{ l.at }}</td>
                            <td class="px-4 py-2">{{ l.actor }}</td>
                            <td class="px-4 py-2">{{ l.action }}</td>
                            <td class="px-4 py-2">{{ l.subject }}</td>
                            <td class="px-4 py-2 text-xs">{{ l.meta ? JSON.stringify(l.meta) : '' }}</td>
                        </tr>
                        <tr v-if="!logs.data.length"><td colspan="5" class="px-4 py-6 text-center text-gray-500">Belum ada catatan.</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="mt-4 flex gap-4 text-sm">
                <Link v-if="logs.prev_page_url" :href="logs.prev_page_url" class="text-indigo-600 dark:text-indigo-400">&larr; Sebelumnya</Link>
                <Link v-if="logs.next_page_url" :href="logs.next_page_url" class="text-indigo-600 dark:text-indigo-400">Berikutnya &rarr;</Link>
            </div>
        </div>
    </AuthenticatedLayout>
</template>