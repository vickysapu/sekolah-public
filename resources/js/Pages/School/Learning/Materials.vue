<script setup>
import { computed, ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataList from '@/Components/Academic/DataList.vue';
import FormModal from '@/Components/Academic/FormModal.vue';
import { useSearchPagination } from '@/Composables/useSearchPagination';

const props = defineProps({
    canManage: Boolean,
    classSubjects: Array,
    materials: Array,
});

const form = useForm({
    class_subject_id: '',
    title: '',
    topic: '',
    content: '',
    status: 'published',
    publish_at: '',
    attachment: null,
});

const list = useSearchPagination(() => props.materials ?? [], ['title', 'topic', 'classroom', 'subject']);
const showModal = ref(false);

const fields = computed(() => [
    { key: 'class_subject_id', label: 'Kelas dan Mata Pelajaran', type: 'select', placeholder: 'Pilih kelas dan mapel', options: (props.classSubjects ?? []).map(c => ({ value: c.id, label: c.label })) },
    { key: 'title', label: 'Judul Materi' },
    { key: 'topic', label: 'Topik / Bab', required: false },
    { key: 'content', label: 'Isi Materi', type: 'textarea', required: false },
    { key: 'status', label: 'Status', type: 'select', options: [{ value: 'draft', label: 'Draft' }, { value: 'published', label: 'Publikasikan' }] },
    { key: 'publish_at', label: 'Jadwal Terbit', type: 'datetime-local', required: false },
    { key: 'attachment', label: 'Lampiran', type: 'file' },
]);

const openModal = () => {
    form.reset();
    form.clearErrors();
    showModal.value = true;
};

const save = () => form.post(route('school.learning.materials.store'), {
    preserveScroll: true,
    onSuccess: () => {
        showModal.value = false;
        list.search = '';
        list.page = 1;
    },
});
</script>

<template>
    <Head title="Materi" />
    <AuthenticatedLayout>
        <div class="mx-auto max-w-[1600px] space-y-6 px-4 py-6 sm:px-6 lg:px-9">
            <p v-if="usePage().props.flash?.status" role="status" class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">{{ usePage().props.flash.status }}</p>

            <DataList :list="list" title="Daftar Materi" description="Materi pembelajaran per kelas dan mata pelajaran." add-label="Tambah Materi" search-placeholder="Cari judul, topik, kelas, atau mapel..." unit="materi" :can-add="canManage" @add="openModal">
                <template #default="{ item }">
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold text-gray-800 dark:text-gray-100">{{ item.title }}</p>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ item.classroom }} · {{ item.subject }}<span v-if="item.topic"> · {{ item.topic }}</span></p>
                        <p v-if="item.content" class="mt-2 whitespace-pre-line text-sm text-gray-600 dark:text-gray-300">{{ item.content }}</p>
                        <a v-if="item.attachment_url" :href="item.attachment_url" class="mt-2 inline-block text-xs font-bold text-blue-600 hover:text-blue-700 dark:text-blue-400">Unduh lampiran</a>
                    </div>
                    <span v-if="canManage" class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-semibold" :class="item.status === 'published' ? 'bg-blue-50 text-blue-600 dark:bg-blue-900/40 dark:text-blue-300' : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-300'">{{ item.status === 'published' ? 'Terbit' : 'Draft' }}</span>
                </template>
            </DataList>
        </div>

        <FormModal :show="showModal" title="Tambah Materi" submit-label="Simpan Materi" :form="form" :fields="fields" @close="showModal = false" @submit="save" />
    </AuthenticatedLayout>
</template>