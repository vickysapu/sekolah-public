<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({ schools: Object, filters: Object, statuses: Array });

const labels = {
    draft: 'Draft', submitted: 'Diajukan', under_review: 'Sedang ditinjau', revision_required: 'Perlu revisi',
    approved: 'Disetujui', rejected: 'Ditolak', active: 'Aktif', suspended: 'Ditangguhkan',
};
const tones = {
    submitted: 'bg-sky-100 text-sky-800', under_review: 'bg-indigo-100 text-indigo-800',
    revision_required: 'bg-amber-100 text-amber-800', approved: 'bg-emerald-100 text-emerald-800',
    active: 'bg-emerald-100 text-emerald-800', rejected: 'bg-red-100 text-red-800', suspended: 'bg-red-100 text-red-800',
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

        <div class="mx-auto max-w-6xl px-4 py-8">
            <select :value="filters.status ?? ''" @change="filter" aria-label="Filter status"
                class="rise rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                <option value="">Semua status</option>
                <option v-for="s in statuses" :key="s" :value="s">{{ labels[s] }}</option>
            </select>

            <div class="rise mt-4 overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800" style="animation-delay: 0.1s">
                <table class="min-w-full text-left text-sm text-slate-800 dark:text-slate-200">
                    <thead class="bg-indigo-50 text-indigo-900 dark:bg-slate-700 dark:text-indigo-100">
                        <tr>
                            <th v-for="h in ['Sekolah', 'NPSN', 'Jenjang', 'Status']" :key="h" class="px-4 py-3">{{ h }}</th>
                            <th class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(s, i) in schools.data" :key="s.id" class="rise border-t border-slate-100 transition-colors hover:bg-indigo-50/60 dark:border-slate-700 dark:hover:bg-slate-700/60"
                            :style="{ animationDelay: `${0.15 + Math.min(i, 10) * 0.05}s` }">
                            <td class="px-4 py-3 font-semibold">{{ s.name }}</td>
                            <td class="px-4 py-3">{{ s.npsn ?? '-' }}</td>
                            <td class="px-4 py-3 uppercase">{{ s.level }}</td>
                            <td class="px-4 py-3">
                                <span class="whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold" :class="tones[s.status] ?? 'bg-slate-100 text-slate-700'">{{ labels[s.status] }}</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <Link :href="route('admin.schools.show', s.id)" class="inline-block rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:-translate-y-0.5 hover:bg-indigo-700">Buka</Link>
                            </td>
                        </tr>
                        <tr v-if="!schools.data.length">
                            <td colspan="5" class="px-4 py-10 text-center text-slate-500">Belum ada data.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex gap-4 text-sm font-semibold">
                <Link v-if="schools.prev_page_url" :href="schools.prev_page_url" class="text-indigo-600 hover:underline dark:text-indigo-400">&larr; Sebelumnya</Link>
                <Link v-if="schools.next_page_url" :href="schools.next_page_url" class="text-indigo-600 hover:underline dark:text-indigo-400">Berikutnya &rarr;</Link>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.rise {
    animation: rise 0.5s ease-out backwards;
}

@keyframes rise {
    from {
        opacity: 0;
        transform: translateY(16px);
    }
}

@media (prefers-reduced-motion: reduce) {
    .rise {
        animation: none;
    }
}
</style>