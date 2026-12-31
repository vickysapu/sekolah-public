<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AcademicPage from '@/Components/AcademicPage.vue';
import DataList from '@/Components/Academic/DataList.vue';
import FormModal from '@/Components/Academic/FormModal.vue';
import { useSearchPagination } from '@/Composables/useSearchPagination';

const props = defineProps({
    subjects: { type: Array, default: () => [] }
});

const list = useSearchPagination(() => props.subjects, ['name', 'code']);
const form = useForm({ code: '', name: '' });
const showModal = ref(false);

const fields = [
    { key: 'code', label: 'Kode Mata Pelajaran', placeholder: 'Contoh: MTK' },
    { key: 'name', label: 'Nama Mata Pelajaran', placeholder: 'Contoh: Matematika' }
];

const openModal = () => {
    form.reset();
    form.clearErrors();
    showModal.value = true;
};

const save = () => {
    form.post(route('school.academic.subjects.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showModal.value = false;
            list.search = '';
            list.page = 1;
        }
    });
};
</script>

<template>
    <AcademicPage title="Mata Pelajaran">
        <DataList
            :list="list"
            title="Daftar Mata Pelajaran"
            description="Seluruh mata pelajaran yang terdaftar di sekolah."
            add-label="Tambah Mata Pelajaran"
            search-placeholder="Cari nama atau kode mata pelajaran..."
            unit="mata pelajaran"
            @add="openModal"
        >
            <template #default="{ item }">
                <div class="min-w-0">
                    <p class="truncate text-sm font-bold text-gray-800 dark:text-gray-100">{{ item.name }}</p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Kode: {{ item.code }}</p>
                </div>
            </template>
        </DataList>

        <FormModal :show="showModal" title="Tambah Mata Pelajaran" submit-label="Simpan Mata Pelajaran" :form="form" :fields="fields" @close="showModal = false" @submit="save" />
    </AcademicPage>
</template>