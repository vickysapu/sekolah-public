<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { computed, ref } from 'vue';

const props = defineProps({ type: String, people: Object, columns: Array, classNames: Array, classrooms: Array });
const tabs = { student: 'Siswa', parent: 'Orang tua', teacher: 'Guru', employee: 'Karyawan' };
const form = useForm({ type: props.type, nomor_induk: '', nama: '', email: '', telepon: '', kelas: '', nis_anak: '' });
const file = useForm({ type: props.type, file: null });
const cn = useForm({ name: '', grade: '' });
const room = useForm({ class_name_id: '', year_name: '' });
const picked = ref([...props.columns]);
const exportUrl = computed(() => route('school.master.export', { type: props.type, columns: picked.value }));
const token = document.querySelector('meta[name="csrf-token"]')?.content;
const errors = computed(() => Object.values(usePage().props.errors ?? {}));
const field = 'rounded-lg border-slate-300 text-sm dark:border-slate-600 dark:bg-slate-900';
const btn = 'rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white';
</script>

<template>
    <Head title="Data Master" />
    <AuthenticatedLayout>
        <div class="mx-auto max-w-5xl space-y-6 px-4 py-6 text-sm text-slate-800 dark:text-slate-200">
            <nav class="flex flex-wrap gap-2">
                <Link v-for="(l, k) in tabs" :key="k" :href="route('school.master.index', { type: k })" :preserve-state="false" :class="k === type ? btn : 'px-4 py-2 underline'">{{ l }}</Link>
            </nav>
            <p v-if="usePage().props.flash?.status" role="status" class="text-emerald-700">{{ usePage().props.flash.status }}</p>
            <p v-for="e in errors" :key="e" role="alert" class="text-red-600">{{ e }}</p>

            <form @submit.prevent="form.post(route('school.master.store'), { onSuccess: () => form.reset() })" class="grid gap-2 sm:grid-cols-3">
                <input v-model="form.nomor_induk" required :placeholder="type === 'student' ? 'NIS' : 'Nomor induk / NIP'" :class="field" />
                <input v-model="form.nama" required placeholder="Nama" :class="field" />
                <input v-model="form.email" type="email" placeholder="Email (opsional)" :class="field" />
                <input v-model="form.telepon" placeholder="Telepon" :class="field" />
                <input v-if="type === 'student'" v-model="form.kelas" list="kelas" placeholder="Kelas" :class="field" />
                <input v-if="type === 'parent'" v-model="form.nis_anak" placeholder="NIS anak" :class="field" />
                <datalist id="kelas"><option v-for="c in classNames" :key="c.id" :value="c.name" /></datalist>
                <button :class="btn">Simpan</button>
            </form>

            <form @submit.prevent="file.post(route('school.master.import'))" class="flex flex-wrap items-center gap-2">
                <input type="file" accept=".csv" required @change="file.file = $event.target.files[0]" />
                <button :disabled="file.processing" :class="btn">Import CSV</button>
                <span class="text-xs text-slate-500">Wajib: nomor_induk, nama. Kolom lain bebas. Nomor induk yang sama diperbarui.</span>
            </form>

            <div class="flex flex-wrap items-center gap-3">
                <label v-for="c in columns" :key="c"><input v-model="picked" type="checkbox" :value="c" /> {{ c }}</label>
                <a :href="exportUrl" :class="btn">Export CSV</a>
                <form method="post" :action="route('school.master.generate')">
                    <input type="hidden" name="_token" :value="token" />
                    <input type="hidden" name="type" :value="type" />
                    <button :class="btn">Buat akun otomatis (maks. 200)</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-left">
                    <thead><tr><th v-for="h in ['Nomor induk', 'Nama', 'Email', 'Kelas / anak', 'Akun']" :key="h" class="py-2 pr-3">{{ h }}</th></tr></thead>
                    <tbody>
                        <tr v-for="p in people.data" :key="p.id" class="border-t border-slate-200 dark:border-slate-700">
                            <td class="py-2 pr-3">{{ p.identifier }}</td><td class="pr-3">{{ p.name }}</td><td class="pr-3">{{ p.email ?? '-' }}</td>
                            <td class="pr-3">{{ p.data?.kelas ?? p.data?.nis_anak ?? '-' }}</td><td>{{ p.member_id ? 'Sudah' : 'Belum' }}</td>
                        </tr>
                        <tr v-if="!people.data.length"><td colspan="5" class="py-4 text-slate-500">Belum ada data. Isi formulir atau import CSV.</td></tr>
                    </tbody>
                </table>
            </div>
            <Pagination :page="people" />

            <section class="grid gap-6 border-t border-slate-200 pt-4 sm:grid-cols-2 dark:border-slate-700">
                <form @submit.prevent="cn.post(route('school.master.classname'), { onSuccess: () => cn.reset() })" class="space-y-2">
                    <h2 class="font-semibold">Data nama kelas</h2>
                    <input v-model="cn.name" required placeholder="Nama, mis. 7A" :class="field" />
                    <input v-model="cn.grade" required placeholder="Tingkat, mis. 7" :class="field" />
                    <button :class="btn">Tambah nama kelas</button>
                    <p>{{ classNames.map((c) => c.name).join(', ') }}</p>
                </form>
                <form @submit.prevent="room.post(route('school.master.classroom'))" class="space-y-2">
                    <h2 class="font-semibold">Data kelas</h2>
                    <select v-model="room.class_name_id" required :class="field"><option value="" disabled>Nama kelas</option><option v-for="c in classNames" :key="c.id" :value="c.id">{{ c.name }}</option></select>
                    <input v-model="room.year_name" required placeholder="2026/2027" :class="field" />
                    <button :class="btn">Buat kelas</button>
                    <p v-for="c in classrooms" :key="c.id">{{ c.year_name }}, {{ c.name }}</p>
                </form>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
