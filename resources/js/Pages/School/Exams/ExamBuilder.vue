<script setup>
import { computed, ref, watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import { types, levels, field, primary, secondary } from './questionMeta';

const props = defineProps({ classSubjects: Array, questions: Array });
const emit = defineEmits(['close']);

const form = useForm({ class_subject_id: '', title: '', instructions: '', starts_at: '', ends_at: '', duration_minutes: 60, randomize_questions: true, publish_results: true, question_ids: [] });
const step = ref(1);
const search = ref('');
const steps = ['Informasi', 'Pilih soal', 'Jadwal'];

const available = computed(() => {
    const subject = props.classSubjects.find(c => c.id === form.class_subject_id)?.subject_id;
    return props.questions.filter(q => q.subject_id === subject);
});
const shown = computed(() => available.value.filter(q => q.prompt.toLowerCase().includes(search.value.toLowerCase())));
const points = computed(() => available.value.filter(q => form.question_ids.includes(q.id)).reduce((sum, q) => sum + Number(q.points), 0));
watch(() => form.class_subject_id, () => (form.question_ids = []));

const canNext = computed(() => step.value === 1 ? form.class_subject_id && form.title.trim() : form.question_ids.length > 0);
const submit = () => {
    if (step.value < 3) {
        if (canNext.value) step.value++;
        return;
    }
    form.post(route('school.exams.store'), { preserveScroll: true, onSuccess: () => emit('close') });
};
</script>

<template>
    <Teleport to="body">
        <div class="fixed inset-0 z-[9999] flex overflow-y-auto bg-slate-950/50 p-4 backdrop-blur-sm">
            <form class="m-auto w-full max-w-3xl overflow-hidden rounded-3xl bg-white shadow-2xl dark:bg-gray-800" @submit.prevent="submit">
                <header class="bg-blue-600 px-6 py-5 text-white">
                    <h3 class="text-lg font-bold">{{ form.title || 'Ujian baru' }}</h3>
                    <p class="mt-1 text-sm text-blue-100">{{ form.question_ids.length }} soal, {{ points }} poin, {{ form.duration_minutes }} menit</p>
                    <ol class="mt-4 grid grid-cols-3 gap-2">
                        <li v-for="(name, i) in steps" :key="name" class="border-t-4 pt-2 text-xs font-semibold" :class="step > i ? 'border-white' : 'border-blue-400 text-blue-200'">{{ i + 1 }}. {{ name }}</li>
                    </ol>
                </header>

                <div class="space-y-4 p-6">
                    <template v-if="step === 1">
                        <select v-model="form.class_subject_id" :class="field" aria-label="Kelas dan mapel">
                            <option value="" disabled>Pilih kelas dan mata pelajaran</option>
                            <option v-for="c in classSubjects" :key="c.id" :value="c.id">{{ c.label }}</option>
                        </select>
                        <input v-model="form.title" placeholder="Judul ujian, misalnya UTS Matematika" :class="field" />
                        <textarea v-model="form.instructions" rows="4" placeholder="Petunjuk untuk siswa (opsional)" :class="field" />
                    </template>

                    <template v-else-if="step === 2">
                        <div class="flex flex-wrap gap-2">
                            <input v-model="search" type="search" placeholder="Cari soal..." :class="field" class="min-w-0 flex-1" @keydown.enter.prevent />
                            <button type="button" :class="secondary" @click="form.question_ids = [...new Set([...form.question_ids, ...shown.map(q => q.id)])]">Pilih semua</button>
                        </div>
                        <div class="max-h-80 space-y-2 overflow-y-auto pr-1">
                            <label v-for="q in shown" :key="q.id" class="flex cursor-pointer items-start gap-3 rounded-xl border p-3" :class="form.question_ids.includes(q.id) ? 'border-blue-500 bg-blue-50 dark:bg-blue-900/20' : 'border-gray-200 dark:border-gray-700'">
                                <input v-model="form.question_ids" type="checkbox" :value="q.id" class="mt-1 rounded" />
                                <span class="min-w-0 flex-1 text-sm text-gray-800 dark:text-gray-100">
                                    {{ q.prompt }}
                                    <span class="mt-1 block text-xs text-gray-500">{{ types[q.type]?.label }} · {{ levels[q.difficulty]?.label }} · {{ q.points }} poin</span>
                                </span>
                            </label>
                            <p v-if="!shown.length" class="py-8 text-center text-sm text-gray-500">
                                Tidak ada soal untuk ditampilkan.
                                <Link :href="route('school.question-bank.index')" class="font-semibold text-blue-600">Buka bank soal</Link>
                            </p>
                        </div>
                    </template>

                    <template v-else>
                        <div class="grid gap-3 sm:grid-cols-3">
                            <label class="text-xs font-semibold text-gray-500">Mulai<input v-model="form.starts_at" type="datetime-local" :class="field" class="mt-1" required /></label>
                            <label class="text-xs font-semibold text-gray-500">Selesai<input v-model="form.ends_at" type="datetime-local" :class="field" class="mt-1" required /></label>
                            <label class="text-xs font-semibold text-gray-500">Durasi (menit)<input v-model.number="form.duration_minutes" type="number" min="1" max="480" :class="field" class="mt-1" required /></label>
                        </div>
                        <label v-for="o in [['randomize_questions', 'Acak urutan soal', 'Tiap siswa mendapat urutan berbeda.'], ['publish_results', 'Publikasikan nilai', 'Siswa dapat melihat skornya.']]" :key="o[0]" class="flex items-center justify-between gap-3 rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                            <span class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ o[1] }}<span class="block text-xs font-normal text-gray-500">{{ o[2] }}</span></span>
                            <input v-model="form[o[0]]" type="checkbox" class="h-5 w-5 rounded text-blue-600" />
                        </label>
                    </template>

                    <InputError v-for="(message, key) in form.errors" :key="key" :message="message" />
                </div>

                <footer class="flex justify-between gap-3 border-t border-gray-100 p-5 dark:border-gray-700">
                    <button type="button" :class="secondary" @click="step === 1 ? emit('close') : step--">{{ step === 1 ? 'Batal' : 'Kembali' }}</button>
                    <button :class="primary" :disabled="form.processing || (step < 3 && !canNext)">{{ step < 3 ? 'Lanjut' : 'Terbitkan ujian' }}</button>
                </footer>
            </form>
        </div>
    </Teleport>
</template>