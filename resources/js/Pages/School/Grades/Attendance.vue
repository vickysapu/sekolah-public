<script setup>
import { reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import Shell from './Shell.vue';
import { field, primary, card, termLabel } from './ui';

const props = defineProps({ terms: Array, classSubjects: Array, students: Array, records: Object, statuses: Array, filters: Object });
const filters = reactive({ ...props.filters });
const marks = ref({});
const saving = ref(false);
watch(() => [props.students, props.records], () => {
    marks.value = Object.fromEntries(props.students.map(s => [s.id, props.records[s.id] ?? '']));
}, { immediate: true });

const load = () => router.get(route('school.attendance.index'), filters, { preserveState: true, replace: true });
const fill = status => props.students.forEach(s => (marks.value[s.id] = status));
const save = () => {
    const rows = props.students.filter(s => marks.value[s.id]).map(s => ({ student_member_id: s.id, status: marks.value[s.id] }));
    saving.value = true;
    router.post(route('school.attendance.bulk'), { ...props.filters, rows }, { preserveScroll: true, onFinish: () => (saving.value = false) });
};
</script>

<template>
    <Shell title="Absensi" description="Catat kehadiran satu kelas sekaligus.">
        <div :class="card" class="flex flex-wrap gap-3">
            <select v-model="filters.academic_term_id" :class="field" aria-label="Semester" @change="load">
                <option value="" disabled>Pilih semester</option>
                <option v-for="t in terms" :key="t.id" :value="t.id">{{ termLabel(t) }}</option>
            </select>
            <select v-model="filters.class_subject_id" :class="field" aria-label="Kelas dan mapel" @change="load">
                <option value="" disabled>Pilih kelas dan mapel</option>
                <option v-for="c in classSubjects" :key="c.id" :value="c.id">{{ c.label }}</option>
            </select>
            <input v-model="filters.date" type="date" :class="field" aria-label="Tanggal" @change="load" />
        </div>

        <div v-if="students.length && filters.academic_term_id" :class="card">
            <div class="mb-3 flex flex-wrap gap-2 text-xs">
                <button v-for="s in statuses" :key="s" type="button" class="rounded-full bg-gray-100 px-3 py-1.5 capitalize dark:bg-gray-700" @click="fill(s)">Semua {{ s }}</button>
            </div>
            <div v-for="s in students" :key="s.id" class="flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 py-3 dark:border-gray-700">
                <p class="text-sm font-semibold">{{ s.name }} <span class="text-xs font-normal text-gray-500">{{ s.nis }}</span></p>
                <div class="flex flex-wrap gap-1">
                    <button v-for="st in statuses" :key="st" type="button" :aria-pressed="marks[s.id] === st" class="rounded-lg border px-3 py-1.5 text-xs font-semibold capitalize" :class="marks[s.id] === st ? 'border-blue-600 bg-blue-600 text-white' : 'border-gray-200 dark:border-gray-600'" @click="marks[s.id] = st">{{ st }}</button>
                </div>
            </div>
            <div class="flex justify-end pt-3"><button type="button" :class="primary" :disabled="saving || !Object.values(marks).some(Boolean)" @click="save">Simpan absensi</button></div>
        </div>
        <p v-else :class="card" class="text-center text-sm text-gray-500">Pilih semester dan kelas yang memiliki siswa aktif.</p>
    </Shell>
</template>
