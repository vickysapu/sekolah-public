<script setup>
import { computed, ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import DataList from '@/Components/Academic/DataList.vue';
import { useSearchPagination } from '@/Composables/useSearchPagination';
import { types, levels, field, primary, secondary } from './questionMeta';

const props = defineProps({ subjects: Array, questions: Array });

const typeFilter = ref('');
const levelFilter = ref('');
const list = useSearchPagination(
    () => (props.questions ?? []).filter(q =>
        (!typeFilter.value || q.type === typeFilter.value) && (!levelFilter.value || q.difficulty === levelFilter.value)),
    ['prompt', 'topic', 'subject']
);
const count = type => (props.questions ?? []).filter(q => q.type === type).length;

const form = useForm({ subject_id: '', topic: '', difficulty: 'medium', type: 'multiple_choice', prompt: '', options: ['', '', '', ''], correct_answer: '', points: 10 });
const correct = ref(0);
const show = ref(false);
const letters = ['A', 'B', 'C', 'D'];

const open = () => {
    form.reset();
    form.clearErrors();
    correct.value = 0;
    show.value = true;
};
const setType = type => {
    form.type = type;
    form.correct_answer = type === 'true_false' ? 'true' : '';
};
const save = () => form
    .transform(data => data.type === 'multiple_choice'
        ? { ...data, correct_answer: data.options[correct.value] }
        : { ...data, options: null })
    .post(route('school.exams.questions.store'), { preserveScroll: true, onSuccess: () => (show.value = false) });
</script>

<template>
    <Head title="Bank Soal" />
    <AuthenticatedLayout>
        <div class="mx-auto max-w-[1600px] space-y-5 px-4 py-6 sm:px-6 lg:px-9">
            <p v-if="usePage().props.flash?.status" role="status" class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">{{ usePage().props.flash.status }}</p>

            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <button v-for="(t, key) in types" :key="key" type="button" :aria-pressed="typeFilter === key" class="flex items-center gap-3 rounded-2xl border bg-white p-4 text-left dark:bg-gray-800" :class="typeFilter === key ? 'border-blue-500 ring-2 ring-blue-100 dark:ring-blue-900' : 'border-gray-100 dark:border-gray-700'" @click="typeFilter = typeFilter === key ? '' : key">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl text-lg font-bold" :class="t.tone">{{ t.icon }}</span>
                    <span>
                        <span class="block text-xl font-bold text-gray-900 dark:text-white">{{ count(key) }}</span>
                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ t.label }}</span>
                    </span>
                </button>
            </div>

            <div class="flex gap-2">
                <button v-for="(l, key) in { '': { label: 'Semua tingkat' }, ...levels }" :key="key" type="button" class="rounded-full px-3 py-1.5 text-xs font-semibold" :class="levelFilter === key ? 'bg-blue-600 text-white' : 'bg-white text-gray-500 dark:bg-gray-800 dark:text-gray-300'" @click="levelFilter = key">{{ l.label }}</button>
            </div>

            <DataList :list="list" title="Bank Soal" description="Kumpulan soal yang dapat dipakai saat membuat ujian." add-label="Tambah Soal" search-placeholder="Cari pertanyaan, topik, atau mapel..." unit="soal" @add="open">
                <template #default="{ item }">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl font-bold" :class="types[item.type]?.tone">{{ types[item.type]?.icon }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ item.prompt }}</p>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ item.subject }}<span v-if="item.topic"> · {{ item.topic }}</span> · {{ types[item.type]?.label }}</p>
                        <div v-if="item.type === 'multiple_choice' && item.options" class="mt-2 flex flex-wrap gap-2">
                            <span v-for="o in item.options" :key="o" class="rounded-lg border px-2.5 py-1 text-xs" :class="o === item.correct_answer ? 'border-emerald-300 bg-emerald-50 font-semibold text-emerald-700 dark:border-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300' : 'border-gray-200 text-gray-500 dark:border-gray-600 dark:text-gray-400'">{{ o }}<span v-if="o === item.correct_answer"> ✓</span></span>
                        </div>
                        <p v-else-if="item.correct_answer" class="mt-2 text-xs text-emerald-700 dark:text-emerald-400">Kunci: {{ item.type === 'true_false' ? (item.correct_answer === 'true' ? 'Benar' : 'Salah') : item.correct_answer }}</p>
                    </div>
                    <div class="shrink-0 text-right">
                        <p class="text-sm font-bold text-gray-800 dark:text-gray-100">{{ item.points }} poin</p>
                        <div class="mt-1 flex justify-end gap-0.5" :title="levels[item.difficulty]?.label">
                            <span v-for="n in 3" :key="n" class="h-1.5 w-4 rounded-full" :class="n <= levels[item.difficulty]?.bars ? levels[item.difficulty].color : 'bg-gray-200 dark:bg-gray-600'" />
                        </div>
                        <p class="mt-1 text-[11px] text-gray-500">{{ levels[item.difficulty]?.label }}</p>
                    </div>
                </template>
            </DataList>
        </div>

        <Teleport to="body">
            <div v-if="show" class="fixed inset-0 z-[9999] flex overflow-y-auto bg-slate-950/50 p-4 backdrop-blur-sm">
                <form class="m-auto w-full max-w-2xl space-y-4 rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-800" @submit.prevent="save">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white">Tambah soal</h3>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        <button v-for="(t, key) in types" :key="key" type="button" class="rounded-xl border p-3 text-xs font-semibold" :class="form.type === key ? [t.tone, 'border-current'] : 'border-gray-200 text-gray-500 dark:border-gray-700'" @click="setType(key)">
                            <span class="block text-lg">{{ t.icon }}</span>{{ t.label }}
                        </button>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <select v-model="form.subject_id" :class="field" required aria-label="Mata pelajaran">
                            <option value="" disabled>Pilih mata pelajaran</option>
                            <option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.name }}</option>
                        </select>
                        <input v-model="form.topic" placeholder="Topik (opsional)" :class="field" />
                        <select v-model="form.difficulty" :class="field" aria-label="Tingkat kesulitan">
                            <option v-for="(l, key) in levels" :key="key" :value="key">{{ l.label }}</option>
                        </select>
                        <input v-model.number="form.points" type="number" min="0.5" step="0.5" :class="field" aria-label="Poin" required />
                    </div>
                    <textarea v-model="form.prompt" rows="3" placeholder="Tulis pertanyaan..." :class="field" required />
                    <div v-if="form.type === 'multiple_choice'" class="space-y-2">
                        <p class="text-xs text-gray-500">Isi pilihan, lalu tandai jawaban yang benar.</p>
                        <label v-for="(letter, i) in letters" :key="letter" class="flex items-center gap-3">
                            <input v-model="correct" type="radio" :value="i" :aria-label="`Kunci ${letter}`" />
                            <span class="w-4 text-sm font-bold text-gray-500">{{ letter }}</span>
                            <input v-model="form.options[i]" :placeholder="`Pilihan ${letter}`" :class="field" required />
                        </label>
                    </div>
                    <select v-else-if="form.type === 'true_false'" v-model="form.correct_answer" :class="field" aria-label="Kunci jawaban">
                        <option value="true">Benar</option>
                        <option value="false">Salah</option>
                    </select>
                    <input v-else-if="form.type === 'short_answer'" v-model="form.correct_answer" placeholder="Kunci jawaban" :class="field" required />
                    <InputError v-for="(message, key) in form.errors" :key="key" :message="message" />
                    <div class="flex justify-end gap-3">
                        <button type="button" :class="secondary" @click="show = false">Batal</button>
                        <button :class="primary" :disabled="form.processing">Simpan soal</button>
                    </div>
                </form>
            </div>
        </Teleport>
    </AuthenticatedLayout>
</template>