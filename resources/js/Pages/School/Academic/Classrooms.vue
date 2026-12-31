<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AcademicPage from '@/Components/AcademicPage.vue';
import DataList from '@/Components/Academic/DataList.vue';
import FormModal from '@/Components/Academic/FormModal.vue';
import { useSearchPagination } from '@/Composables/useSearchPagination';

const props = defineProps({
    classrooms: { type: Array, default: () => [] }
});

const list = useSearchPagination(() => props.classrooms, ['name', 'grade', 'year_name']);
const form = useForm({ year_name: '', name: '', grade: '' });
const showModal = ref(false);

const fields = [
    { key: 'year_name', label: 'Tahun Ajaran', placeholder: 'Contoh: 2026/2027' },
    { key: 'name', label: 'Nama Kelas', placeholder: 'Contoh: 7A' },
    { key: 'grade', label: 'Tingkat Kelas', placeholder: 'Contoh: 7' }
];

const openModal = () => {
    form.reset();
    form.clearErrors();
    showModal.value = true;
};

const save = () => {
    form.post(route('school.academic.classrooms.store'), {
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
    <AcademicPage title="Kelas">
        <DataList
            :list="list"
            title="Daftar Kelas"
            description="Kelola daftar kelas berdasarkan tahun ajaran."
            add-label="Tambah Kelas"
            search-placeholder="Cari nama kelas, tingkat, atau tahun ajaran..."
            unit="kelas"
            @add="openModal"
        >
            <template #default="{ item }">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-sm font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">
                    {{ item.grade }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-bold text-gray-800 dark:text-gray-100">{{ item.name }}</p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Tahun ajaran {{ item.year_name }}</p>
                </div>
                <p class="shrink-0 text-xs text-gray-500 dark:text-gray-400">
                    <span class="font-bold text-gray-800 dark:text-gray-100">{{ item.active_students_count || 0 }}</span> siswa aktif
                </p>
            </template>
        </DataList>

        <FormModal :show="showModal" title="Tambah Kelas" submit-label="Simpan Kelas" :form="form" :fields="fields" @close="showModal = false" @submit="save" />
    </AcademicPage>
</template>