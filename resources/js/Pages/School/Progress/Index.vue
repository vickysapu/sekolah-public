<script setup>
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

defineProps({ students: Array, selectedId: Number, studentName: String, summary: Array });

const pick = (e) => router.get(route('school.progress.index'), { student_id: e.target.value });
</script>

<template>
    <Head title="Progres Belajar" />
    <AuthenticatedLayout>
        <div class="mx-auto max-w-3xl space-y-4 px-4 py-6 text-sm text-slate-800 dark:text-slate-200">
            <h1 class="text-xl font-semibold">Progres belajar</h1>
            <select v-if="students.length" :value="selectedId ?? ''" aria-label="Murid" class="w-full rounded-lg border-slate-300 text-sm dark:border-slate-600 dark:bg-slate-900" @change="pick">
                <option value="" disabled>Pilih murid</option>
                <option v-for="s in students" :key="s.id" :value="s.id">{{ s.name }}</option>
            </select>
            <p v-if="studentName" class="font-semibold">{{ studentName }}</p>
            <div v-for="s in summary" :key="s.subject_id" class="border-t border-slate-200 pt-3 dark:border-slate-700">
                <p class="font-semibold">{{ s.subject_name }}</p>
                <p>Rata-rata: {{ s.average_grade ?? '-' }} · Tugas terkumpul: {{ s.submissions_count }} · Poin ujian: {{ s.exam_points ?? '-' }}</p>
                <p class="text-slate-500">{{ s.recommendation }}</p>
            </div>
            <p v-if="selectedId && !summary.length" class="text-slate-500">Belum ada mata pelajaran.</p>
        </div>
    </AuthenticatedLayout>
</template>
