<script setup>
import { computed, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import Shell from './Shell.vue';
import TemplateEditor from './TemplateEditor.vue';
import { field, primary, card, termLabel } from './ui';

const props = defineProps({ canManage: Boolean, terms: Array, classrooms: Array, subjects: Array, statuses: Array, templates: Array, reportCards: Array });
const term = ref('');
const classroom = ref('');
const publish = ref(false);
const selectedId = ref('');
const selected = computed(() => props.templates.find(t => t.id === selectedId.value));

const options = computed(() => [
    ...Object.entries({ student: 'Nama siswa', nis: 'NIS', classroom: 'Kelas', school: 'Nama sekolah', year: 'Tahun ajaran', semester: 'Semester', average: 'Rata-rata', note: 'Catatan guru', date: 'Tanggal cetak', table: 'Tabel nilai semua mapel' }).map(([key, label]) => ({ key, label })),
    ...props.subjects.map(s => ({ key: `subject:${s.id}`, label: `Nilai ${s.name}` })),
    ...props.statuses.map(s => ({ key: `att:${s}`, label: `Jumlah ${s}` })),
]);

const upload = useForm({ name: '', image: null });
const fileKey = ref(0);
const send = () => upload.post(route('school.templates.store'), { preserveScroll: true, onSuccess: () => { upload.reset(); fileKey.value++; selectedId.value = props.templates[0]?.id ?? ''; } });
const generateCards = () => router.post(route('school.reports.bulk'), { academic_term_id: term.value, classroom_id: classroom.value, publish: publish.value }, { preserveScroll: true });
const destroy = () => router.delete(route('school.templates.destroy', selectedId.value), { onSuccess: () => (selectedId.value = '') });
const confirming = ref(false);
</script>

<template>
    <Shell title="Raport" description="Buat raport atau lembar nilai satu kelas dengan desain sendiri.">
        <template v-if="canManage">
            <form :class="card" class="flex flex-wrap items-center gap-3" @submit.prevent="send">
                <input v-model="upload.name" :class="field" placeholder="Nama template" required />
                <input :key="fileKey" type="file" accept="image/png" class="text-sm" required @change="upload.image = $event.target.files[0]" />
                <button :class="primary" :disabled="upload.processing">Unggah desain PNG</button>
            </form>

            <div :class="card" class="flex flex-wrap items-center gap-3">
                <select v-model="term" :class="field" aria-label="Semester"><option value="" disabled>Pilih semester</option><option v-for="t in terms" :key="t.id" :value="t.id">{{ termLabel(t) }}</option></select>
                <select v-model="classroom" :class="field" aria-label="Kelas"><option value="" disabled>Pilih kelas</option><option v-for="c in classrooms" :key="c.id" :value="c.id">{{ c.label }}</option></select>
                <select v-model="selectedId" :class="field" aria-label="Template" @change="confirming = false"><option value="" disabled>Pilih template</option><option v-for="t in templates" :key="t.id" :value="t.id">{{ t.name }}</option></select>
                <label class="flex items-center gap-2 text-sm"><input v-model="publish" type="checkbox" class="rounded" /> Terbitkan ke siswa</label>
                <button type="button" :class="primary" :disabled="!term || !classroom" @click="generateCards">Buat raport satu kelas</button>
                <a v-if="term && classroom && selected?.fields.length" :href="route('school.templates.generate', { id: selectedId, academic_term_id: term, classroom_id: classroom })" :class="primary">Unduh PDF dari template</a>
                <template v-if="selected">
                    <button v-if="!confirming" type="button" class="text-sm text-rose-600" @click="confirming = true">Hapus template</button>
                    <button v-else type="button" class="text-sm font-bold text-rose-600" @click="destroy(); confirming = false">Ya, hapus</button>
                </template>
            </div>

            <TemplateEditor v-if="selected" :key="selected.id" :template="selected" :options="options" />
        </template>

        <div :class="card">
            <h2 class="font-bold">Raport digital</h2>
            <div v-for="r in reportCards" :key="r.id" class="flex items-center justify-between gap-3 border-t border-gray-100 py-3 text-sm dark:border-gray-700">
                <p><span class="font-semibold">{{ r.student }}</span><span class="block text-xs text-gray-500">{{ r.classroom }} · {{ r.term }} · Rata-rata {{ r.average }} · {{ r.status }}</span></p>
                <a :href="r.pdf_url" class="text-xs font-bold text-blue-600">Unduh PDF</a>
            </div>
            <p v-if="!reportCards.length" class="py-3 text-sm text-gray-500">Belum ada raport.</p>
        </div>
    </Shell>
</template>
