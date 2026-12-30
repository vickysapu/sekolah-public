
<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AcademicPage from '@/Components/AcademicPage.vue';
import InputError from '@/Components/InputError.vue';

const props = defineProps({
    classrooms: {
        type: Array,
        default: () => [],
    },
    subjects: {
        type: Array,
        default: () => [],
    },
    teachers: {
        type: Array,
        default: () => [],
    },
});

const activeTab = ref('utama');
const modalOpen = ref(false);
const search = ref('');
const statusFilter = ref('all');
const classroomFilter = ref('all');
const currentPage = ref(1);
const perPage = 10;

const statisticsSearch = ref('');
const statisticsPage = ref(1);
const statisticsPerPage = 10;

const assignForm = useForm({
    classroom_id: '',
    subject_id: '',
    teacher_member_id: '',
});

const cardClass = 'rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800';

const fieldClass = 'w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-700 transition focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 dark:focus:border-blue-500 dark:focus:ring-blue-900/30';

const availableClassrooms = computed(() =>
    props.classrooms.filter(classroom => !classroom.locked)
);

const assignmentRows = computed(() =>
    props.classrooms.flatMap(classroom =>
        (classroom.assignments ?? []).map(assignment => ({
            ...assignment,
            classroom_id: classroom.id,
            classroom_name: classroom.name,
            grade: classroom.grade,
            year_name: classroom.year_name,
            classroom_locked: classroom.locked,
        }))
    )
);

const totalAssignments = computed(() => assignmentRows.value.length);

const assignedTeachers = computed(() =>
    assignmentRows.value.filter(item => item.teacher).length
);

const unassignedTeachers = computed(() =>
    totalAssignments.value - assignedTeachers.value
);

const filteredAssignments = computed(() => {
    const keyword = search.value.trim().toLowerCase();

    return assignmentRows.value.filter(item => {
        const matchesSearch = !keyword || [
            item.subject,
            item.teacher,
            item.classroom_name,
            item.year_name,
            item.grade,
        ].some(value => String(value ?? '').toLowerCase().includes(keyword));

        const matchesStatus =
            statusFilter.value === 'all' ||
            (statusFilter.value === 'assigned' && Boolean(item.teacher)) ||
            (statusFilter.value === 'empty' && !item.teacher);

        const matchesClass =
            classroomFilter.value === 'all' ||
            String(item.classroom_id) === String(classroomFilter.value);

        return matchesSearch && matchesStatus && matchesClass;
    });
});

const totalPages = computed(() =>
    Math.max(1, Math.ceil(filteredAssignments.value.length / perPage))
);

const paginatedAssignments = computed(() => {
    const start = (currentPage.value - 1) * perPage;
    return filteredAssignments.value.slice(start, start + perPage);
});

const firstItem = computed(() =>
    filteredAssignments.value.length
        ? (currentPage.value - 1) * perPage + 1
        : 0
);

const lastItem = computed(() =>
    Math.min(currentPage.value * perPage, filteredAssignments.value.length)
);

const paginationPages = computed(() => {
    const pages = [];
    const start = Math.max(1, currentPage.value - 2);
    const end = Math.min(totalPages.value, currentPage.value + 2);

    for (let page = start; page <= end; page++) {
        pages.push(page);
    }

    return pages;
});

const assignmentPercentage = computed(() =>
    totalAssignments.value
        ? Math.round((assignedTeachers.value / totalAssignments.value) * 100)
        : 0
);

const statisticsClassrooms = computed(() => {
    const keyword = statisticsSearch.value.trim().toLowerCase();

    return props.classrooms.filter(classroom =>
        !keyword || [
            classroom.name,
            classroom.grade,
            classroom.year_name,
        ].some(value => String(value ?? '').toLowerCase().includes(keyword))
    );
});

const statisticsTotalPages = computed(() =>
    Math.max(1, Math.ceil(statisticsClassrooms.value.length / statisticsPerPage))
);

