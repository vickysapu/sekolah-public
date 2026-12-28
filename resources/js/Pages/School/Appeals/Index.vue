<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { reactive } from 'vue';

defineProps({ isStudent: Boolean, canCorrect: Boolean, appeals: Array, grades: Array });
const statuses = { open: 'Diproses', accepted: 'Diterima', rejected: 'Ditolak' };
const form = useForm({ student_grade_id: '', reason: '' });
const send = () => form.post(route('school.appeals.store'), { onSuccess: () => form.reset() });
const drafts = reactive({});
const draft = (a) => (drafts[a.id] ??= useForm({ status: 'rejected', decision_note: '', score_after: a.score_before }));
const field = 'w-full rounded-lg border-slate-300 text-sm dark:border-slate-600 dark:bg-slate-900';
const btn = 'rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50';
</script>

<template>
    <Head title="Keberatan Nilai" />
    <AuthenticatedLayout>
        <div class="mx-auto max-w-3xl space-y-4 px-4 py-6 text-slate-800 dark:text-slate-200">
            <h1 class="text-xl font-semibold">Keberatan nilai</h1>
            <form v-if="isStudent" @submit.prevent="send" class="space-y-2">
                <select v-model="form.student_grade_id" required aria-label="Nilai" :class="field">
                    <option value="" disabled>Pilih nilai</option>
                    <option v-for="g in grades" :key="g.id" :value="g.id">{{ g.label }}</option>
                </select>
                <textarea v-model="form.reason" required minlength="10" aria-label="Alasan" placeholder="Alasan keberatan" :class="field" />
                <InputError :message="form.errors.reason || form.errors.student_grade_id" />
                <button :disabled="form.processing" :class="btn">Kirim keberatan</button>
            </form>
            <p v-if="!appeals.length" class="text-sm text-slate-500">Belum ada keberatan.</p>
            <div v-for="a in appeals" :key="a.id" class="space-y-2 border-t border-slate-200 pt-3 text-sm dark:border-slate-700">
                <p class="font-semibold">{{ a.student }}, {{ a.label }} ({{ statuses[a.status] }})</p>
                <p>Nilai {{ a.score_before }}<span v-if="a.score_after !== null"> menjadi {{ a.score_after }}</span>. {{ a.reason }}</p>
                <p v-if="a.decision_note">Keputusan: {{ a.decision_note }}</p>
                <form v-if="!isStudent && a.status === 'open'" @submit.prevent="draft(a).post(route('school.appeals.decide', a.id))" class="space-y-2">
                    <select v-model="draft(a).status" aria-label="Keputusan" :class="field">
                        <option value="rejected">Tolak</option><option v-if="canCorrect" value="accepted">Terima dan ubah nilai</option>
                    </select>
                    <input v-if="draft(a).status === 'accepted'" v-model="draft(a).score_after" type="number" min="0" max="100" step="0.01" aria-label="Nilai baru" :class="field" />
                    <input v-model="draft(a).decision_note" required minlength="5" aria-label="Catatan" placeholder="Alasan keputusan" :class="field" />
                    <InputError :message="draft(a).errors.status || draft(a).errors.score_after" />
                    <button :class="btn">Simpan keputusan</button>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
