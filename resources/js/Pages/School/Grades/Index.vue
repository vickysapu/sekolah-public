<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import Shell from './Shell.vue';
import { field, primary, card, termLabel } from './ui';

const props = defineProps({ canManage: Boolean, canCorrect: Boolean, terms: Array, classSubjects: Array, components: Array, students: Array, grades: Array, filters: Object });
const filters = reactive({ ...props.filters });
const load = () => router.get(route('school.grades.index'), filters, { preserveState: true, replace: true });

const key = (s, c) => `${s}-${c}`;
const saved = computed(() => Object.fromEntries(props.grades.map(g => [key(g.student_member_id, g.grade_component_id), g])));
const scores = ref({});
watch(() => [props.grades, props.students, props.components], () => {
    scores.value = {};
    props.grades.forEach(g => (scores.value[key(g.student_member_id, g.grade_component_id)] = Number(g.score)));
}, { immediate: true });

const changed = computed(() => props.students.flatMap(s => props.components.map(c => {
    const k = key(s.id, c.id);
    const score = scores.value[k];
    const old = saved.value[k];
    return score === '' || score === undefined || old?.is_published || Number(old?.score ?? NaN) === score
        ? null : { student_member_id: s.id, grade_component_id: c.id, score };
})).filter(Boolean));
const save = () => router.post(route('school.grades.bulk'), { rows: changed.value }, { preserveScroll: true });
const publish = () => router.post(route('school.grades.publish-all'), { ...props.filters }, { preserveScroll: true });

const comp = useForm({ name: '', weight: 30 });
const addComponent = () => comp.transform(d => ({ ...d, ...props.filters }))
    .post(route('school.grades.components.store'), { preserveScroll: true, onSuccess: () => comp.reset() });

const fixing = ref(null);
const fix = useForm({ score: '', reason: '' });
const openFix = g => { fixing.value = g; fix.score = g.score; fix.reason = ''; };
const saveFix = () => fix.post(route('school.grades.correct', fixing.value.id), { preserveScroll: true, onSuccess: () => (fixing.value = null) });
</script>

<template>
    <Shell title="Nilai" description="Isi nilai satu kali. PDF dari template dibuat di menu Raport.">
        <div :class="card" class="flex flex-wrap gap-3">
            <select v-model="filters.academic_term_id" :class="field" aria-label="Semester" @change="load">
                <option value="" disabled>Pilih semester</option>
                <option v-for="t in terms" :key="t.id" :value="t.id">{{ termLabel(t) }}</option>
            </select>
            <select v-model="filters.class_subject_id" :class="field" aria-label="Kelas dan mapel" @change="load">
                <option value="" disabled>Pilih kelas dan mapel</option>
                <option v-for="c in classSubjects" :key="c.id" :value="c.id">{{ c.label }}</option>
            </select>
        </div>

        <template v-if="props.filters.academic_term_id && props.filters.class_subject_id">
            <form v-if="canManage" :class="card" class="flex flex-wrap items-center gap-3" @submit.prevent="addComponent">
                <input v-model="comp.name" :class="field" placeholder="Komponen, misalnya UTS" required />
                <input v-model.number="comp.weight" :class="field" class="w-24" type="number" min="1" max="100" aria-label="Bobot (%)" required />
                <button :class="primary" :disabled="comp.processing">Tambah komponen</button>
            </form>

            <div :class="card" class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead><tr><th class="py-2">Siswa</th><th v-for="c in components" :key="c.id" class="px-2">{{ c.name }} <span class="font-normal text-gray-500">{{ c.weight }}%</span></th></tr></thead>
                    <tbody>
                        <tr v-for="s in students" :key="s.id" class="border-t border-gray-100 dark:border-gray-700">
                            <td class="py-2 font-semibold">{{ s.name }}</td>
                            <td v-for="c in components" :key="c.id" class="px-2 py-2">
                                <input v-model.number="scores[key(s.id, c.id)]" type="number" min="0" max="100" step="0.5" class="w-24" :class="field" :aria-label="`${c.name} ${s.name}`" :disabled="!canManage || saved[key(s.id, c.id)]?.is_published" />
                                <button v-if="canCorrect && saved[key(s.id, c.id)]?.is_published" type="button" class="ml-1 text-xs text-blue-600" @click="openFix(saved[key(s.id, c.id)])">Koreksi</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div v-if="canManage" class="flex justify-end gap-3 pt-3">
                    <button type="button" class="text-sm font-semibold text-blue-600 disabled:opacity-40" :disabled="changed.length > 0 || !grades.length" @click="publish">Publikasikan</button>
                    <button type="button" :class="primary" :disabled="!changed.length" @click="save">Simpan {{ changed.length }} nilai</button>
                </div>
            </div>

            <form v-if="fixing" :class="card" class="flex flex-wrap gap-3" @submit.prevent="saveFix">
                <input v-model.number="fix.score" type="number" min="0" max="100" step="0.5" :class="field" required aria-label="Nilai baru" />
                <input v-model="fix.reason" :class="field" class="flex-1" placeholder="Alasan koreksi" minlength="5" required />
                <button :class="primary">Simpan koreksi</button>
                <button type="button" @click="fixing = null">Batal</button>
            </form>

        </template>
    </Shell>
</template>
