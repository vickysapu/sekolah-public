<script setup>
import { computed, ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';

const props = defineProps({ roles: Array });

const roleNames = { teacher: 'Guru', student: 'Murid', parent: 'Orang tua' };
const labels = {
    'library.view': 'Membaca buku perpustakaan',
    'library.manage': 'Mengelola buku perpustakaan',
    'materials.view': 'Melihat materi dan tugas',
    'materials.manage': 'Membuat materi',
    'assignments.view': 'Mengunduh file jawaban tugas',
    'assignments.manage': 'Membuat dan menilai tugas',
    'assignments.submit': 'Mengumpulkan tugas',
    'exams.view': 'Melihat ujian',
    'exams.manage': 'Membuat dan menilai ujian',
    'exams.take': 'Mengerjakan ujian',
    'attendance.view': 'Melihat absensi',
    'attendance.manage': 'Mengisi absensi',
    'grades.view': 'Melihat nilai',
    'grades.manage': 'Mengisi nilai',
    'reports.view': 'Mengunduh raport',
    'reports.manage': 'Membuat raport',
    'parent.portal': 'Membuka portal orang tua',
    'notifications.view': 'Melihat notifikasi',
    'announcements.manage': 'Membuat pengumuman',
    'support.view': 'Mengirim tiket bantuan',
    'support.manage': 'Menangani semua tiket bantuan',
    'academic.view': 'Melihat struktur akademik',
    'analytics.view': 'Melihat analitik sekolah',
};

const form = useForm({ permissions: Object.fromEntries(props.roles.map((r) => [r.key, [...r.enabled]])) });
const active = ref(props.roles[0].key);
const role = computed(() => props.roles.find((r) => r.key === active.value));

const restore = () => { form.permissions[active.value] = [...role.value.defaults]; };
const save = () => form.put(route('school.permissions.update'), { preserveScroll: true });
</script>

<template>
    <Head title="Hak Akses" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">Hak akses</h2>
        </template>

        <form class="mx-auto max-w-3xl space-y-4 px-4 py-6 text-slate-800 dark:text-slate-200" @submit.prevent="save">
            <p v-if="usePage().props.flash?.status" role="status" class="text-sm font-medium text-emerald-600">{{ usePage().props.flash.status }}</p>
            <p class="text-sm text-slate-600 dark:text-slate-400">Berlaku hanya untuk sekolah ini. Hak akses administrator tidak bisa diubah.</p>

            <div class="flex gap-2">
                <button v-for="r in roles" :key="r.key" type="button" :aria-pressed="active === r.key" class="rounded-lg px-4 py-2 text-sm font-semibold" :class="active === r.key ? 'bg-indigo-600 text-white' : 'bg-white dark:bg-slate-800'" @click="active = r.key">
                    {{ roleNames[r.key] }}
                </button>
            </div>

            <div class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white dark:divide-slate-700 dark:border-slate-700 dark:bg-slate-800">
                <label v-for="p in role.assignable" :key="p" class="flex items-center justify-between gap-4 px-4 py-3 text-sm">
                    <span>{{ labels[p] ?? p }}</span>
                    <input v-model="form.permissions[active]" type="checkbox" :value="p" class="rounded text-indigo-600 focus:ring-indigo-500" />
                </label>
            </div>

            <InputError :message="Object.values(form.errors)[0]" />

            <div class="flex justify-between">
                <button type="button" class="text-sm font-semibold underline" @click="restore">Kembalikan ke bawaan</button>
                <button type="submit" :disabled="form.processing" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white disabled:opacity-50">Simpan hak akses</button>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
