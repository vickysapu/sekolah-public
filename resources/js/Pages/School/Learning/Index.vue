<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { reactive } from 'vue';

defineProps({
    canManage: Boolean,
    isStudent: Boolean,
    classSubjects: Array,
    materials: Array,
    assignments: Array,
});

const matForm = useForm({
    class_subject_id: '',
    title: '',
    topic: '',
    content: '',
    status: 'published',
    publish_at: '',
    attachment: null,
});

const assignForm = useForm({
    class_subject_id: '',
    title: '',
    instructions: '',
    rubric: '',
    max_score: 100,
    due_at: '',
    allow_late: false,
    allow_resubmit: false,
});

const subForms = reactive({});
const getSubForm = (id) => {
    if (!subForms[id]) {
        subForms[id] = useForm({ answer_text: '', file: null });
    }
    return subForms[id];
};

const gradeForms = reactive({});
const getGradeForm = (s) => {
    if (!gradeForms[s.id]) {
        gradeForms[s.id] = useForm({ score: s.score ?? '', feedback: s.feedback ?? '' });
    }
    return gradeForms[s.id];
};

const saveMat = () => matForm.post(route('school.learning.materials.store'), { preserveScroll: true, onSuccess: () => matForm.reset() });
const saveAssign = () => assignForm.post(route('school.learning.assignments.store'), { preserveScroll: true, onSuccess: () => assignForm.reset() });
const submitWork = (id) => getSubForm(id).post(route('school.learning.assignments.submit', id), { preserveScroll: true });
const saveGrade = (s) => getGradeForm(s).post(route('school.learning.submissions.grade', s.id), { preserveScroll: true });

const box = 'rounded-lg border border-gray-200 p-4 dark:border-gray-700';
const field = 'w-full rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900';
const btn = 'rounded-md bg-indigo-600 px-4 py-1.5 text-sm text-white hover:bg-indigo-700 disabled:opacity-50';
</script>

