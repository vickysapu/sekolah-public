<script setup>
import { computed, ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';

const props = defineProps({ roles: Array });

const roleInfo = {
    teacher: { name: 'Guru', note: 'Mengajar dan menilai kelasnya' },
    student: { name: 'Murid', note: 'Belajar dan melihat datanya sendiri' },
    parent: { name: 'Orang tua', note: 'Memantau anak yang terverifikasi' },
};

// Kunci = awalan permission. Awalan yang belum terdaftar tetap tampil dengan namanya sendiri.
const modules = {
    library: 'Perpustakaan', materials: 'Materi belajar', assignments: 'Tugas',
    exams: 'Ujian', attendance: 'Absensi', grades: 'Nilai', reports: 'Raport',
    notifications: 'Notifikasi', announcements: 'Pengumuman', support: 'Bantuan',
    kb: 'Artikel panduan', academic: 'Struktur akademik', analytics: 'Analitik',
    accounts: 'Akun', masterdata: 'Data master', permissions: 'Hak akses',
    appeals: 'Keberatan nilai', data: 'Data pribadi', parent: 'Portal orang tua',
};

const labels = {
    'library.view': 'Baca buku', 'library.manage': 'Kelola buku',
    'materials.view': 'Lihat materi dan tugas', 'materials.manage': 'Buat materi',
    'assignments.view': 'Unduh jawaban', 'assignments.manage': 'Buat dan nilai', 'assignments.submit': 'Kumpulkan',
    'exams.view': 'Lihat ujian', 'exams.manage': 'Buat dan nilai', 'exams.take': 'Kerjakan',
    'attendance.view': 'Lihat absensi', 'attendance.manage': 'Isi absensi',
    'grades.view': 'Lihat nilai', 'grades.manage': 'Isi nilai', 'grades.correct': 'Koreksi nilai',
    'reports.view': 'Unduh raport', 'reports.manage': 'Buat raport',
    'notifications.view': 'Terima notifikasi', 'announcements.manage': 'Kirim pengumuman',
    'support.view': 'Kirim tiket', 'support.manage': 'Tangani semua tiket', 'kb.manage': 'Tulis artikel',
    'academic.view': 'Lihat', 'academic.manage': 'Atur', 'analytics.view': 'Lihat analitik',
    'accounts.view': 'Lihat daftar akun', 'masterdata.manage': 'Kelola data', 'permissions.manage': 'Buka halaman ini',
    'parent.portal': 'Buka portal',
};
const label = (p) => labels[p] ?? p.split('.')[1];

const form = useForm({ permissions: Object.fromEntries(props.roles.map((r) => [r.key, [...r.enabled]])) });
const active = ref(props.roles[0].key);
const role = computed(() => props.roles.find((r) => r.key === active.value));
const selected = computed(() => form.permissions[active.value]);

const cards = computed(() => {
    const groups = {};
    for (const p of role.value.assignable) (groups[p.split('.')[0]] ??= []).push(p);
    return Object.entries(groups).map(([key, items]) => {
        const on = items.filter((p) => selected.value.includes(p)).length;
        const title = modules[key] ?? key;
        return { key, title, items, on, state: on === 0 ? 'Mati' : on === items.length ? 'Akses penuh' : 'Sebagian' };
    });
});

const setList = (list) => { form.permissions[active.value] = list; };

// Aksi lain butuh "lihat": menyalakannya ikut menyalakan "lihat", mematikan "lihat" mematikan semuanya.
const toggle = (p, items) => {
    const view = items.find((i) => i.endsWith('.view'));
    const next = new Set(selected.value);
    if (next.has(p)) {
        (p === view ? items : [p]).forEach((i) => next.delete(i));
    } else {
        next.add(p);
        if (view) next.add(view);
    }
    setList([...next]);
};

const toggleCard = (card) => {
    const rest = selected.value.filter((p) => !card.items.includes(p));
    setList(card.on ? rest : [...rest, ...card.items]);
};

const same = (a, b) => [...a].sort().join() === [...b].sort().join();
const changed = computed(() => props.roles.filter((r) => !same(form.permissions[r.key], r.enabled)));

const restore = () => setList([...role.value.defaults]);
const cancel = () => props.roles.forEach((r) => { form.permissions[r.key] = [...r.enabled]; });
const save = () => form.put(route('school.permissions.update'), { preserveScroll: true });

const ring = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900';
</script>

<template>
    <Head title="Hak Akses" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">Hak akses</h2>
        </template>

        <form class="mx-auto max-w-5xl space-y-6 px-4 py-6 text-slate-800 dark:text-slate-200" @submit.prevent="save">
            <p v-if="usePage().props.flash?.status" role="status" class="rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">{{ usePage().props.flash.status }}</p>

            <div class="grid gap-3 sm:grid-cols-3" role="group" aria-label="Pilih peran">
                <button v-for="r in roles" :key="r.key" type="button" :aria-pressed="active === r.key" @click="active = r.key"
                    class="rounded-2xl border-2 p-4 text-left" :class="[ring, active === r.key ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-200 bg-white hover:border-indigo-300 dark:border-slate-700 dark:bg-slate-800']">
                    <span class="block text-lg font-bold">{{ roleInfo[r.key].name }}</span>
                    <span class="block text-sm opacity-80">{{ roleInfo[r.key].note }}</span>
                    <span class="mt-2 block text-sm font-semibold">{{ form.permissions[r.key].length }} dari {{ r.assignable.length }} izin aktif</span>
                </button>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                <p class="text-slate-600 dark:text-slate-400">Ketuk tombol untuk menyalakan atau mematikan. Hanya berlaku di sekolah ini.</p>
                <button type="button" @click="restore" class="min-h-11 rounded-lg px-3 font-semibold text-indigo-700 underline dark:text-indigo-300" :class="ring">Kembalikan {{ roleInfo[active].name }} ke bawaan</button>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <section v-for="c in cards" :key="active + c.key" :aria-labelledby="'fitur-' + c.key"
                    class="rounded-2xl border p-4" :class="c.on ? 'border-indigo-300 bg-white dark:border-indigo-700 dark:bg-slate-800' : 'border-dashed border-slate-300 bg-slate-100 dark:border-slate-700 dark:bg-slate-900'">
                    <div class="flex items-start gap-3">
                        <div class="min-w-0 flex-1">
                            <h3 :id="'fitur-' + c.key" class="font-bold">{{ c.title }}</h3>
                            <p class="text-xs text-slate-600 dark:text-slate-400">{{ c.state }}</p>
                        </div>
                        <button type="button" @click="toggleCard(c)" :aria-label="(c.on ? 'Matikan ' : 'Nyalakan ') + c.title"
                            class="min-h-11 rounded-lg px-2 text-xs font-semibold text-indigo-700 underline dark:text-indigo-300" :class="ring">
                            {{ c.on ? 'Matikan' : 'Nyalakan' }}
                        </button>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button v-for="p in c.items" :key="p" type="button" :aria-pressed="selected.includes(p)" @click="toggle(p, c.items)"
                            class="min-h-11 rounded-full border px-4 text-sm font-semibold"
                            :class="[ring, selected.includes(p) ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-dashed border-slate-400 bg-white text-slate-600 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300']">
                            {{ label(p) }}
                        </button>
                    </div>
                </section>
            </div>

            <InputError :message="Object.values(form.errors)[0]" />

            <div v-if="changed.length" class="sticky bottom-3 flex flex-wrap items-center justify-end gap-3 rounded-2xl border border-slate-200 bg-white p-3 shadow-lg dark:border-slate-700 dark:bg-slate-800">
                <p class="me-auto text-sm font-medium" role="status">Belum disimpan: {{ changed.map((r) => roleInfo[r.key].name).join(', ') }}</p>
                <button type="button" @click="cancel" class="min-h-11 rounded-lg px-3 text-sm font-semibold" :class="ring">Batalkan</button>
                <button type="submit" :disabled="form.processing" class="min-h-11 rounded-lg bg-indigo-600 px-5 text-sm font-semibold text-white disabled:opacity-50" :class="ring">
                    {{ form.processing ? 'Menyimpan...' : 'Simpan hak akses' }}
                </button>
            </div>
        </form>
    </AuthenticatedLayout>
</template>