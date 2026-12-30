<script setup>
    import {
        computed
    } from 'vue';
    import {
        useForm
    } from '@inertiajs/vue3';
    import AcademicPage from '@/Components/AcademicPage.vue';
    import InputError from '@/Components/InputError.vue';

    const props = defineProps({
        classrooms: Array,
        subjects: Array,
    });

    const classForm = useForm({
        year_name: '',
        name: '',
        grade: '',
    });

    const subjectForm = useForm({
        code: '',
        name: '',
    });

    const saveClass = () => classForm.post(route('school.academic.classrooms.store'), {
        preserveScroll: true,
        onSuccess: () => classForm.reset('name', 'grade'),
    });

    const saveSubject = () => subjectForm.post(route('school.academic.subjects.store'), {
        preserveScroll: true,
        onSuccess: () => subjectForm.reset(),
    });

    const totalStudents = computed(() =>
        props.classrooms.reduce((total, item) => total + Number(item.active_students_count || 0), 0)
    );

    const inputClass =
        'w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-800 placeholder:text-gray-400 transition focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 dark:focus:border-blue-500 dark:focus:ring-blue-900/30';

    const cardClass = 'rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800';

    const buttonClass =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50';
</script>

<template>
    <AcademicPage title="Kelas dan Mata Pelajaran">
        <div class="space-y-6">

            <section
                class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-blue-700 via-blue-600 to-indigo-700 px-6 py-8 text-white shadow-lg sm:px-8">
                <div class="absolute -right-12 -top-16 h-56 w-56 rounded-full bg-white/10"></div>
                <div class="absolute -bottom-24 right-32 h-64 w-64 rounded-full bg-white/5"></div>

                <div class="relative z-10 max-w-2xl">
                    <div
                        class="mb-3 inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1.5 text-xs font-semibold text-blue-50">
                        <span class="h-2 w-2 rounded-full bg-blue-200"></span>
                        Manajemen Akademik
                    </div>

                    <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">
                        Kelas dan Mata Pelajaran
                    </h2>

                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-blue-100 sm:text-base">
                        Kelola struktur kelas berdasarkan tahun ajaran dan susun daftar mata pelajaran untuk mendukung
                        kegiatan belajar mengajar.
                    </p>
                </div>
            </section>

            <section class="grid gap-4 sm:grid-cols-3">
                <div :class="cardClass" class="p-5">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Kelas</p>
                            <h3 class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">
                                {{ classrooms . length }}
                            </h3>
                        </div>
                        <div
                            class="flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4M9 9v.01M9 12v.01M9 15v.01M9 18v.01" />
                            </svg>
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-gray-400">Kelas yang telah terdaftar</p>
                </div>

                <div :class="cardClass" class="p-5">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Siswa</p>
                            <h3 class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">
                                {{ totalStudents }}
                            </h3>
                        </div>
                        <div
                            class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m17-10a4 4 0 010 8m-9-12a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-gray-400">Siswa aktif di seluruh kelas</p>
                </div>

                <div :class="cardClass" class="p-5">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Mata Pelajaran</p>
                            <h3 class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">
                                {{ subjects . length }}
                            </h3>
                        </div>
                        <div
                            class="flex h-12 w-12 items-center justify-center rounded-2xl bg-violet-50 text-violet-600 dark:bg-violet-900/30 dark:text-violet-400">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5s3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18s-3.332.477-4.5 1.253" />
                            </svg>
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-gray-400">Mata pelajaran terdaftar</p>
                </div>
            </section>

            <section class="grid gap-6 xl:grid-cols-2">

                <div :class="cardClass" class="overflow-hidden">
                    <div class="border-b border-gray-100 px-5 py-5 dark:border-gray-700 sm:px-6">
                        <div class="flex items-center gap-3">
                            <div
                                class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                        d="M12 4v16m8-8H4" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-bold text-gray-900 dark:text-white">Tambah Kelas</h3>
                                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Buat kelas baru untuk tahun
                                    ajaran tertentu.</p>
                            </div>
                        </div>
                    </div>

                    <div class="p-5 sm:p-6">
                        <form @submit.prevent="saveClass" class="space-y-5">
                            <div>
                                <label class="mb-2 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                                    Tahun Ajaran
                                </label>
                                <input v-model="classForm.year_name" type="text" placeholder="Contoh: 2026/2027"
                                    :class="inputClass" />
                                <InputError :message="classForm.errors.year_name" class="mt-1" />
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                                    Nama Kelas
                                </label>
                                <input v-model="classForm.name" type="text" placeholder="Contoh: 7A"
                                    :class="inputClass" />
                                <InputError :message="classForm.errors.name" class="mt-1" />
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                                    Tingkat Kelas
                                </label>
                                <input v-model="classForm.grade" type="text" placeholder="Contoh: 7"
                                    :class="inputClass" />
                                <InputError :message="classForm.errors.grade" class="mt-1" />
                            </div>

                            <button type="submit" :disabled="classForm.processing" :class="buttonClass"
                                class="w-full sm:w-auto">
                                <svg v-if="classForm.processing" class="h-4 w-4 animate-spin" fill="none"
                                    viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10"
                                        stroke="currentColor" stroke-width="4" />
                                    <path class="opacity-75" fill="currentColor"
                                        d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                                </svg>
                                <span>{{ classForm . processing ? 'Menyimpan...' : 'Tambah Kelas' }}</span>
                            </button>
                        </form>
                    </div>

                    <div
                        class="border-t border-gray-100 bg-gray-50/70 px-5 py-4 dark:border-gray-700 dark:bg-gray-900/30 sm:px-6">
                        <div class="mb-3 flex items-center justify-between">
                            <h4 class="text-sm font-bold text-gray-800 dark:text-gray-200">Daftar Kelas</h4>
                            <span
                                class="rounded-full bg-blue-100 px-2.5 py-1 text-xs font-semibold text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">
                                {{ classrooms . length }} kelas
                            </span>
                        </div>

                        <div v-if="classrooms.length" class="space-y-2">
                            <div v-for="c in classrooms" :key="c.id"
                                class="flex items-center justify-between gap-3 rounded-xl border border-gray-100 bg-white p-3 transition hover:border-blue-200 hover:shadow-sm dark:border-gray-700 dark:bg-gray-800 dark:hover:border-blue-800">
                                <div class="flex min-w-0 items-center gap-3">
                                    <div
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-sm font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">
                                        {{ c . grade }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-bold text-gray-800 dark:text-gray-100">
                                            {{ c . name }}</p>
                                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ c . year_name }}
                                        </p>
                                    </div>
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="text-sm font-bold text-gray-800 dark:text-gray-100">
                                        {{ c . active_students_count }}</p>
                                    <p class="text-xs text-gray-400">Siswa</p>
                                </div>
                            </div>
                        </div>

                        <div v-else
                            class="rounded-xl border border-dashed border-gray-200 py-8 text-center dark:border-gray-700">
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Belum ada kelas terdaftar.
                            </p>
                            <p class="mt-1 text-xs text-gray-400">Tambahkan kelas melalui formulir di atas.</p>
                        </div>
                    </div>
                </div>

                <div :class="cardClass" class="overflow-hidden">
                    <div class="border-b border-gray-100 px-5 py-5 dark:border-gray-700 sm:px-6">
                        <div class="flex items-center gap-3">
                            <div
                                class="flex h-11 w-11 items-center justify-center rounded-xl bg-violet-50 text-violet-600 dark:bg-violet-900/30 dark:text-violet-400">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                        d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-bold text-gray-900 dark:text-white">Tambah Mata Pelajaran</h3>
                                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Daftarkan mata pelajaran
                                    sekolah.</p>
                            </div>
                        </div>
                    </div>

                    <div class="p-5 sm:p-6">
                        <form @submit.prevent="saveSubject" class="space-y-5">
                            <div>
                                <label class="mb-2 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                                    Kode Mata Pelajaran
                                </label>
                                <input v-model="subjectForm.code" type="text" placeholder="Contoh: MTK"
                                    :class="inputClass" />
                                <InputError :message="subjectForm.errors.code" class="mt-1" />
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                                    Nama Mata Pelajaran
                                </label>
                                <input v-model="subjectForm.name" type="text" placeholder="Contoh: Matematika"
                                    :class="inputClass" />
                                <InputError :message="subjectForm.errors.name" class="mt-1" />
                            </div>

                            <button type="submit" :disabled="subjectForm.processing" :class="buttonClass"
                                class="w-full sm:w-auto">
                                <svg v-if="subjectForm.processing" class="h-4 w-4 animate-spin" fill="none"
                                    viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10"
                                        stroke="currentColor" stroke-width="4" />
                                    <path class="opacity-75" fill="currentColor"
                                        d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                                </svg>
                                <span>{{ subjectForm . processing ? 'Menyimpan...' : 'Tambah Mata Pelajaran' }}</span>
                            </button>
                        </form>
                    </div>

                    <div
                        class="border-t border-gray-100 bg-gray-50/70 px-5 py-4 dark:border-gray-700 dark:bg-gray-900/30 sm:px-6">
                        <div class="mb-3 flex items-center justify-between">
                            <h4 class="text-sm font-bold text-gray-800 dark:text-gray-200">Daftar Mata Pelajaran</h4>
                            <span
                                class="rounded-full bg-violet-100 px-2.5 py-1 text-xs font-semibold text-violet-700 dark:bg-violet-900/40 dark:text-violet-300">
                                {{ subjects . length }} mapel
                            </span>
                        </div>

                        <div v-if="subjects.length" class="space-y-2">
                            <div v-for="s in subjects" :key="s.id"
                                class="flex items-center gap-3 rounded-xl border border-gray-100 bg-white p-3 transition hover:border-violet-200 hover:shadow-sm dark:border-gray-700 dark:bg-gray-800 dark:hover:border-violet-800">
                                <div
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-600 dark:bg-violet-900/30 dark:text-violet-400">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253" />
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-bold text-gray-800 dark:text-gray-100">
                                        {{ s . name }}</p>
                                    <p class="mt-0.5 text-xs font-medium text-gray-500 dark:text-gray-400">Kode:
                                        {{ s . code }}</p>
                                </div>
                            </div>
                        </div>

                        <div v-else
                            class="rounded-xl border border-dashed border-gray-200 py-8 text-center dark:border-gray-700">
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Belum ada mata pelajaran.
                            </p>
                            <p class="mt-1 text-xs text-gray-400">Tambahkan mata pelajaran melalui formulir di atas.
                            </p>
                        </div>
                    </div>
                </div>

            </section>
        </div>
    </AcademicPage>
</template>
