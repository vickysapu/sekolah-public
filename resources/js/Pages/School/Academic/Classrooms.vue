
<script setup>
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AcademicPage from '@/Components/AcademicPage.vue';
import InputError from '@/Components/InputError.vue';

const props = defineProps({
    classrooms: {
        type: Array,
        default: () => []
    },
    subjects: {
        type: Array,
        default: () => []
    }
});

const activeTab = ref('classrooms');
const modal = ref(null);

const classroomSearch = ref('');
const subjectSearch = ref('');

const classroomPage = ref(1);
const subjectPage = ref(1);

const classroomPerPage = ref(10);
const subjectPerPage = ref(10);

const classForm = useForm({
    year_name: '',
    name: '',
    grade: ''
});

const subjectForm = useForm({
    code: '',
    name: ''
});

const totalStudents = computed(() =>
    props.classrooms.reduce(
        (total, classroom) => total + Number(classroom.active_students_count || 0),
        0
    )
);

const filteredClassrooms = computed(() => {
    const keyword = classroomSearch.value.trim().toLowerCase();

    if (!keyword) return props.classrooms;

    return props.classrooms.filter(classroom =>
        [
            classroom.name,
            classroom.grade,
            classroom.year_name
        ].some(value => String(value ?? '').toLowerCase().includes(keyword))
    );
});

const filteredSubjects = computed(() => {
    const keyword = subjectSearch.value.trim().toLowerCase();

    if (!keyword) return props.subjects;

    return props.subjects.filter(subject =>
        [
            subject.name,
            subject.code
        ].some(value => String(value ?? '').toLowerCase().includes(keyword))
    );
});

const classroomTotalPages = computed(() =>
    Math.max(1, Math.ceil(filteredClassrooms.value.length / classroomPerPage.value))
);

const subjectTotalPages = computed(() =>
    Math.max(1, Math.ceil(filteredSubjects.value.length / subjectPerPage.value))
);

const paginatedClassrooms = computed(() => {
    const start = (classroomPage.value - 1) * classroomPerPage.value;

    return filteredClassrooms.value.slice(
        start,
        start + classroomPerPage.value
    );
});

const paginatedSubjects = computed(() => {
    const start = (subjectPage.value - 1) * subjectPerPage.value;

    return filteredSubjects.value.slice(
        start,
        start + subjectPerPage.value
    );
});

const classroomStart = computed(() =>
    filteredClassrooms.value.length
        ? (classroomPage.value - 1) * classroomPerPage.value + 1
        : 0
);

const classroomEnd = computed(() =>
    Math.min(
        classroomPage.value * classroomPerPage.value,
        filteredClassrooms.value.length
    )
);

const subjectStart = computed(() =>
    filteredSubjects.value.length
        ? (subjectPage.value - 1) * subjectPerPage.value + 1
        : 0
);

const subjectEnd = computed(() =>
    Math.min(
        subjectPage.value * subjectPerPage.value,
        filteredSubjects.value.length
    )
);

const classroomPages = computed(() =>
    Array.from(
        { length: classroomTotalPages.value },
        (_, index) => index + 1
    )
);

const subjectPages = computed(() =>
    Array.from(
        { length: subjectTotalPages.value },
        (_, index) => index + 1
    )
);

watch(classroomSearch, () => {
    classroomPage.value = 1;
});

watch(subjectSearch, () => {
    subjectPage.value = 1;
});

watch(classroomPerPage, () => {
    classroomPage.value = 1;
});

watch(subjectPerPage, () => {
    subjectPage.value = 1;
});

watch(classroomTotalPages, total => {
    if (classroomPage.value > total) {
        classroomPage.value = total;
    }
});

watch(subjectTotalPages, total => {
    if (subjectPage.value > total) {
        subjectPage.value = total;
    }
});

const cardClass =
    'rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800';

const fieldClass =
    'w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-800 transition placeholder:text-gray-400 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-blue-500 dark:focus:ring-blue-900/30';

const buttonClass =
    'inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50';

const openModal = type => {
    modal.value = type;

    if (type === 'class') {
        classForm.reset();
        classForm.clearErrors();
    }

    if (type === 'subject') {
        subjectForm.reset();
        subjectForm.clearErrors();
    }
};