const paginatedStatisticsClassrooms = computed(() => {
    const start = (statisticsPage.value - 1) * statisticsPerPage;

    return statisticsClassrooms.value.slice(
        start,
        start + statisticsPerPage
    );
});

const statisticsFirstItem = computed(() =>
    statisticsClassrooms.value.length
        ? (statisticsPage.value - 1) * statisticsPerPage + 1
        : 0
);

const statisticsLastItem = computed(() =>
    Math.min(
        statisticsPage.value * statisticsPerPage,
        statisticsClassrooms.value.length
    )
);

const statisticsPaginationPages = computed(() => {
    const pages = [];
    const start = Math.max(1, statisticsPage.value - 2);
    const end = Math.min(statisticsTotalPages.value, statisticsPage.value + 2);

    for (let page = start; page <= end; page++) {
        pages.push(page);
    }

    return pages;
});

watch([search, statusFilter, classroomFilter], () => {
    currentPage.value = 1;
});

watch(totalPages, value => {
    if (currentPage.value > value) {
        currentPage.value = value;
    }
});

watch(statisticsSearch, () => {
    statisticsPage.value = 1;
});

watch(statisticsTotalPages, value => {
    if (statisticsPage.value > value) {
        statisticsPage.value = value;
    }
});

const openModal = () => {
    assignForm.clearErrors();
    modalOpen.value = true;
};

const closeModal = () => {
    if (assignForm.processing) return;

    modalOpen.value = false;
    assignForm.clearErrors();
};

const closeOnEscape = event => {
    if (event.key === 'Escape' && modalOpen.value) {
        closeModal();
    }
};

onMounted(() => {
    window.addEventListener('keydown', closeOnEscape);
});

onUnmounted(() => {
    window.removeEventListener('keydown', closeOnEscape);
});

const saveAssign = () => {
    if (!assignForm.classroom_id || !assignForm.subject_id) return;

    assignForm.transform(data => ({
        subject_id: data.subject_id,
        teacher_member_id: data.teacher_member_id || null,
    })).post(route('school.academic.assign', assignForm.classroom_id), {
        preserveScroll: true,
        onSuccess: () => {
            assignForm.reset();
            modalOpen.value = false;
            currentPage.value = 1;
            statisticsPage.value = 1;
        },
    });
};

const getInitials = name => {
    if (!name) return '?';

    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map(word => word[0])
        .join('')
        .toUpperCase();
};

const getClassroomAssignmentCount = classroom =>
    classroom.assignments?.length ?? 0;

const getClassroomPercentage = classroom =>
    totalAssignments.value
        ? Math.min(
            (getClassroomAssignmentCount(classroom) / totalAssignments.value) * 100,
            100
        )
        : 0;
</script>

