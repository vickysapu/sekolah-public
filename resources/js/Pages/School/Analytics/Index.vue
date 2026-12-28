<script setup>
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ref } from 'vue';

const props = defineProps({
    terms: Array,
    classrooms: Array,
    filters: Object,
    summary: Object,
    exportUrl: String,
});

const termId = ref(props.filters?.academic_term_id || '');
const classroomId = ref(props.filters?.classroom_id || '');

const apply = () => {
    router.get(route('school.analytics.index'), {
        academic_term_id: termId.value || undefined,
        classroom_id: classroomId.value || undefined,
    }, { preserveState: true });
};

const box = 'rounded-lg border border-gray-200 p-4 dark:border-gray-700';
const field = 'w-full rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900';
</script>

<template>
    <Head title="Analitik &amp; Laporan" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Analitik &amp; Laporan Sekolah</h2>
                <a :href="exportUrl" class="rounded-md bg-indigo-600 px-4 py-1.5 text-sm text-white hover:bg-indigo-700">Ekspor CSV</a>
            </div>
        </template>

        <div class="mx-auto max-w-5xl space-y-6 px-4 py-6 text-gray-800 dark:text-gray-200">
            <section :class="box" class="grid gap-3 sm:grid-cols-3">
                <select v-model="termId" :class="field" @change="apply">
                    <option value="">Semua Semester</option>
                    <option v-for="t in terms" :key="t.id" :value="t.id">{{ t.year_name }} · Sem {{ t.semester }}</option>
                </select>
                <select v-model="classroomId" :class="field" @change="apply">
                    <option value="">Semua Kelas</option>
                    <option v-for="c in classrooms" :key="c.id" :value="c.id">{{ c.year_name }} · {{ c.name }}</option>
                </select>
            </section>

            <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div :class="box">
                    <p class="text-xs text-gray-500">Siswa Aktif</p>
                    <p class="mt-1 text-2xl font-bold">{{ summary.active_students }}</p>
                    <p class="mt-1 text-xs text-gray-400">Sumber: keanggotaan kelas aktif.</p>
                </div>
                <div :class="box">
                    <p class="text-xs text-gray-500">Tingkat Kehadiran</p>
                    <p class="mt-1 text-2xl font-bold">{{ summary.attendance_rate !== null ? summary.attendance_rate + '%' : 'Belum ada data' }}</p>
                    <p class="mt-1 text-xs text-gray-400">Rumus: Hadir / Total catatan ({{ summary.attendance_records }}).</p>
                </div>
                <div :class="box">
                    <p class="text-xs text-gray-500">Rata-rata Ujian</p>
                    <p class="mt-1 text-2xl font-bold">{{ summary.exam_average ?? 'Belum ada data' }}</p>
                    <p class="mt-1 text-xs text-gray-400">Rumus: AVG(total_score) percobaan terkumpul.</p>
                </div>
                <div :class="box">
                    <p class="text-xs text-gray-500">Rata-rata Raport</p>
                    <p class="mt-1 text-2xl font-bold">{{ summary.report_average ?? 'Belum ada data' }}</p>
                    <p class="mt-1 text-xs text-gray-400">Rumus: AVG(final_average) pada semester terpilih.</p>
                </div>
                <div :class="box">
                    <p class="text-xs text-gray-500">Pengumpulan Tugas</p>
                    <p class="mt-1 text-2xl font-bold">{{ summary.submissions_count }}</p>
                    <p class="mt-1 text-xs text-gray-400">Jumlah submission tercatat.</p>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