const closeModal = () => {
    if (classForm.processing || subjectForm.processing) return;

    modal.value = null;
};

const saveClass = () => {
    classForm.post(route('school.academic.classrooms.store'), {
        preserveScroll: true,
        onSuccess: () => {
            classForm.reset();
            modal.value = null;
            classroomSearch.value = '';
            classroomPage.value = 1;
        }
    });
};

const saveSubject = () => {
    subjectForm.post(route('school.academic.subjects.store'), {
        preserveScroll: true,
        onSuccess: () => {
            subjectForm.reset();
            modal.value = null;
            subjectSearch.value = '';
            subjectPage.value = 1;
        }
    });
};
</script>

<template>
    <AcademicPage title="Kelas dan Mata Pelajaran">
        <div class="space-y-6">
            <section :class="cardClass" class="overflow-hidden">
                <div class="border-b border-gray-100 px-5 pt-5 dark:border-gray-700 sm:px-6">
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">
                            Data Akademik
                        </h3>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            Pilih kategori data yang ingin dikelola.
                        </p>
                    </div>

                    <div class="mt-5 flex gap-6">
                        <button
                            type="button"
                            @click="activeTab = 'classrooms'"
                            class="relative flex items-center gap-2 pb-3 text-sm font-semibold transition"
                            :class="activeTab === 'classrooms' ? 'text-blue-600 dark:text-blue-400' : 'text-gray-400 hover:text-gray-700 dark:hover:text-gray-200'"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4" />
                            </svg>
                            Kelas
                            <span class="rounded-full px-2 py-0.5 text-[10px]" :class="activeTab === 'classrooms' ? 'bg-blue-50 text-blue-600 dark:bg-blue-900/40 dark:text-blue-300' : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-300'">
                                {{ classrooms.length }}
                            </span>
                            <span v-if="activeTab === 'classrooms'" class="absolute inset-x-0 bottom-0 h-0.5 rounded-full bg-blue-600"></span>
                        </button>

                        <button
                            type="button"
                            @click="activeTab = 'subjects'"
                            class="relative flex items-center gap-2 pb-3 text-sm font-semibold transition"
                            :class="activeTab === 'subjects' ? 'text-violet-600 dark:text-violet-400' : 'text-gray-400 hover:text-gray-700 dark:hover:text-gray-200'"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253" />
                            </svg>
                            Mata Pelajaran
                            <span class="rounded-full px-2 py-0.5 text-[10px]" :class="activeTab === 'subjects' ? 'bg-violet-50 text-violet-600 dark:bg-violet-900/40 dark:text-violet-300' : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-300'">
                                {{ subjects.length }}
                            </span>
                            <span v-if="activeTab === 'subjects'" class="absolute inset-x-0 bottom-0 h-0.5 rounded-full bg-violet-600"></span>
                        </button>
                    </div>
                </div>

                <div v-if="activeTab === 'classrooms'">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-700 sm:px-6">
                        <div>
                            <h4 class="text-sm font-bold text-gray-800 dark:text-white">
                                Daftar Kelas
                            </h4>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Kelola daftar kelas berdasarkan tahun ajaran.
                            </p>
                        </div>

                        <button type="button" @click="openModal('class')" :class="buttonClass" class="!px-4 !py-2.5 text-xs">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                            </svg>
                            Tambah Kelas
                        </button>
                    </div>

                    <div class="grid gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-700 sm:grid-cols-[1fr_auto] sm:items-center sm:px-6">
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <circle cx="11" cy="11" r="7" stroke-width="1.8" />
                                <path stroke-linecap="round" stroke-width="1.8" d="m16 16 4 4" />
                            </svg>
                            <input
                                v-model="classroomSearch"
                                type="search"
                                placeholder="Cari nama kelas, tingkat, atau tahun ajaran..."
                                :class="fieldClass"
                                class="!py-2.5 !pl-10"
                            />
                        </div>

                        <div class="flex items-center gap-2">
                            <label class="whitespace-nowrap text-xs text-gray-500 dark:text-gray-400">
                                Tampilkan
                            </label>
                            <select v-model.number="classroomPerPage" :class="fieldClass" class="!w-auto !py-2.5">
                                <option :value="10">10</option>
                                <option :value="25">25</option>
                                <option :value="50">50</option>
                                <option :value="100">100</option>
                            </select>
                        </div>
                    </div>

                    <div v-if="paginatedClassrooms.length" class="divide-y divide-gray-100 dark:divide-gray-700">
                        <div
                            v-for="c in paginatedClassrooms"
                            :key="c.id"
                            class="flex items-center justify-between gap-3 px-5 py-4 transition hover:bg-gray-50/70 dark:hover:bg-gray-700/30 sm:px-6"
                        >
                            <div class="flex min-w-0 items-center gap-3">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-sm font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">
                                    {{ c.grade }}
                                </div>

                                <div class="min-w-0">
                                    <p class="truncate text-sm font-bold text-gray-800 dark:text-gray-100">
                                        {{ c.name }}
                                    </p>
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                        Tahun ajaran {{ c.year_name }}
                                    </p>
                                </div>
                            </div>

                            <div class="shrink-0 rounded-xl bg-gray-50 px-3 py-2 text-right dark:bg-gray-700/50">
                                <p class="text-sm font-bold text-gray-800 dark:text-gray-100">
                                    {{ c.active_students_count || 0 }}
                                </p>
                                <p class="text-[10px] text-gray-400">Siswa aktif</p>
                            </div>
                        </div>
                    </div>

                    <div v-else class="px-6 py-14 text-center">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-50 text-blue-500 dark:bg-blue-900/30 dark:text-blue-400">
                            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 21h18M5 21V7l8-4v18" />
                            </svg>
                        </div>
                        <h4 class="mt-4 text-sm font-bold text-gray-800 dark:text-white">
                            {{ classroomSearch ? 'Kelas tidak ditemukan' : 'Belum ada kelas' }}
                        </h4>
                        <p class="mt-1 text-xs text-gray-400">
                            {{ classroomSearch ? 'Coba gunakan kata kunci pencarian yang berbeda.' : 'Tambahkan kelas pertama untuk mulai mengelola data kelas.' }}
                        </p>
                        <button
                            v-if="!classroomSearch"
                            type="button"
                            @click="openModal('class')"
                            class="mt-4 text-xs font-bold text-blue-600 hover:text-blue-700 dark:text-blue-400"
                        >
                            + Tambah Kelas
                        </button>
                    </div>

                    <div v-if="filteredClassrooms.length" class="flex flex-col gap-3 border-t border-gray-100 px-5 py-4 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Menampilkan
                            <span class="font-semibold text-gray-800 dark:text-white">{{ classroomStart }}–{{ classroomEnd }}</span>
                            dari
                            <span class="font-semibold text-gray-800 dark:text-white">{{ filteredClassrooms.length }}</span>
                            kelas
                        </p>

                        <div class="flex flex-wrap items-center gap-1">
                            <button
                                type="button"
                                @click="classroomPage--"
                                :disabled="classroomPage === 1"
                                class="rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700"
                            >
                                Sebelumnya
                            </button>

                            <button
                                v-for="page in classroomPages"
                                :key="page"
                                type="button"
                                @click="classroomPage = page"
                                class="h-9 min-w-9 rounded-lg px-3 text-xs font-semibold transition"
                                :class="classroomPage === page ? 'bg-blue-600 text-white' : 'border border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700'"
                            >
                                {{ page }}
                            </button>

                            <button
                                type="button"
                                @click="classroomPage++"
                                :disabled="classroomPage === classroomTotalPages"
                                class="rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700"
                            >
                                Berikutnya
                            </button>
                        </div>
                    </div>
                </div>

                <div v-else>
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-700 sm:px-6">
                        <div>
                            <h4 class="text-sm font-bold text-gray-800 dark:text-white">
                                Daftar Mata Pelajaran
                            </h4>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Seluruh mata pelajaran yang terdaftar di sekolah.
                            </p>
                        </div>

                        <button type="button" @click="openModal('subject')" :class="buttonClass" class="!px-4 !py-2.5 text-xs">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                            </svg>
                            Tambah Mata Pelajaran
                        </button>
                    </div>

                    <div class="grid gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-700 sm:grid-cols-[1fr_auto] sm:items-center sm:px-6">
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <circle cx="11" cy="11" r="7" stroke-width="1.8" />
                                <path stroke-linecap="round" stroke-width="1.8" d="m16 16 4 4" />
                            </svg>
                            <input
                                v-model="subjectSearch"
                                type="search"
                                placeholder="Cari nama atau kode mata pelajaran..."
                                :class="fieldClass"
                                class="!py-2.5 !pl-10"
                            />
                        </div>

                        <div class="flex items-center gap-2">
                            <label class="whitespace-nowrap text-xs text-gray-500 dark:text-gray-400">
                                Tampilkan
                            </label>
                            <select v-model.number="subjectPerPage" :class="fieldClass" class="!w-auto !py-2.5">
                                <option :value="10">10</option>
                                <option :value="25">25</option>
                                <option :value="50">50</option>
                                <option :value="100">100</option>
                            </select>
                        </div>
                    </div>

                    <div v-if="paginatedSubjects.length" class="divide-y divide-gray-100 dark:divide-gray-700">
                        <div
                            v-for="s in paginatedSubjects"
                            :key="s.id"
                            class="flex items-center gap-3 px-5 py-4 transition hover:bg-gray-50/70 dark:hover:bg-gray-700/30 sm:px-6"
                        >
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-600 dark:bg-violet-900/30 dark:text-violet-400">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253" />
                                </svg>
                            </div>

                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-gray-800 dark:text-gray-100">
                                    {{ s.name }}
                                </p>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    Kode: {{ s.code }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div v-else class="px-6 py-14 text-center">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-violet-50 text-violet-500 dark:bg-violet-900/30 dark:text-violet-400">
                            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13" />
                            </svg>
                        </div>
                        <h4 class="mt-4 text-sm font-bold text-gray-800 dark:text-white">
                            {{ subjectSearch ? 'Mata pelajaran tidak ditemukan' : 'Belum ada mata pelajaran' }}
                        </h4>
                        <p class="mt-1 text-xs text-gray-400">
                            {{ subjectSearch ? 'Coba gunakan kata kunci pencarian yang berbeda.' : 'Tambahkan mata pelajaran pertama untuk mulai mengelola data.' }}
                        </p>
                        <button
                            v-if="!subjectSearch"
                            type="button"
                            @click="openModal('subject')"
                            class="mt-4 text-xs font-bold text-violet-600 hover:text-violet-700 dark:text-violet-400"
                        >
                            + Tambah Mata Pelajaran
                        </button>
                    </div>

                    <div v-if="filteredSubjects.length" class="flex flex-col gap-3 border-t border-gray-100 px-5 py-4 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Menampilkan
                            <span class="font-semibold text-gray-800 dark:text-white">{{ subjectStart }}–{{ subjectEnd }}</span>
                            dari
                            <span class="font-semibold text-gray-800 dark:text-white">{{ filteredSubjects.length }}</span>
                            mata pelajaran
                        </p>

                        <div class="flex flex-wrap items-center gap-1">
                            <button
                                type="button"
                                @click="subjectPage--"
                                :disabled="subjectPage === 1"
                                class="rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700"
                            >
                                Sebelumnya
                            </button>

                            <button
                                v-for="page in subjectPages"
                                :key="page"
                                type="button"
                                @click="subjectPage = page"
                                class="h-9 min-w-9 rounded-lg px-3 text-xs font-semibold transition"
                                :class="subjectPage === page ? 'bg-violet-600 text-white' : 'border border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700'"
                            >
                                {{ page }}
                            </button>

                            <button
                                type="button"
                                @click="subjectPage++"
                                :disabled="subjectPage === subjectTotalPages"
                                class="rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700"
                            >
                                Berikutnya
                            </button>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <Teleport to="body">
            <Transition
                enter-active-class="duration-200 ease-out"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="duration-150 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="modal"
                    class="fixed inset-0 z-[9999] flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4 backdrop-blur-sm"
                    @click.self="closeModal"
                    @keydown.esc.window="closeModal"
                >
                    <div class="my-auto w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-800">
                        <div class="flex items-center justify-between border-b border-gray-100 px-6 py-5 dark:border-gray-700">
                            <div>
                                <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                    {{ modal === 'class' ? 'Tambah Kelas' : 'Tambah Mata Pelajaran' }}
                                </h3>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    {{ modal === 'class' ? 'Masukkan informasi kelas yang akan didaftarkan.' : 'Masukkan informasi mata pelajaran baru.' }}
                                </p>
                            </div>

                            <button
                                type="button"
                                @click="closeModal"
                                :disabled="classForm.processing || subjectForm.processing"
                                class="rounded-lg p-2 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 disabled:opacity-50 dark:hover:bg-gray-700 dark:hover:text-white"
                            >
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" d="m6 6 12 12M18 6 6 18" />
                                </svg>
                            </button>
                        </div>

                        <form v-if="modal === 'class'" @submit.prevent="saveClass" class="space-y-5 p-6">
                            <div>
                                <label class="mb-2 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                                    Tahun Ajaran
                                </label>
                                <input
                                    v-model="classForm.year_name"
                                    type="text"
                                    placeholder="Contoh: 2026/2027"
                                    :class="fieldClass"
                                    required
                                />
                                <InputError :message="classForm.errors.year_name" class="mt-1" />
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                                    Nama Kelas
                                </label>
                                <input
                                    v-model="classForm.name"
                                    type="text"
                                    placeholder="Contoh: 7A"
                                    :class="fieldClass"
                                    required
                                />
                                <InputError :message="classForm.errors.name" class="mt-1" />
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                                    Tingkat Kelas
                                </label>
                                <input
                                    v-model="classForm.grade"
                                    type="text"
                                    placeholder="Contoh: 7"
                                    :class="fieldClass"
                                    required
                                />
                                <InputError :message="classForm.errors.grade" class="mt-1" />
                            </div>

                            <div class="flex flex-col-reverse gap-3 border-t border-gray-100 pt-5 dark:border-gray-700 sm:flex-row sm:justify-end">
                                <button
                                    type="button"
                                    @click="closeModal"
                                    :disabled="classForm.processing"
                                    class="rounded-xl border border-gray-200 px-5 py-3 text-sm font-semibold text-gray-600 transition hover:bg-gray-50 disabled:opacity-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
                                >
                                    Batal
                                </button>
                                <button type="submit" :disabled="classForm.processing" :class="buttonClass">
                                    {{ classForm.processing ? 'Menyimpan...' : 'Simpan Kelas' }}
                                </button>
                            </div>
                        </form>

                        <form v-else @submit.prevent="saveSubject" class="space-y-5 p-6">
                            <div>
                                <label class="mb-2 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                                    Kode Mata Pelajaran
                                </label>
                                <input
                                    v-model="subjectForm.code"
                                    type="text"
                                    placeholder="Contoh: MTK"
                                    :class="fieldClass"
                                    required
                                />
                                <InputError :message="subjectForm.errors.code" class="mt-1" />
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                                    Nama Mata Pelajaran
                                </label>
                                <input
                                    v-model="subjectForm.name"
                                    type="text"
                                    placeholder="Contoh: Matematika"
                                    :class="fieldClass"
                                    required
                                />
                                <InputError :message="subjectForm.errors.name" class="mt-1" />
                            </div>

                            <div class="flex flex-col-reverse gap-3 border-t border-gray-100 pt-5 dark:border-gray-700 sm:flex-row sm:justify-end">
                                <button
                                    type="button"
                                    @click="closeModal"
                                    :disabled="subjectForm.processing"
                                    class="rounded-xl border border-gray-200 px-5 py-3 text-sm font-semibold text-gray-600 transition hover:bg-gray-50 disabled:opacity-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
                                >
                                    Batal
                                </button>
                                <button type="submit" :disabled="subjectForm.processing" :class="buttonClass">
                                    {{ subjectForm.processing ? 'Menyimpan...' : 'Simpan Mata Pelajaran' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </AcademicPage>
</template>
