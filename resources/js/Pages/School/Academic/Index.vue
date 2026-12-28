<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';

defineProps({
    terms: Array,
    classrooms: Array,
    subjects: Array,
    teachers: Array,
    students: Array,
    events: Array,
    enrollments: Array,
});

const statusLabel = { planned: 'Direncanakan', active: 'Aktif', closed: 'Ditutup' };
const eventTypeLabel = { holiday: 'Hari Libur', exam: 'Ujian', activity: 'Kegiatan', academic: 'Akademik' };
const enrollStatusLabel = { active: 'Aktif', transferred: 'Pindah', completed: 'Selesai' };
const box = 'rounded-lg border border-gray-200 p-4 dark:border-gray-700';
const field = 'w-full rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900';
const btn = 'rounded-md bg-indigo-600 px-4 py-1.5 text-sm text-white hover:bg-indigo-700 disabled:opacity-50';

const termForm = useForm({ year_name: '', semester: 1, starts_on: '', ends_on: '' });
const classForm = useForm({ year_name: '', name: '', grade: '' });
const subjectForm = useForm({ code: '', name: '' });
const assignForm = useForm({ classroom_id: '', subject_id: '', teacher_member_id: '' });
const eventForm = useForm({ year_name: '', title: '', type: 'holiday', starts_on: '', ends_on: '', description: '' });
const enrollForm = useForm({ classroom_id: '', student_member_id: '', joined_on: '', note: '' });
const transferForm = useForm({ enrollment_id: '', target_classroom_id: '', transfer_date: '', note: '' });

const act = (name, id) => router.post(route(name, id), {}, { preserveScroll: true });
const delEvent = (id) => router.delete(route('school.academic.events.destroy', id), { preserveScroll: true });

const saveTerm = () => termForm.post(route('school.academic.terms.store'), { preserveScroll: true, onSuccess: () => termForm.reset() });
const saveClass = () => classForm.post(route('school.academic.classrooms.store'), { preserveScroll: true, onSuccess: () => classForm.reset('name', 'grade') });
const saveSubject = () => subjectForm.post(route('school.academic.subjects.store'), { preserveScroll: true, onSuccess: () => subjectForm.reset() });
const saveAssign = () => {
    assignForm.transform((d) => ({ subject_id: d.subject_id, teacher_member_id: d.teacher_member_id || null }))
        .post(route('school.academic.assign', assignForm.classroom_id), { preserveScroll: true });
};
const saveEvent = () => eventForm.post(route('school.academic.events.store'), { preserveScroll: true, onSuccess: () => eventForm.reset('title', 'starts_on', 'ends_on', 'description') });
const saveEnroll = () => enrollForm.post(route('school.academic.enroll', enrollForm.classroom_id), { preserveScroll: true, onSuccess: () => enrollForm.reset('student_member_id', 'note') });
const saveTransfer = () => transferForm.post(route('school.academic.transfer', transferForm.enrollment_id), { preserveScroll: true, onSuccess: () => transferForm.reset() });
</script>