<template>
    <Head title="Materi &amp; Tugas" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Materi &amp; Tugas Pembelajaran</h2>
        </template>

        <div class="mx-auto max-w-5xl space-y-6 px-4 py-6 text-gray-800 dark:text-gray-200">
            <div v-if="usePage().props.flash?.status" class="text-sm text-green-600">{{ usePage().props.flash.status }}</div>

            <div v-if="canManage" class="grid gap-6 lg:grid-cols-2">
                <section :class="box">
                    <h3 class="font-semibold">Buat materi baru</h3>
                    <form @submit.prevent="saveMat" class="mt-3 space-y-2">
                        <select v-model="matForm.class_subject_id" :class="field">
                            <option value="" disabled>Pilih Kelas &amp; Mapel</option>
                            <option v-for="cs in classSubjects" :key="cs.id" :value="cs.id">{{ cs.label }}</option>
                        </select>
                        <input v-model="matForm.title" placeholder="Judul materi" :class="field" />
                        <InputError :message="matForm.errors.title" />
                        <input v-model="matForm.topic" placeholder="Topik / Bab" :class="field" />
                        <textarea v-model="matForm.content" rows="3" placeholder="Ringkasan / isi materi" :class="field" />
                        <div class="grid grid-cols-2 gap-2">
                            <select v-model="matForm.status" :class="field">
                                <option value="draft">Draft</option>
                                <option value="published">Publikasikan</option>
                            </select>
                            <input v-model="matForm.publish_at" type="datetime-local" :class="field" />
                        </div>
                        <input type="file" @change="(e) => (matForm.attachment = e.target.files[0])" class="text-sm" />
                        <button :disabled="matForm.processing" :class="btn">Simpan materi</button>
                    </form>
                </section>

                <section :class="box">
                    <h3 class="font-semibold">Buat tugas baru</h3>
                    <form @submit.prevent="saveAssign" class="mt-3 space-y-2">
                        <select v-model="assignForm.class_subject_id" :class="field">
                            <option value="" disabled>Pilih Kelas &amp; Mapel</option>
                            <option v-for="cs in classSubjects" :key="cs.id" :value="cs.id">{{ cs.label }}</option>
                        </select>
                        <input v-model="assignForm.title" placeholder="Judul tugas" :class="field" />
                        <textarea v-model="assignForm.instructions" rows="2" placeholder="Instruksi pengerjaan" :class="field" />
                        <input v-model="assignForm.rubric" placeholder="Rubrik singkat (opsional)" :class="field" />
                        <div class="grid grid-cols-2 gap-2">
                            <input v-model.number="assignForm.max_score" type="number" min="1" :class="field" />
                            <input v-model="assignForm.due_at" type="datetime-local" :class="field" />
                        </div>
                        <div class="flex gap-4 text-xs">
                            <label class="flex items-center gap-1"><input type="checkbox" v-model="assignForm.allow_late" /> Izinkan terlambat</label>
                            <label class="flex items-center gap-1"><input type="checkbox" v-model="assignForm.allow_resubmit" /> Izinkan kirim ulang</label>
                        </div>
                        <button :disabled="assignForm.processing" :class="btn">Terbitkan tugas</button>
                    </form>
                </section>
            </div>

            <section :class="box">
                <h3 class="font-semibold">Daftar materi</h3>
                <div class="mt-3 divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    <div v-for="m in materials" :key="m.id" class="py-3">
                        <p class="font-medium">{{ m.title }} <span class="text-xs text-gray-500">({{ m.classroom }} · {{ m.subject }} · {{ m.status }})</span></p>
                        <p v-if="m.content" class="mt-1 text-gray-600 dark:text-gray-300">{{ m.content }}</p>
                        <a v-if="m.attachment_url" :href="m.attachment_url" class="mt-1 inline-block text-xs text-indigo-600 underline">Unduh lampiran</a>
                    </div>
                    <p v-if="!materials.length" class="py-3 text-gray-500">Belum ada materi tersedia.</p>
                </div>
            </section>

            <section :class="box">
                <h3 class="font-semibold">Daftar tugas</h3>
                <div class="mt-3 space-y-4 text-sm">
                    <div v-for="a in assignments" :key="a.id" class="rounded border border-gray-200 p-3 dark:border-gray-700">
                        <p class="font-medium">{{ a.title }} <span class="text-xs text-gray-500">({{ a.classroom }} · {{ a.subject }} · Tenggat: {{ a.due_at }})</span></p>
                        <p class="mt-1">{{ a.instructions }}</p>

                        <form v-if="isStudent" @submit.prevent="submitWork(a.id)" class="mt-3 space-y-2 border-t pt-2 dark:border-gray-700">
                            <textarea v-model="getSubForm(a.id).answer_text" rows="2" placeholder="Tulis jawaban Anda..." :class="field" />
                            <input type="file" @change="(e) => (getSubForm(a.id).file = e.target.files[0])" class="text-xs" />
                            <InputError :message="getSubForm(a.id).errors.assignment || getSubForm(a.id).errors.answer_text" />
                            <button :disabled="getSubForm(a.id).processing" :class="btn">Kirim jawaban</button>
                        </form>

                        <div v-if="a.submissions.length" class="mt-3 space-y-2 border-t pt-2 dark:border-gray-700">
                            <div v-for="s in a.submissions" :key="s.id" class="rounded bg-gray-50 p-2 dark:bg-gray-800">
                                <p class="text-xs font-medium">{{ s.student_name || 'Jawaban Anda' }} — Status: {{ s.status }} (Revisi #{{ s.revision_number }}) <span v-if="s.score !== null">· Nilai: {{ s.score }}</span></p>
                                <p v-if="s.answer_text" class="mt-1 text-xs">{{ s.answer_text }}</p>
                                <a v-if="s.file_url" :href="s.file_url" class="text-xs text-indigo-600 underline">File jawaban</a>
                                <p v-if="s.feedback" class="mt-1 text-xs text-gray-500">Catatan guru: {{ s.feedback }}</p>

                                <form v-if="canManage" @submit.prevent="saveGrade(s)" class="mt-2 flex gap-2">
                                    <input v-model.number="getGradeForm(s).score" type="number" step="0.5" placeholder="Nilai" class="w-24 rounded border-gray-300 text-xs dark:border-gray-700 dark:bg-gray-900" />
                                    <input v-model="getGradeForm(s).feedback" placeholder="Umpan balik..." :class="field" />
                                    <button :class="btn">Nilai</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <p v-if="!assignments.length" class="py-3 text-gray-500">Belum ada tugas.</p>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
