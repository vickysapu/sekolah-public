<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { reactive } from 'vue';

defineProps({ canHandle: Boolean, items: Array });
const types = { access: 'Lihat data', correction: 'Perbaiki data', export: 'Salinan data', deletion: 'Hapus data' };
const statuses = { open: 'Baru', in_progress: 'Diproses', done: 'Selesai', rejected: 'Ditolak' };
const form = useForm({ type: 'access', detail: '' });
const send = () => form.post(route('school.requests.store'), { onSuccess: () => form.reset() });
const replies = reactive({});
const reply = (r) => (replies[r.id] ??= useForm({ status: 'in_progress', response: r.response ?? '' }));
const field = 'w-full rounded-lg border-slate-300 text-sm dark:border-slate-600 dark:bg-slate-900';
const btn = 'rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50';
</script>

<template>
    <Head title="Permintaan Data" />
    <AuthenticatedLayout>
        <div class="mx-auto max-w-3xl space-y-4 px-4 py-6 text-slate-800 dark:text-slate-200">
            <h1 class="text-xl font-semibold">Permintaan data pribadi</h1>
            <form @submit.prevent="send" class="space-y-2">
                <select v-model="form.type" aria-label="Jenis" :class="field"><option v-for="(l, k) in types" :key="k" :value="k">{{ l }}</option></select>
                <textarea v-model="form.detail" required aria-label="Rincian" placeholder="Jelaskan permintaan Anda" :class="field" />
                <InputError :message="form.errors.detail" />
                <button :disabled="form.processing" :class="btn">Kirim permintaan</button>
            </form>
            <p v-if="!items.length" class="text-sm text-slate-500">Belum ada permintaan.</p>
            <div v-for="r in items" :key="r.id" class="space-y-2 border-t border-slate-200 pt-3 text-sm dark:border-slate-700">
                <p class="font-semibold">{{ types[r.type] }}, {{ r.name }} ({{ statuses[r.status] }})</p>
                <p>{{ r.detail }}</p>
                <p v-if="r.response">Jawaban: {{ r.response }}</p>
                <form v-if="canHandle && ['open', 'in_progress'].includes(r.status)" @submit.prevent="reply(r).patch(route('school.requests.update', r.id))" class="space-y-2">
                    <select v-model="reply(r).status" aria-label="Status" :class="field">
                        <option value="in_progress">Diproses</option><option value="done">Selesai</option><option value="rejected">Ditolak</option>
                    </select>
                    <input v-model="reply(r).response" required aria-label="Jawaban" placeholder="Jawaban untuk pemohon" :class="field" />
                    <button :class="btn">Simpan jawaban</button>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
