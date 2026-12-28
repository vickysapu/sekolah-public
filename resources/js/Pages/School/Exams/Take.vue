<script setup>
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { reactive, ref } from 'vue';
import axios from 'axios';

const props = defineProps({
    exam: Object,
    attempt: Object,
    questions: Array,
    answers: Object,
});

const localAnswers = reactive({ ...(props.answers || {}) });
const saveStatus = ref('Tersimpan');

const autosave = async (questionId) => {
    saveStatus.value = 'Menyimpan...';
    try {
        await axios.post(route('school.exams.autosave', props.attempt.id), {
            question_id: questionId,
            answer_text: localAnswers[questionId] ?? '',
        });
        saveStatus.value = 'Tersimpan';
    } catch {
        saveStatus.value = 'Gagal menyimpan (cek koneksi)';
    }
};

const submitExam = () => {
    router.post(route('school.exams.submit', props.attempt.id));
};
</script>

<template>
    <Head :title="exam.title" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">{{ exam.title }}</h2>
                <span class="text-xs text-gray-500">Batas waktu server: {{ attempt.expires_at }} · {{ saveStatus }}</span>
            </div>
        </template>

        <div class="mx-auto max-w-3xl space-y-6 px-4 py-6 text-gray-800 dark:text-gray-200">
            <div v-if="attempt.status !== 'in_progress'" class="rounded-lg border border-green-300 bg-green-50 p-4 text-sm dark:bg-green-900/20">
                Ujian telah dikumpulkan ({{ attempt.status }}).
                <span v-if="attempt.total_score !== null">Skor Anda: <strong>{{ attempt.total_score }}</strong></span>
            </div>

            <div v-for="(q, idx) in questions" :key="q.id" class="rounded-lg border border-gray-200 p-4 dark:border-gray-700">
                <p class="text-sm font-medium">{{ idx + 1 }}. {{ q.prompt }} <span class="text-xs text-gray-500">({{ q.points }} poin)</span></p>

                <div v-if="q.type === 'multiple_choice' && q.options" class="mt-2 space-y-1 text-sm">
                    <label v-for="opt in q.options" :key="opt" class="flex items-center gap-2">
                        <input type="radio" :name="'q_' + q.id" :value="opt" v-model="localAnswers[q.id]" :disabled="attempt.status !== 'in_progress'" @change="autosave(q.id)" />
                        <span>{{ opt }}</span>
                    </label>
                </div>

                <div v-else-if="q.type === 'true_false'" class="mt-2 flex gap-4 text-sm">
                    <label class="flex items-center gap-1"><input type="radio" :name="'q_' + q.id" value="true" v-model="localAnswers[q.id]" :disabled="attempt.status !== 'in_progress'" @change="autosave(q.id)" /> Benar</label>
                    <label class="flex items-center gap-1"><input type="radio" :name="'q_' + q.id" value="false" v-model="localAnswers[q.id]" :disabled="attempt.status !== 'in_progress'" @change="autosave(q.id)" /> Salah</label>
                </div>

                <textarea v-else v-model="localAnswers[q.id]" :disabled="attempt.status !== 'in_progress'" @blur="autosave(q.id)" rows="3" class="mt-2 w-full rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900" placeholder="Tulis jawaban..." />
            </div>

            <div v-if="attempt.status === 'in_progress'" class="flex justify-end">
                <button @click="submitExam" class="rounded-md bg-indigo-600 px-5 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                    Kumpulkan Ujian
                </button>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
