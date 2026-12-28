<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { reactive } from 'vue';

defineProps({
    canManage: Boolean,
    canCorrect: Boolean,
    isStudent: Boolean,
    terms: Array,
    classSubjects: Array,
    components: Array,
    grades: Array,
    reportCards: Array,
});

const compForm = useForm({ academic_term_id: '', class_subject_id: '', name: '', weight: 30 });
const gradeForm = useForm({ grade_component_id: '', student_member_id: '', score: '', note: '' });
const correctForms = reactive({});
const getCorrectForm = (g) => {
    if (!correctForms[g.id]) {
        correctForms[g.id] = useForm({ score: g.score, reason: '' });
    }
    return correctForms[g.id];
};

const saveComp = () => compForm.post(route('school.grades.components.store'), { preserveScroll: true, onSuccess: () => compForm.reset('name') });
const saveGrade = () => gradeForm.post(route('school.grades.store'), { preserveScroll: true, onSuccess: () => gradeForm.reset('score', 'note') });
const saveCorrection = (g) => getCorrectForm(g).post(route('school.grades.correct', g.id), { preserveScroll: true });

const box = 'rounded-lg border border-gray-200 p-4 dark:border-gray-700';
const field = 'w-full rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900';
const btn = 'rounded-md bg-indigo-600 px-4 py-1.5 text-sm text-white hover:bg-indigo-700 disabled:opacity-50';
</script>

<template>
    <Head title="Absensi, Nilai &amp; Raport" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Absensi, Nilai &amp; Raport</h2>
        </template>

        <div class="mx-auto max-w-5xl space-y-6 px-4 py-6 text-gray-800 dark:text-gray-200">
            <div v-if="usePage().props.flash?.status" class="text-sm text-green-600">{{ usePage().props.flash.status }}</div>

            <div v-if="canManage" class="grid gap-6 lg:grid-cols-2">
                <section :class="box">
                    <h3 class="font-semibold">Komponen &amp; bobot penilaian</h3>
                    <form @submit.prevent="saveComp" class="mt-3 space-y-2">
                        <select v-model="compForm.academic_term_id" :class="field">
                            <option value="" disabled>Pilih Semester</option>
                            <option v-for="t in terms" :key="t.id" :value="t.id">{{ t.year_name }} · Sem {{ t.semester }}</option>
                        </select>
                        <select v-model="compForm.class_subject_id" :class="field">
                            <option value="" disabled>Pilih Kelas &amp; Mapel</option>
                            <option v-for="cs in classSubjects" :key="cs.id" :value="cs.id">{{ cs.label }}</option>
                        </select>
                        <div class="grid grid-cols-2 gap-2">
                            <input v-model="compForm.name" placeholder="Nama (UTS/UAS/Tugas)" :class="field" />
                            <input v-model.number="compForm.weight" type="number" min="1" max="100" :class="field" />
                        </div>
                        <InputError :message="compForm.errors.weight" />
                        <button :disabled="compForm.processing" :class="btn">Tambah komponen</button>
                    </form>
                </section>

                <section :class="box">
                    <h3 class="font-semibold">Input nilai komponen</h3>
                    <form @submit.prevent="saveGrade" class="mt-3 space-y-2">
                        <select v-model="gradeForm.grade_component_id" :class="field">
                            <option value="" disabled>Pilih Komponen</option>
                            <option v-for="c in components" :key="c.id" :value="c.id">{{ c.subject }} — {{ c.name }} ({{ c.weight }}%)</option>
                        </select>
                        <input v-model.number="gradeForm.student_member_id" type="number" placeholder="ID Anggota Siswa" :class="field" />
                        <input v-model.number="gradeForm.score" type="number" step="0.5" min="0" max="100" placeholder="Nilai (0-100)" :class="field" />
                        <InputError :message="gradeForm.errors.grade || gradeForm.errors.student_member_id" />
                        <button :disabled="gradeForm.processing" :class="btn">Simpan nilai</button>
                    </form>
                </section>
            </div>

            <section :class="box">
                <h3 class="font-semibold">Daftar nilai</h3>
                <table class="mt-3 min-w-full text-left text-sm">
                    <tbody>
                        <tr v-for="g in grades" :key="g.id" class="border-t border-gray-200 dark:border-gray-700">
                            <td class="py-2">{{ g.student_name }}</td>
                            <td>{{ g.subject }} · {{ g.component }}</td>
                            <td class="font-medium">{{ g.score }}</td>
                            <td>{{ g.is_published ? 'Terpublikasi' : 'Draft' }}</td>
                            <td v-if="canCorrect">
                                <form @submit.prevent="saveCorrection(g)" class="flex gap-2">
                                    <input v-model.number="getCorrectForm(g).score" type="number" step="0.5" class="w-20 rounded border-gray-300 text-xs dark:border-gray-700 dark:bg-gray-900" />
                                    <input v-model="getCorrectForm(g).reason" placeholder="Alasan koreksi..." class="rounded border-gray-300 text-xs dark:border-gray-700 dark:bg-gray-900" />
                                    <button class="text-xs text-indigo-600 underline">Koreksi</button>
                                </form>
                            </td>
                        </tr>
                        <tr v-if="!grades.length"><td class="py-3 text-gray-500">Belum ada nilai.</td></tr>
                    </tbody>
                </table>
            </section>

            <section :class="box">
                <h3 class="font-semibold">Raport digital</h3>
                <div class="mt-3 divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    <div v-for="r in reportCards" :key="r.id" class="flex items-center justify-between py-2">
                        <div>
                            <p class="font-medium">{{ r.student_name }} — {{ r.classroom }} ({{ r.term }})</p>
                            <p class="text-xs text-gray-500">Rata-rata: {{ r.final_average }} · Status: {{ r.status }}</p>
                        </div>
                        <a :href="r.pdf_url" class="text-xs text-indigo-600 underline">Unduh PDF</a>
                    </div>
                    <p v-if="!reportCards.length" class="py-3 text-gray-500">Belum ada raport.</p>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