<template>
    <AcademicPage title="Penugasan Guru">
        <div class="space-y-6">
            <section class="rounded-2xl border border-gray-100 bg-white p-2 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        @click="activeTab = 'utama'"
                        class="flex items-center justify-center gap-2 rounded-xl px-4 py-3 text-sm font-semibold transition"
                        :class="activeTab === 'utama'
                            ? 'bg-blue-600 text-white shadow-sm'
                            : 'text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-700'"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <rect x="3" y="4" width="18" height="16" rx="2" stroke-width="1.8"/>
                            <path stroke-linecap="round" stroke-width="1.8" d="M3 10h18M9 10v10"/>
                        </svg>
                        Tab Utama
                    </button>

                    <button
                        type="button"
                        @click="activeTab = 'statistika'"
                        class="flex items-center justify-center gap-2 rounded-xl px-4 py-3 text-sm font-semibold transition"
                        :class="activeTab === 'statistika'
                            ? 'bg-blue-600 text-white shadow-sm'
                            : 'text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-700'"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 19V5m0 14h17M8 15v-4m5 4V7m5 8V9"/>
                        </svg>
                        Statistika
                    </button>
                </div>
            </section>

            <div v-if="activeTab === 'utama'" class="space-y-6">
                <section :class="cardClass" class="overflow-hidden">
                    <div class="relative z-10 flex flex-col gap-4 border-b border-gray-100 px-5 py-5 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Daftar Penugasan
                            </h3>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Kelola dan lihat seluruh penugasan guru.
                            </p>
                        </div>

                        <button
                            type="button"
                            @click.stop="openModal"
                            class="relative z-20 inline-flex cursor-pointer items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 active:bg-blue-800"
                        >
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-width="2" d="M12 5v14m7-7H5"/>
                            </svg>
                            Tambah Penugasan
                        </button>
                    </div>

                    <div class="grid gap-3 border-b border-gray-100 p-5 dark:border-gray-700 lg:grid-cols-3">
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <circle cx="11" cy="11" r="7" stroke-width="1.8"/>
                                <path stroke-linecap="round" stroke-width="1.8" d="m16 16 4 4"/>
                            </svg>
                            <input
                                v-model="search"
                                type="search"
                                placeholder="Cari kelas, mapel, atau guru..."
                                :class="fieldClass"
                                class="pl-10"
                            />
                        </div>

                        <select v-model="classroomFilter" :class="fieldClass">
                            <option value="all">Semua Kelas</option>
                            <option
                                v-for="classroom in classrooms"
                                :key="classroom.id"
                                :value="String(classroom.id)"
                            >
                                {{ classroom.year_name }} · {{ classroom.name }}
                            </option>
                        </select>

                        <select v-model="statusFilter" :class="fieldClass">
                            <option value="all">Semua Status Guru</option>
                            <option value="assigned">Sudah Ditugaskan</option>
                            <option value="empty">Belum Ada Guru</option>
                        </select>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Menampilkan
                            <span class="font-semibold text-gray-800 dark:text-gray-200">
                                {{ firstItem }}–{{ lastItem }}
                            </span>
                            dari
                            <span class="font-semibold text-gray-800 dark:text-gray-200">
                                {{ filteredAssignments.length }}
                            </span>
                            penugasan
                        </p>

                        <span class="rounded-lg bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                            {{ totalAssignments }} Total Data
                        </span>
                    </div>

                    <div v-if="paginatedAssignments.length" class="overflow-x-auto">
                        <table class="w-full min-w-[760px] text-left">
                            <thead class="bg-gray-50 dark:bg-gray-900/50">
                                <tr>
                                    <th class="px-5 py-4 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                        Mata Pelajaran
                                    </th>
                                    <th class="px-5 py-4 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                        Kelas
                                    </th>
                                    <th class="px-5 py-4 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                        Guru Pengampu
                                    </th>
                                    <th class="px-5 py-4 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                        Status
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                <tr
                                    v-for="assignment in paginatedAssignments"
                                    :key="assignment.id"
                                    class="transition hover:bg-gray-50/80 dark:hover:bg-gray-700/30"
                                >
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-600 dark:bg-violet-900/30 dark:text-violet-400">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253"/>
                                                </svg>
                                            </div>
                                            <span class="text-sm font-semibold text-gray-800 dark:text-gray-100">
                                                {{ assignment.subject }}
                                            </span>
                                        </div>
                                    </td>

                                    <td class="px-5 py-4">
                                        <p class="text-sm font-semibold text-gray-800 dark:text-gray-200">
                                            {{ assignment.classroom_name }}
                                        </p>
                                        <p class="mt-1 text-xs text-gray-400">
                                            Kelas {{ assignment.grade }} · {{ assignment.year_name }}
                                        </p>
                                    </td>

                                    <td class="px-5 py-4">
                                        <div v-if="assignment.teacher" class="flex items-center gap-2.5">
                                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-100 text-xs font-bold text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">
                                                {{ getInitials(assignment.teacher) }}
                                            </div>
                                            <span class="text-sm text-gray-700 dark:text-gray-300">
                                                {{ assignment.teacher }}
                                            </span>
                                        </div>
                                        <span v-else class="text-sm text-gray-400">
                                            Belum ada guru
                                        </span>
                                    </td>

                                    <td class="px-5 py-4">
                                        <span
                                            class="inline-flex rounded-full px-3 py-1.5 text-[11px] font-semibold"
                                            :class="assignment.teacher
                                                ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300'
                                                : 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300'"
                                        >
                                            {{ assignment.teacher ? 'Sudah Ditugaskan' : 'Belum Ada Guru' }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-else class="px-5 py-14 text-center">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gray-100 text-gray-400 dark:bg-gray-700">
                            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <circle cx="11" cy="11" r="7" stroke-width="1.5"/>
                                <path stroke-linecap="round" stroke-width="1.5" d="m16 16 4 4"/>
                            </svg>
                        </div>
                        <h4 class="mt-4 text-sm font-bold text-gray-800 dark:text-gray-200">
                            Penugasan Tidak Ditemukan
                        </h4>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            Coba ubah kata pencarian atau filter yang digunakan.
                        </p>
                    </div>

                    <div
                        v-if="filteredAssignments.length"
                        class="flex flex-col gap-4 border-t border-gray-100 px-5 py-4 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Halaman {{ currentPage }} dari {{ totalPages }}
                        </p>

                        <div class="flex flex-wrap items-center gap-1.5">
                            <button
                                type="button"
                                @click="currentPage = 1"
                                :disabled="currentPage === 1"
                                class="rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700"
                            >
                                Awal
                            </button>

                            <button
                                type="button"
                                @click="currentPage--"
                                :disabled="currentPage === 1"
                                class="rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700"
                            >
                                Sebelumnya
                            </button>

                            <button
                                v-for="page in paginationPages"
                                :key="page"
                                type="button"
                                @click="currentPage = page"
                                class="h-9 min-w-9 rounded-lg px-3 text-xs font-semibold transition"
                                :class="currentPage === page
                                    ? 'bg-blue-600 text-white'
                                    : 'border border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700'"
                            >
                                {{ page }}
                            </button>

                            <button
                                type="button"
                                @click="currentPage++"
                                :disabled="currentPage === totalPages"
                                class="rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700"
                            >
                                Berikutnya
                            </button>

                            <button
                                type="button"
                                @click="currentPage = totalPages"
                                :disabled="currentPage === totalPages"
                                class="rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700"
                            >
                                Akhir
                            </button>
                        </div>
                    </div>
                </section>
            </div>

            <div v-else-if="activeTab === 'statistika'" class="space-y-6">
                <section>
                    <div class="mb-5">
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white">
                            Statistik Penugasan Guru
                        </h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Ringkasan data kelas, penugasan, dan guru pengampu.
                        </p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        <div :class="cardClass" class="p-5">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">
                                        Kelas Terdaftar
                                    </p>
                                    <h3 class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">
                                        {{ classrooms.length }}
                                    </h3>
                                </div>
                                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"/>
                                    </svg>
                                </div>
                            </div>
                            <p class="mt-3 text-xs text-gray-400">
                                {{ availableClassrooms.length }} kelas dapat diatur
                            </p>
                        </div>

                        <div :class="cardClass" class="p-5">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">
                                        Total Penugasan
                                    </p>
                                    <h3 class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">
                                        {{ totalAssignments }}
                                    </h3>
                                </div>
                                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-violet-50 text-violet-600 dark:bg-violet-900/30 dark:text-violet-400">
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 12h6m-6 4h6"/>
                                    </svg>
                                </div>
                            </div>
                            <p class="mt-3 text-xs text-gray-400">
                                Seluruh mata pelajaran yang ditugaskan
                            </p>
                        </div>

                        <div :class="cardClass" class="p-5">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">
                                        Guru Ditugaskan
                                    </p>
                                    <h3 class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">
                                        {{ assignedTeachers }}
                                    </h3>
                                </div>
                                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400">
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m17-10a4 4 0 010 8m-9-12a4 4 0 11-8 0 4 4 0 018 0z"/>
                                    </svg>
                                </div>
                            </div>
                            <p class="mt-3 text-xs text-gray-400">
                                Penugasan yang sudah memiliki guru
                            </p>
                        </div>
                    </div>
                </section>

                <section class="grid gap-5 xl:grid-cols-2">
                    <div :class="cardClass" class="p-5 sm:p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="font-bold text-gray-900 dark:text-white">
                                    Kelengkapan Penugasan
                                </h4>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    Persentase penugasan yang memiliki guru.
                                </p>
                            </div>
                            <span class="rounded-lg bg-emerald-50 px-3 py-1.5 text-sm font-bold text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">
                                {{ assignmentPercentage }}%
                            </span>
                        </div>

                        <div class="mt-6 h-4 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700">
                            <div
                                class="h-full rounded-full bg-gradient-to-r from-blue-600 to-emerald-500 transition-all duration-500"
                                :style="{ width: `${assignmentPercentage}%` }"
                            ></div>
                        </div>

                        <div class="mt-4 flex flex-wrap justify-between gap-3 text-xs">
                            <span class="flex items-center gap-2 text-gray-600 dark:text-gray-300">
                                <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                                Sudah ditugaskan: {{ assignedTeachers }}
                            </span>
                            <span class="flex items-center gap-2 text-gray-600 dark:text-gray-300">
                                <span class="h-2.5 w-2.5 rounded-full bg-amber-400"></span>
                                Belum ada guru: {{ unassignedTeachers }}
                            </span>
                        </div>
                    </div>

                    <div :class="cardClass" class="p-5 sm:p-6">
                        <h4 class="font-bold text-gray-900 dark:text-white">
                            Ringkasan Data
                        </h4>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            Gambaran keseluruhan penugasan guru.
                        </p>

                        <div class="mt-5 divide-y divide-gray-100 dark:divide-gray-700">
                            <div class="flex items-center justify-between py-3">
                                <span class="text-sm text-gray-600 dark:text-gray-300">
                                    Jumlah kelas
                                </span>
                                <span class="text-sm font-bold text-gray-900 dark:text-white">
                                    {{ classrooms.length }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between py-3">
                                <span class="text-sm text-gray-600 dark:text-gray-300">
                                    Kelas yang dapat diatur
                                </span>
                                <span class="text-sm font-bold text-gray-900 dark:text-white">
                                    {{ availableClassrooms.length }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between py-3">
                                <span class="text-sm text-gray-600 dark:text-gray-300">
                                    Total mata pelajaran ditugaskan
                                </span>
                                <span class="text-sm font-bold text-gray-900 dark:text-white">
                                    {{ totalAssignments }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between py-3">
                                <span class="text-sm text-gray-600 dark:text-gray-300">
                                    Penugasan tanpa guru
                                </span>
                                <span class="text-sm font-bold text-amber-600 dark:text-amber-400">
                                    {{ unassignedTeachers }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between py-3">
                                <span class="text-sm text-gray-600 dark:text-gray-300">
                                    Penugasan dengan guru
                                </span>
                                <span class="text-sm font-bold text-emerald-600 dark:text-emerald-400">
                                    {{ assignedTeachers }}
                                </span>
                            </div>
                        </div>
                    </div>
                </section>

                <section :class="cardClass" class="overflow-hidden">
                    <div class="border-b border-gray-100 px-5 py-5 dark:border-gray-700">
                        <h4 class="font-bold text-gray-900 dark:text-white">
                            Statistik Penugasan Per Kelas
                        </h4>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            Cari dan lihat statistik kelas tanpa harus menggulir seluruh daftar.
                        </p>

                        <div class="mt-4">
                            <div class="relative">
                                <svg class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <circle cx="11" cy="11" r="7" stroke-width="1.8"/>
                                    <path stroke-linecap="round" stroke-width="1.8" d="m16 16 4 4"/>
                                </svg>
                                <input
                                    v-model="statisticsSearch"
                                    type="search"
                                    placeholder="Cari nama kelas, tingkat, atau tahun ajaran..."
                                    :class="fieldClass"
                                    class="pl-10"
                                />
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Menampilkan
                            <span class="font-semibold text-gray-800 dark:text-gray-200">
                                {{ statisticsFirstItem }}–{{ statisticsLastItem }}
                            </span>
                            dari
                            <span class="font-semibold text-gray-800 dark:text-gray-200">
                                {{ statisticsClassrooms.length }}
                            </span>
                            kelas
                        </p>
                        <span class="rounded-lg bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                            {{ classrooms.length }} Total Kelas
                        </span>
                    </div>

                    <div
                        v-if="paginatedStatisticsClassrooms.length"
                        class="divide-y divide-gray-100 dark:divide-gray-700"
                    >
                        <div
                            v-for="classroom in paginatedStatisticsClassrooms"
                            :key="classroom.id"
                            class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div class="flex min-w-0 items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-sm font-bold text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                                    {{ classroom.grade }}
                                </div>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-gray-900 dark:text-white">
                                        {{ classroom.name }}
                                    </p>
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                        Tahun ajaran {{ classroom.year_name }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-4 sm:w-1/2 sm:justify-end">
                                <div class="h-2 flex-1 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700 sm:max-w-48">
                                    <div
                                        class="h-full rounded-full bg-blue-600"
                                        :style="{ width: `${getClassroomPercentage(classroom)}%` }"
                                    ></div>
                                </div>

                                <span class="min-w-24 text-right text-xs font-semibold text-gray-700 dark:text-gray-300">
                                    {{ getClassroomAssignmentCount(classroom) }} penugasan
                                </span>
                            </div>
                        </div>
                    </div>

                    <div v-else class="px-5 py-10 text-center">
                        <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">
                            Kelas tidak ditemukan
                        </p>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            Coba gunakan kata pencarian yang berbeda.
                        </p>
                    </div>

                    <div
                        v-if="statisticsClassrooms.length"
                        class="flex flex-col gap-4 border-t border-gray-100 px-5 py-4 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Halaman {{ statisticsPage }} dari {{ statisticsTotalPages }}
                        </p>

                        <div class="flex flex-wrap items-center gap-1.5">
                            <button
                                type="button"
                                @click="statisticsPage = 1"
                                :disabled="statisticsPage === 1"
                                class="rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700"
                            >
                                Awal
                            </button>

                            <button
                                type="button"
                                @click="statisticsPage--"
                                :disabled="statisticsPage === 1"
                                class="rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700"
                            >
                                Sebelumnya
                            </button>

                            <button
                                v-for="page in statisticsPaginationPages"
                                :key="page"
                                type="button"
                                @click="statisticsPage = page"
                                class="h-9 min-w-9 rounded-lg px-3 text-xs font-semibold transition"
                                :class="statisticsPage === page
                                    ? 'bg-blue-600 text-white'
                                    : 'border border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700'"
                            >
                                {{ page }}
                            </button>

                            <button
                                type="button"
                                @click="statisticsPage++"
                                :disabled="statisticsPage === statisticsTotalPages"
                                class="rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700"
                            >
                                Berikutnya
                            </button>

                            <button
                                type="button"
                                @click="statisticsPage = statisticsTotalPages"
                                :disabled="statisticsPage === statisticsTotalPages"
                                class="rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700"
                            >
                                Akhir
                            </button>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition duration-150 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="modalOpen"
                    class="fixed inset-0 z-[9999] flex items-center justify-center overflow-y-auto bg-gray-950/60 p-4 backdrop-blur-sm"
                    @click.self="closeModal"
                >
                    <div
                        class="my-auto w-full max-w-2xl overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-800"
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="assignment-modal-title"
                    >
                        <div class="flex items-center justify-between border-b border-gray-100 px-5 py-5 dark:border-gray-700 sm:px-6">
                            <div class="flex items-center gap-3">
                                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-width="1.8" d="M12 4v16m8-8H4"/>
                                    </svg>
                                </div>
                                <div>
                                    <h3 id="assignment-modal-title" class="font-bold text-gray-900 dark:text-white">
                                        Tambah Penugasan
                                    </h3>
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                        Lengkapi informasi penugasan guru.
                                    </p>
                                </div>
                            </div>

                            <button
                                type="button"
                                @click="closeModal"
                                :disabled="assignForm.processing"
                                class="rounded-xl p-2 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 disabled:opacity-50 dark:hover:bg-gray-700 dark:hover:text-white"
                                aria-label="Tutup modal"
                            >
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-width="2" d="m6 6 12 12M18 6 6 18"/>
                                </svg>
                            </button>
                        </div>

                        <form
                            @submit.prevent="saveAssign"
                            class="max-h-[calc(100vh-180px)] space-y-5 overflow-y-auto p-5 sm:p-6"
                        >
                            <div v-if="!availableClassrooms.length" class="rounded-xl bg-amber-50 p-4 dark:bg-amber-900/20">
                                <p class="text-sm font-semibold text-amber-700 dark:text-amber-300">
                                    Belum ada kelas yang dapat menerima penugasan.
                                </p>
                                <p class="mt-1 text-xs text-amber-600 dark:text-amber-400">
                                    Periksa status kelas terlebih dahulu.
                                </p>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                                    Pilih Kelas
                                </label>
                                <select
                                    v-model="assignForm.classroom_id"
                                    :class="fieldClass"
                                    :disabled="!availableClassrooms.length"
                                >
                                    <option value="" disabled>
                                        Pilih kelas
                                    </option>
                                    <option
                                        v-for="classroom in availableClassrooms"
                                        :key="classroom.id"
                                        :value="classroom.id"
                                    >
                                        {{ classroom.year_name }} · {{ classroom.name }}
                                    </option>
                                </select>
                                <InputError :message="assignForm.errors.classroom_id" class="mt-1"/>
                                <InputError :message="assignForm.errors.classroom" class="mt-1"/>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                                    Mata Pelajaran
                                </label>
                                <select v-model="assignForm.subject_id" :class="fieldClass">
                                    <option value="" disabled>
                                        Pilih mata pelajaran
                                    </option>
                                    <option
                                        v-for="subject in subjects"
                                        :key="subject.id"
                                        :value="subject.id"
                                    >
                                        {{ subject.name }}
                                    </option>
                                </select>
                                <InputError :message="assignForm.errors.subject_id" class="mt-1"/>
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                                    Guru Pengampu
                                </label>
                                <select v-model="assignForm.teacher_member_id" :class="fieldClass">
                                    <option value="">
                                        Belum ada guru
                                    </option>
                                    <option
                                        v-for="teacher in teachers"
                                        :key="teacher.id"
                                        :value="teacher.id"
                                    >
                                        {{ teacher.name }}
                                    </option>
                                </select>
                                <InputError :message="assignForm.errors.teacher_member_id" class="mt-1"/>
                            </div>

                            <div class="rounded-xl bg-blue-50/70 p-4 dark:bg-blue-900/10">
                                <p class="text-xs leading-relaxed text-blue-700 dark:text-blue-300">
                                    Guru dapat dikosongkan jika mata pelajaran belum memiliki pengampu. Kelas yang terkunci tidak dapat menerima penugasan baru.
                                </p>
                            </div>

                            <div class="flex flex-col-reverse gap-3 border-t border-gray-100 pt-5 dark:border-gray-700 sm:flex-row sm:justify-end">
                                <button
                                    type="button"
                                    @click="closeModal"
                                    :disabled="assignForm.processing"
                                    class="rounded-xl border border-gray-200 px-5 py-3 text-sm font-semibold text-gray-600 transition hover:bg-gray-50 disabled:opacity-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
                                >
                                    Batal
                                </button>

                                <button
                                    type="submit"
                                    :disabled="assignForm.processing || !assignForm.classroom_id || !assignForm.subject_id"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-6 py-3 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <svg
                                        v-if="assignForm.processing"
                                        class="h-4 w-4 animate-spin"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                    >
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
                                    </svg>
                                    {{ assignForm.processing ? 'Menyimpan...' : 'Simpan Penugasan' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </AcademicPage>
</template>
