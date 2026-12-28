<script setup>
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

defineProps({
    children: Array,
    selectedId: Number,
    summary: Object,
});

const selectChild = (e) => {
    router.get(route('school.parent.index'), { student_id: e.target.value }, { preserveState: true });
};

const box = 'rounded-lg border border-gray-200 p-4 dark:border-gray-700';
</script>

<template>
    <Head title="Portal Orang Tua" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Portal Orang Tua &amp; Wali</h2>
        </template>

        <div class="mx-auto max-w-5xl space-y-6 px-4 py-6 text-gray-800 dark:text-gray-200">
            <section :class="box" v-if="children.length">
                <label class="text-sm font-medium">Pilih Anak Terverifikasi</label>
                <select :value="selectedId" @change="selectChild" class="mt-2 w-full rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option v-for="c in children" :key="c.id" :value="c.id">{{ c.name }} (NIS: {{ c.nis || '-' }})</option>
                </select>
            </section>
            <section :class="box" v-else>
                <p class="text-sm text-gray-500">Belum ada relasi anak yang terverifikasi oleh admin sekolah.</p>
            </section>

            <template v-if="summary">
                <div class="grid gap-6 lg:grid-cols-2">
                    <section :class="box">
                        <h3 class="font-semibold">Ringkasan Kehadiran</h3>
                        <p class="mt-2 text-sm">
                            Hadir: {{ summary.attendance.present }} · Sakit: {{ summary.attendance.sick }} · Izin: {{ summary.attendance.permitted }} · Alpa: {{ summary.attendance.absent }} · Terlambat: {{ summary.attendance.late }}
                        </p>
                    </section>

                    <section :class="box">
                        <h3 class="font-semibold">Raport Terpublikasi</h3>
                        <div class="mt-2 space-y-2 text-sm">
                            <div v-for="r in summary.reportCards" :key="r.id" class="flex items-center justify-between">
                                <span>{{ r.term }} · {{ r.classroom }} (Rata-rata: {{ r.final_average }})</span>
                                <a :href="r.pdf_url" class="text-xs text-indigo-600 underline">Unduh PDF</a>
                            </div>
                            <p v-if="!summary.reportCards.length" class="text-gray-500">Belum ada raport terpublikasi.</p>
                        </div>
                    </section>
                </div>

                <section :class="box">
                    <h3 class="font-semibold">Nilai Terpublikasi</h3>
                    <ul class="mt-2 space-y-1 text-sm">
                        <li v-for="g in summary.grades" :key="g.id">{{ g.subject }} ({{ g.component }}): <strong>{{ g.score }}</strong></li>
                        <li v-if="!summary.grades.length" class="text-gray-500">Belum ada nilai terpublikasi.</li>
                    </ul>
                </section>
            </template>
        </div>
    </AuthenticatedLayout>
</template>