<template>
    <Head title="Struktur Akademik" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Struktur Akademik</h2>
        </template>

        <div class="mx-auto max-w-5xl space-y-6 px-4 py-6 text-gray-800 dark:text-gray-200">
            <div v-if="usePage().props.flash?.status" class="text-sm text-green-600">{{ usePage().props.flash.status }}</div>

            <section :class="box">
                <h3 class="font-semibold">Tahun ajaran dan semester</h3>
                <form @submit.prevent="saveTerm" class="mt-3 grid gap-3 sm:grid-cols-5">
                    <div><input v-model="termForm.year_name" placeholder="2026/2027" :class="field" /><InputError :message="termForm.errors.year_name" /></div>
                    <div>
                        <select v-model="termForm.semester" :class="field"><option :value="1">Semester 1</option><option :value="2">Semester 2</option></select>
                        <InputError :message="termForm.errors.semester" />
                    </div>
                    <div><input v-model="termForm.starts_on" type="date" :class="field" /><InputError :message="termForm.errors.starts_on" /></div>
                    <div><input v-model="termForm.ends_on" type="date" :class="field" /><InputError :message="termForm.errors.ends_on" /></div>
                    <div><button :disabled="termForm.processing" :class="btn">Tambah</button></div>
                </form>
                <InputError class="mt-2" :message="usePage().props.errors?.status" />
                <table class="mt-4 min-w-full text-left text-sm">
                    <tbody>
                        <tr v-for="t in terms" :key="t.id" class="border-t border-gray-200 dark:border-gray-700">
                            <td class="py-2">{{ t.year_name }} · Semester {{ t.semester }}</td>
                            <td>{{ t.starts_on }} s/d {{ t.ends_on }}</td>
                            <td>{{ statusLabel[t.status] }}</td>
                            <td class="text-right">
                                <button v-if="t.status === 'planned'" @click="act('school.academic.terms.activate', t.id)" class="text-indigo-600 underline dark:text-indigo-400">Aktifkan</button>
                                <button v-if="t.status === 'active'" @click="act('school.academic.terms.close', t.id)" class="text-red-600 underline">Tutup</button>
                            </td>
                        </tr>
                        <tr v-if="!terms.length"><td class="py-4 text-gray-500">Belum ada semester.</td></tr>
                    </tbody>
                </table>
            </section>

            <div class="grid gap-6 lg:grid-cols-2">
                <section :class="box">
                    <h3 class="font-semibold">Kelas</h3>
                    <form @submit.prevent="saveClass" class="mt-3 space-y-2">
                        <div><input v-model="classForm.year_name" placeholder="Tahun ajaran, 2026/2027" :class="field" /><InputError :message="classForm.errors.year_name" /></div>
                        <div><input v-model="classForm.name" placeholder="Nama kelas, mis. 7A" :class="field" /><InputError :message="classForm.errors.name" /></div>
                        <div><input v-model="classForm.grade" placeholder="Tingkat, mis. 7" :class="field" /><InputError :message="classForm.errors.grade" /></div>
                        <button :disabled="classForm.processing" :class="btn">Tambah kelas</button>
                    </form>
                </section>

                <section :class="box">
                    <h3 class="font-semibold">Mata pelajaran</h3>
                    <form @submit.prevent="saveSubject" class="mt-3 space-y-2">
                        <div><input v-model="subjectForm.code" placeholder="Kode, mis. MTK" :class="field" /><InputError :message="subjectForm.errors.code" /></div>
                        <div><input v-model="subjectForm.name" placeholder="Nama mata pelajaran" :class="field" /><InputError :message="subjectForm.errors.name" /></div>
                        <button :disabled="subjectForm.processing" :class="btn">Tambah mapel</button>
                    </form>
                    <p class="mt-3 text-sm text-gray-500">{{ subjects.map((s) => s.code).join(', ') || 'Belum ada mapel.' }}</p>
                </section>
            </div>

            <section :class="box">
                <h3 class="font-semibold">Penugasan guru per kelas</h3>
                <form @submit.prevent="saveAssign" class="mt-3 grid gap-3 sm:grid-cols-4">
                    <select v-model="assignForm.classroom_id" :class="field">
                        <option value="" disabled>Kelas</option>
                        <option v-for="c in classrooms.filter((c) => !c.locked)" :key="c.id" :value="c.id">{{ c.year_name }} · {{ c.name }}</option>
                    </select>
                    <div>
                        <select v-model="assignForm.subject_id" :class="field">
                            <option value="" disabled>Mata pelajaran</option>
                            <option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.name }}</option>
                        </select>
                        <InputError :message="assignForm.errors.subject_id" />
                    </div>
                    <div>
                        <select v-model="assignForm.teacher_member_id" :class="field">
                            <option value="">Belum ada guru</option>
                            <option v-for="t in teachers" :key="t.id" :value="t.id">{{ t.name }}</option>
                        </select>
                        <InputError :message="assignForm.errors.teacher_member_id" />
                    </div>
                    <button :disabled="assignForm.processing || !assignForm.classroom_id" :class="btn">Simpan</button>
                </form>
                <InputError class="mt-2" :message="assignForm.errors.classroom" />

                <div v-for="c in classrooms" :key="c.id" class="mt-4 text-sm">
                    <p class="font-medium">{{ c.year_name }} · {{ c.name }} (tingkat {{ c.grade }})<span v-if="c.locked" class="ms-2 text-xs text-gray-500">terkunci</span></p>
                    <ul class="ms-4 list-disc text-gray-600 dark:text-gray-300">
                        <li v-for="a in c.assignments" :key="a.id">{{ a.subject }}: {{ a.teacher ?? 'belum ada guru' }}</li>
                        <li v-if="!c.assignments.length" class="list-none text-gray-500">Belum ada mapel.</li>
                    </ul>
                </div>
            </section>

            <section :class="box">
                <h3 class="font-semibold">Kalender akademik &amp; hari libur</h3>
                <form @submit.prevent="saveEvent" class="mt-3 grid gap-3 sm:grid-cols-6">
                    <div><input v-model="eventForm.year_name" placeholder="2026/2027" :class="field" /><InputError :message="eventForm.errors.year_name" /></div>
                    <div class="sm:col-span-2"><input v-model="eventForm.title" placeholder="Judul agenda / hari libur" :class="field" /><InputError :message="eventForm.errors.title" /></div>
                    <div>
                        <select v-model="eventForm.type" :class="field">
                            <option value="holiday">Hari Libur</option>
                            <option value="exam">Ujian</option>
                            <option value="activity">Kegiatan</option>
                            <option value="academic">Akademik</option>
                        </select>
                        <InputError :message="eventForm.errors.type" />
                    </div>
                    <div><input v-model="eventForm.starts_on" type="date" :class="field" /><InputError :message="eventForm.errors.starts_on" /></div>
                    <div><input v-model="eventForm.ends_on" type="date" :class="field" /><InputError :message="eventForm.errors.ends_on" /></div>
                    <div class="sm:col-span-5"><input v-model="eventForm.description" placeholder="Catatan opsional" :class="field" /></div>
                    <div><button :disabled="eventForm.processing" :class="btn">Tambah</button></div>
                </form>
                <table class="mt-4 min-w-full text-left text-sm">
                    <tbody>
                        <tr v-for="e in events" :key="e.id" class="border-t border-gray-200 dark:border-gray-700">
                            <td class="py-2">{{ e.year_name }}</td>
                            <td>{{ eventTypeLabel[e.type] ?? e.type }}</td>
                            <td class="font-medium">{{ e.title }}</td>
                            <td>{{ e.starts_on }} s/d {{ e.ends_on }}</td>
                            <td class="text-right">
                                <button v-if="!e.locked" @click="delEvent(e.id)" class="text-red-600 underline">Hapus</button>
                                <span v-else class="text-xs text-gray-500">Terkunci</span>
                            </td>
                        </tr>
                        <tr v-if="!events?.length"><td class="py-4 text-gray-500">Belum ada agenda kalender.</td></tr>
                    </tbody>
                </table>
            </section>

            <section :class="box">
                <h3 class="font-semibold">Keanggotaan siswa &amp; riwayat perpindahan kelas</h3>
                <div class="mt-3 grid gap-6 lg:grid-cols-2">
                    <form @submit.prevent="saveEnroll" class="space-y-2">
                        <p class="text-sm font-medium">Masukkan siswa ke kelas</p>
                        <select v-model="enrollForm.classroom_id" :class="field">
                            <option value="" disabled>Pilih kelas</option>
                            <option v-for="c in classrooms.filter((c) => !c.locked)" :key="c.id" :value="c.id">{{ c.year_name }} · {{ c.name }}</option>
                        </select>
                        <select v-model="enrollForm.student_member_id" :class="field">
                            <option value="" disabled>Pilih siswa</option>
                            <option v-for="s in students" :key="s.id" :value="s.id">{{ s.name }} ({{ s.nis || '-' }})</option>
                        </select>
                        <InputError :message="enrollForm.errors.student_member_id" />
                        <input v-model="enrollForm.joined_on" type="date" :class="field" />
                        <InputError :message="enrollForm.errors.joined_on" />
                        <input v-model="enrollForm.note" placeholder="Catatan opsional" :class="field" />
                        <button :disabled="enrollForm.processing || !enrollForm.classroom_id" :class="btn">Daftarkan</button>
                    </form>

                    <form @submit.prevent="saveTransfer" class="space-y-2">
                        <p class="text-sm font-medium">Pindahkan siswa ke kelas lain</p>
                        <select v-model="transferForm.enrollment_id" :class="field">
                            <option value="" disabled>Pilih keanggotaan aktif</option>
                            <option v-for="en in enrollments.filter((x) => x.status === 'active' && !x.locked)" :key="en.id" :value="en.id">
                                {{ en.year_name }} · {{ en.classroom_name }} — {{ en.student_name }}
                            </option>
                        </select>
                        <select v-model="transferForm.target_classroom_id" :class="field">
                            <option value="" disabled>Pilih kelas tujuan</option>
                            <option v-for="c in classrooms.filter((c) => !c.locked)" :key="c.id" :value="c.id">{{ c.year_name }} · {{ c.name }}</option>
                        </select>
                        <InputError :message="transferForm.errors.target_classroom_id" />
                        <input v-model="transferForm.transfer_date" type="date" :class="field" />
                        <InputError :message="transferForm.errors.transfer_date" />
                        <input v-model="transferForm.note" placeholder="Alasan pindah" :class="field" />
                        <button :disabled="transferForm.processing || !transferForm.enrollment_id" :class="btn">Pindahkan</button>
                    </form>
                </div>

                <table class="mt-4 min-w-full text-left text-sm">
                    <thead>
                        <tr class="border-t border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-700">
                            <th class="py-2">Tahun</th>
                            <th>Kelas</th>
                            <th>Siswa</th>
                            <th>Status</th>
                            <th>Masuk</th>
                            <th>Keluar</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="en in enrollments" :key="en.id" class="border-t border-gray-200 dark:border-gray-700">
                            <td class="py-2">{{ en.year_name }}</td>
                            <td>{{ en.classroom_name }}</td>
                            <td>{{ en.student_name }} ({{ en.student_nis || '-' }})</td>
                            <td>{{ enrollStatusLabel[en.status] ?? en.status }}</td>
                            <td>{{ en.joined_on }}</td>
                            <td>{{ en.left_on ?? '-' }}</td>
                            <td>{{ en.note ?? '-' }}</td>
                        </tr>
                        <tr v-if="!enrollments?.length"><td colspan="7" class="py-4 text-gray-500">Belum ada keanggotaan siswa.</td></tr>
                    </tbody>
                </table>
            </section>
        </div>
    </AuthenticatedLayout>
</template>