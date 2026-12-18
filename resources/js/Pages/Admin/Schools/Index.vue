<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({ schools: Object, filters: Object, statuses: Array });

const labels = {
    draft: 'Draft', submitted: 'Diajukan', under_review: 'Sedang ditinjau', revision_required: 'Perlu revisi',
    approved: 'Disetujui', rejected: 'Ditolak', active: 'Aktif', suspended: 'Ditangguhkan',
};

const filter = (e) =>
    router.get(route('admin.schools.index'), e.target.value ? { status: e.target.value } : {}, { preserveState: true });
</script>

<template>
    <Head title="Verifikasi Sekolah" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Verifikasi Sekolah</h2>
        </template>

        <div class="mx-auto max-w-6xl px-4 py-6">
            <select :value="filters.status ?? ''" @change="filter"
                class="rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                <option value="">Semua status</option>
                <option v-for="s in statuses" :key="s" :value="s">{{ labels[s] }}</option>
            </select>

            <div class="mt-4 overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                <table class="min-w-full text-left text-sm text-gray-800 dark:text-gray-200">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-2">Sekolah</th>
                            <th class="px-4 py-2">NPSN</th>
                            <th class="px-4 py-2">Jenjang</th>
                            <th class="px-4 py-2">Status</th>
                            <th class="px-4 py-2"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="s in schools.data" :key="s.id" class="border-t border-gray-200 dark:border-gray-700">
                            <td class="px-4 py-2">{{ s.name }}</td>
                            <td class="px-4 py-2">{{ s.npsn ?? '-' }}</td>
                            <td class="px-4 py-2 uppercase">{{ s.level }}</td>
                            <td class="px-4 py-2">{{ labels[s.status] }}</td>
                            <td class="px-4 py-2">
                                <Link :href="route('admin.schools.show', s.id)" class="text-indigo-600 underline dark:text-indigo-400">Buka</Link>
                            </td>
                        </tr>
                        <tr v-if="!schools.data.length">
                            <td colspan="5" class="px-4 py-6 text-center text-gray-500">Belum ada data.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex gap-4 text-sm">
                <Link v-if="schools.prev_page_url" :href="schools.prev_page_url" class="text-indigo-600 dark:text-indigo-400">&larr; Sebelumnya</Link>
                <Link v-if="schools.next_page_url" :href="schools.next_page_url" class="text-indigo-600 dark:text-indigo-400">Berikutnya &rarr;</Link>
            </div>
        </div>
    </AuthenticatedLayout>
</template>