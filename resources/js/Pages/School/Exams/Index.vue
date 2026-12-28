<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { reactive } from 'vue';

defineProps({
    canManage: Boolean,
    isStudent: Boolean,
    subjects: Array,
    questions: Array,
    classSubjects: Array,
    exams: Array,
});

const qForm = useForm({
    subject_id: '',
    topic: '',
    difficulty: 'medium',
    type: 'multiple_choice',
    prompt: '',
    options: ['A', 'B', 'C', 'D'],
    correct_answer: '',
    points: 10,
});

const eForm = useForm({
    class_subject_id: '',
    title: '',
    instructions: '',
    starts_at: '',
    ends_at: '',
    duration_minutes: 60,
    randomize_questions: true,
    publish_results: true,
    question_ids: [],
});

const essayForms = reactive({});
const getEssayForm = (ans) => {
    if (!essayForms[ans.id]) {
        essayForms[ans.id] = useForm({ score: ans.score ?? '', feedback: '' });
    }
    return essayForms[ans.id];
};

const saveQ = () => qForm.post(route('school.exams.questions.store'), { preserveScroll: true, onSuccess: () => qForm.reset('prompt', 'correct_answer') });
const saveE = () => eForm.post(route('school.exams.store'), { preserveScroll: true, onSuccess: () => eForm.reset('title', 'instructions', 'question_ids') });
const gradeEssay = (ans) => getEssayForm(ans).post(route('school.exams.essay.grade', ans.id), { preserveScroll: true });

const box = 'rounded-lg border border-gray-200 p-4 dark:border-gray-700';
const field = 'w-full rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900';
const btn = 'rounded-md bg-indigo-600 px-4 py-1.5 text-sm text-white hover:bg-indigo-700 disabled:opacity-50';
</script>

<template>
    <Head title="Ujian Online &amp; Bank Soal" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Ujian Online &amp; Bank Soal</h2>
        </template>

        <div class="mx-auto max-w-5xl space-y-6 px-4 py-6 text-gray-800 dark:text-gray-200">
            <div v-if="usePage().props.flash?.status" class="text-sm text-green-600">{{ usePage().props.flash.status }}</div>

            <div v-if="canManage" class="grid gap-6 lg:grid-cols-2">
                <section :class="box">
                    <h3 class="font-semibold">Tambah bank soal</h3>
                    <form @submit.prevent="saveQ" class="mt-3 space-y-2">
                        <select v-model="qForm.subject_id" :class="field">
                            <option value="" disabled>Pilih mata pelajaran</option>
                            <option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.name }}</option>
                        </select>
                        <div class="grid grid-cols-3 gap-2">
                            <select v-model="qForm.type" :class="field">
                                <option value="multiple_choice">Pilihan Ganda</option>
                                <option value="true_false">Benar / Salah</option>
                                <option value="short_answer">Isian Singkat</option>
                                <option value="essay">Esai</option>
                            </select>
                            <select v-model="qForm.difficulty" :class="field">
                                <option value="easy">Mudah</option>
                                <option value="medium">Sedang</option>
                                <option value="hard">Sulit</option>
                            </select>
                            <input v-model.number="qForm.points" type="number" step="0.5" placeholder="Poin" :class="field" />
                        </div>
                        <textarea v-model="qForm.prompt" rows="2" placeholder="Pertanyaan..." :class="field" />
                        <InputError :message="qForm.errors.prompt" />
                        <input v-if="qForm.type !== 'essay'" v-model="qForm.correct_answer" placeholder="Kunci jawaban" :class="field" />
                        <button :disabled="qForm.processing" :class="btn">Simpan soal</button>
                    </form>
                </section>

                <section :class="box">
                    <h3 class="font-semibold">Buat ujian baru</h3>
                    <form @submit.prevent="saveE" class="mt-3 space-y-2">
                        <select v-model="eForm.class_subject_id" :class="field">
                            <option value="" disabled>Pilih Kelas &amp; Mapel</option>
                            <option v-for="cs in classSubjects" :key="cs.id" :value="cs.id">{{ cs.label }}</option>
                        </select>
                        <input v-model="eForm.title" placeholder="Judul ujian" :class="field" />
                        <div class="grid grid-cols-3 gap-2">
                            <input v-model="eForm.starts_at" type="datetime-local" :class="field" />
                            <input v-model="eForm.ends_at" type="datetime-local" :class="field" />
                            <input v-model.number="eForm.duration_minutes" type="number" min="1" placeholder="Menit" :class="field" />
                        </div>
                        <div class="max-h-28 overflow-y-auto rounded border p-2 text-xs dark:border-gray-700">
                            <label v-for="q in questions" :key="q.id" class="flex items-center gap-2 py-0.5">
                                <input type="checkbox" :value="q.id" v-model="eForm.question_ids" />
                                <span>[{{ q.subject }} · {{ q.type }}] {{ q.prompt }}</span>
                            </label>
                        </div>
                        <InputError :message="eForm.errors.question_ids" />
                        <div class="flex gap-4 text-xs">
                            <label class="flex items-center gap-1"><input type="checkbox" v-model="eForm.randomize_questions" /> Acak soal</label>
                            <label class="flex items-center gap-1"><input type="checkbox" v-model="eForm.publish_results" /> Publikasikan nilai</label>
                        </div>
                        <button :disabled="eForm.processing" :class="btn">Terbitkan ujian</button>
                    </form>
                </section>
            </div>

            <section :class="box">
                <h3 class="font-semibold">Daftar ujian</h3>
                <div class="mt-3 space-y-4 text-sm">
                    <div v-for="e in exams" :key="e.id" class="rounded border border-gray-200 p-3 dark:border-gray-700">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-medium">{{ e.title }}</p>
                                <p class="text-xs text-gray-500">{{ e.classroom }} · {{ e.subject }} · {{ e.starts_at }} s/d {{ e.ends_at }} ({{ e.duration_minutes }} menit)</p>
                            </div>
                            <Link v-if="isStudent" :href="route('school.exams.start', e.id)" :class="btn">Buka Ujian</Link>
                        </div>

                        <div v-if="e.attempts.length" class="mt-3 space-y-2 border-t pt-2 dark:border-gray-700">
                            <div v-for="a in e.attempts" :key="a.id" class="rounded bg-gray-50 p-2 text-xs dark:bg-gray-800">
                                <p>{{ a.student_name || 'Percobaan Anda' }} — Status: {{ a.status }} <span v-if="a.total_score !== null">· Skor: {{ a.total_score }}</span></p>
                                <div v-for="ans in a.essay_answers" :key="ans.id" class="mt-2 border-t pt-2 dark:border-gray-700">
                                    <p class="font-medium">Esai: {{ ans.prompt }}</p>
                                    <p>Jawaban: {{ ans.answer_text || '-' }}</p>
                                    <form @submit.prevent="gradeEssay(ans)" class="mt-1 flex gap-2">
                                        <input v-model.number="getEssayForm(ans).score" type="number" step="0.5" :max="ans.max_points" placeholder="Skor" class="w-24 rounded border-gray-300 text-xs dark:border-gray-700 dark:bg-gray-900" />
                                        <input v-model="getEssayForm(ans).feedback" placeholder="Catatan..." :class="field" />
                                        <button :class="btn">Simpan</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    <p v-if="!exams.length" class="py-3 text-gray-500">Belum ada ujian.</p>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
