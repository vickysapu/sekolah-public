<script setup>
import { Head } from '@inertiajs/vue3';
import Pagination from '@/Components/Pagination.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';

defineProps({ logs: Object });
</script>

<template>
    <Head title="Log Audit" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Log Audit</h2>
        </template>

        <div class="mx-auto max-w-5xl space-y-6 px-4 py-8 text-slate-800 dark:text-slate-200">
            <Card :delay="0" class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-indigo-50 text-indigo-900 dark:bg-slate-700 dark:text-indigo-100">
                        <tr><th v-for="h in ['Waktu', 'Pelaku', 'Aksi', 'Objek', 'Detail']" :key="h" class="px-4 py-3">{{ h }}</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="l in logs.data" :key="l.id" class="border-t border-slate-100 transition-colors hover:bg-indigo-50/60 dark:border-slate-700 dark:hover:bg-slate-700/60">
                            <td class="px-4 py-3 whitespace-nowrap">{{ l.at }}</td>
                            <td class="px-4 py-3 font-semibold">{{ l.actor }}</td>
                            <td class="px-4 py-3 "><span class="whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold bg-indigo-100 text-indigo-800">{{ l.action }}</span></td>
                            <td class="px-4 py-3 ">{{ l.subject }}</td>
                            <td class="px-4 py-3 max-w-xs break-all font-mono text-xs text-slate-500">{{ l.meta ? JSON.stringify(l.meta) : '' }}</td>
                        </tr>
                        <tr v-if="!logs.data.length"><td colspan="5" class="px-4 py-10 text-center text-slate-500">Belum ada catatan.</td></tr>
                    </tbody>
                </table>
            </Card>

            <Pagination :page="logs" />
        </div>
    </AuthenticatedLayout>
</template>