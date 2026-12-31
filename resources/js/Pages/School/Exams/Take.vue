<script setup>
import { computed, onBeforeUnmount, reactive, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import axios from 'axios';
import { field, primary, secondary } from './questionMeta';

const props = defineProps({ exam: Object, attempt: Object, questions: Array, answers: Object });

const localAnswers = reactive({ ...(props.answers || {}) });
const saveStatus = ref('Tersimpan');
const confirming = ref(false);
const submitting = ref(false);
const active = computed(() => props.attempt.status === 'in_progress');
const answered = computed(() => props.questions.filter(q => String(localAnswers[q.id] ?? '').trim()).length);

const now = ref(Date.now());
const timer = setInterval(() => (now.value = Date.now()), 1000);
onBeforeUnmount(() => clearInterval(timer));
const remaining = computed(() => {
    const s = Math.max(0, Math.floor((new Date(props.attempt.expires_at) - now.value) / 1000));
    return [s / 3600, (s % 3600) / 60, s % 60].map(n => String(Math.floor(n)).padStart(2, '0')).join(':');
});

const pending = new Set();
const autosave = id => {
    saveStatus.value = 'Menyimpan...';
    const request = axios
        .post(route('school.exams.autosave', props.attempt.id), { question_id: id, answer_text: localAnswers[id] ?? '' })
        .then(() => (saveStatus.value = 'Tersimpan'))
        .catch(() => (saveStatus.value = 'Gagal menyimpan (cek koneksi)'))
        .finally(() => pending.delete(request));
    pending.add(request);
};

const submitExam = async () => {
    submitting.value = true;
    await Promise.all(pending);
    router.post(route('school.exams.submit', props.attempt.id), {}, { onFinish: () => (submitting.value = false) });
};

const choices = q => q.type === 'true_false'
    ? [{ value: 'true', label: 'Benar' }, { value: 'false', label: 'Salah' }]
    : q.type === 'multiple_choice' && q.options ? q.options.map(o => ({ value: o, label: o })) : null;
</script>

<template>
    <Head :title="exam.title" />
    <AuthenticatedLayout>
        <div class="mx-auto max-w-3xl space-y-4 px-4 py-6 text-gray-800 dark:text-gray-200">
            <div class="sticky top-[84px] z-20 flex items-center justify-between gap-3 rounded-2xl bg-blue-600 p-4 text-white shadow-lg">
                <div>
                    <h2 class="font-bold">{{ exam.title }}</h2>
                    <p class="text-xs text-blue-100">{{ answered }} dari {{ questions.length }} dijawab · {{ saveStatus }}</p>
                </div>
                <p v-if="active" class="text-xl font-bold tabular-nums">{{ remaining }}</p>
            </div>

            <p v-if="exam.instructions" class="whitespace-pre-line rounded-2xl bg-blue-50 p-4 text-sm dark:bg-blue-900/20">{{ exam.instructions }}</p>
            <p v-if="!active" class="rounded-2xl bg-emerald-50 p-4 text-sm dark:bg-emerald-900/20">
                Ujian telah dikumpulkan.<span v-if="attempt.total_score !== null"> Skor Anda: <strong>{{ attempt.total_score }}</strong></span>
            </p>

            <section v-for="(q, i) in questions" :key="q.id" class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <p class="text-sm font-semibold">{{ i + 1 }}. {{ q.prompt }} <span class="text-xs font-normal text-gray-500">({{ q.points }} poin)</span></p>
                <div v-if="choices(q)" class="mt-3 space-y-2">
                    <label v-for="c in choices(q)" :key="c.value" class="flex cursor-pointer items-center gap-3 rounded-xl border p-3 text-sm" :class="localAnswers[q.id] === c.value ? 'border-blue-500 bg-blue-50 dark:bg-blue-900/20' : 'border-gray-200 dark:border-gray-700'">
                        <input v-model="localAnswers[q.id]" type="radio" :name="`q_${q.id}`" :value="c.value" :disabled="!active" @change="autosave(q.id)" />
                        {{ c.label }}
                    </label>
                </div>
                <textarea v-else v-model="localAnswers[q.id]" rows="3" placeholder="Tulis jawaban..." class="mt-3" :class="field" :disabled="!active" @change="autosave(q.id)" />
            </section>

            <div v-if="active" class="flex flex-wrap items-center justify-end gap-3">
                <template v-if="confirming">
                    <p class="text-sm">Kumpulkan sekarang? {{ questions.length - answered }} soal belum dijawab.</p>
                    <button type="button" :class="secondary" @click="confirming = false">Periksa lagi</button>
                    <button type="button" :class="primary" :disabled="submitting" @click="submitExam">Ya, kumpulkan</button>
                </template>
                <button v-else type="button" :class="primary" @click="confirming = true">Kumpulkan ujian</button>
            </div>
        </div>
    </AuthenticatedLayout>
</template>