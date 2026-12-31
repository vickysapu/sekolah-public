<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import DataList from '@/Components/Academic/DataList.vue';
import FormModal from '@/Components/Academic/FormModal.vue';
import { useSearchPagination } from '@/Composables/useSearchPagination';

const props = defineProps({
    canManage: Boolean,
    isStudent: Boolean,
    classSubjects: Array,
    assignments: Array,
});

const form = useForm({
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
const getSubForm = id => (subForms[id] ??= useForm({ answer_text: '', file: null }));

const gradeForms = reactive({});
const getGradeForm = s => (gradeForms[s.id] ??= useForm({ score: s.score ?? '', feedback: s.feedback ?? '' }));

const fileKeys = ref({});
const list = useSearchPagination(() => props.assignments ?? [], ['title', 'classroom', 'subject']);
const showModal = ref(false);

const fields = computed(() => [
    { key: 'class_subject_id', label: 'Kelas dan Mata Pelajaran', type: 'select', placeholder: 'Pilih kelas dan mapel', options: (props.classSubjects ?? []).map(c => ({ value: c.id, label: c.label })) },
    { key: 'title', label: 'Judul Tugas' },
    { key: 'instructions', label: 'Instruksi Pengerjaan', type: 'textarea' },
    { key: 'rubric', label: 'Rubrik (opsional)', required: false },
    { key: 'max_score', label: 'Nilai Maksimum', type: 'number' },
    { key: 'due_at', label: 'Tenggat', type: 'datetime-local' },
    { key: 'allow_late', label: 'Izinkan terlambat', type: 'checkbox' },
    { key: 'allow_resubmit', label: 'Izinkan kirim ulang', type: 'checkbox' },
]);

const openModal = () => {
    form.reset();
    form.clearErrors();
    showModal.value = true;
};

const save = () => form.post(route('school.learning.assignments.store'), {
    preserveScroll: true,
    onSuccess: () => {
        showModal.value = false;
        list.search = '';
        list.page = 1;
    },
});
const submitWork = id => getSubForm(id).post(route('school.learning.assignments.submit', id), {
    preserveScroll: true,
    onSuccess: () => {
        getSubForm(id).reset();
        fileKeys.value[id] = (fileKeys.value[id] ?? 0) + 1;
    },
});
const saveGrade = s => getGradeForm(s).post(route('school.learning.submissions.grade', s.id), { preserveScroll: true });

const field = 'w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-900 dark:text-white';
const btn = 'shrink-0 rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-semibold text-white hover:bg-blue-700 disabled:opacity-50';
</script>

<template>
    <Head title="Tugas" />
    <AuthenticatedLayout>
        <div class="mx-auto max-w-[1600px] space-y-6 px-4 py-6 sm:px-6 lg:px-9">
            <p v-if="usePage().props.flash?.status" role="status" class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">{{ usePage().props.flash.status }}</p>

            <DataList :list="list" title="Daftar Tugas" description="Tugas per kelas dan mata pelajaran." add-label="Tambah Tugas" search-placeholder="Cari judul, kelas, atau mapel..." unit="tugas" :can-add="canManage" @add="openModal">
                <template #default="{ item }">
                    <div class="min-w-0 flex-1 text-sm">
                        <p class="font-bold text-gray-800 dark:text-gray-100">{{ item.title }}</p>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ item.classroom }} · {{ item.subject }} · Tenggat {{ item.due_at }} · Nilai maks. {{ item.max_score }}</p>
                        <p class="mt-2 whitespace-pre-line text-gray-600 dark:text-gray-300">{{ item.instructions }}</p>
                        <p v-if="item.rubric" class="mt-1 text-xs text-gray-500">Rubrik: {{ item.rubric }}</p>

                        <form v-if="isStudent" class="mt-3 space-y-2 border-t pt-2 dark:border-gray-700" @submit.prevent="submitWork(item.id)">
                            <textarea v-model="getSubForm(item.id).answer_text" rows="2" placeholder="Tulis jawaban Anda..." :class="field" />
                            <input :key="fileKeys[item.id] ?? 0" type="file" class="text-xs" @change="getSubForm(item.id).file = $event.target.files[0]" />
                            <InputError v-for="(message, key) in getSubForm(item.id).errors" :key="key" :message="message" />
                            <button :disabled="getSubForm(item.id).processing" :class="btn">Kirim jawaban</button>
                        </form>

                        <div v-if="item.submissions.length" class="mt-3 space-y-2 border-t pt-2 dark:border-gray-700">
                            <div v-for="s in item.submissions" :key="s.id" class="rounded-xl bg-gray-50 p-3 dark:bg-gray-700/50">
                                <p class="text-xs font-medium">{{ s.student_name || 'Jawaban Anda' }} — Status: {{ s.status }} (Revisi #{{ s.revision_number }})<span v-if="s.is_late"> · Terlambat</span><span v-if="s.score !== null"> · Nilai: {{ s.score }}</span></p>
                                <p v-if="s.answer_text" class="mt-1 whitespace-pre-line text-xs">{{ s.answer_text }}</p>
                                <a v-if="s.file_url" :href="s.file_url" class="text-xs text-blue-600 underline">File jawaban</a>
                                <p v-if="s.feedback" class="mt-1 text-xs text-gray-500">Catatan guru: {{ s.feedback }}</p>

                                <form v-if="canManage" class="mt-2 flex gap-2" @submit.prevent="saveGrade(s)">
                                    <input v-model.number="getGradeForm(s).score" type="number" step="0.5" min="0" :max="item.max_score" placeholder="Nilai" class="w-24 rounded-xl border-gray-200 text-xs dark:border-gray-700 dark:bg-gray-900" />
                                    <input v-model="getGradeForm(s).feedback" placeholder="Umpan balik..." :class="field" />
                                    <button :disabled="getGradeForm(s).processing" :class="btn">Nilai</button>
                                </form>
                                <InputError :message="getGradeForm(s).errors.score" />
                            </div>
                        </div>
                    </div>
                </template>
            </DataList>
        </div>

        <FormModal :show="showModal" title="Tambah Tugas" submit-label="Terbitkan Tugas" :form="form" :fields="fields" @close="showModal = false" @submit="save" />
    </AuthenticatedLayout>
</template>