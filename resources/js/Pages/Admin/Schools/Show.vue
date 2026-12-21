<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';

const props = defineProps({ school: Object, documents: Array, members: Array, actions: Array });

const actionLabels = {
    review: 'Mulai tinjau', approve: 'Setujui', revise: 'Minta revisi',
    reject: 'Tolak', suspend: 'Tangguhkan', reactivate: 'Aktifkan kembali',
};
const actionTones = {
    revise: 'bg-amber-600 hover:bg-amber-700', reject: 'bg-red-600 hover:bg-red-700', suspend: 'bg-red-600 hover:bg-red-700',
};
const profileLabels = {
    ownership: 'Status', address: 'Alamat', city: 'Kota/Kabupaten', province: 'Provinsi', phone: 'Telepon',
    email: 'Email', responsible_name: 'Penanggung jawab', responsible_position: 'Jabatan',
    responsible_phone: 'Telepon penanggung jawab', teacher_count: 'Jumlah guru', student_count: 'Jumlah murid',
};

const form = useForm({ action: '', note: '' });

const run = (action) => {
    form.action = action;
    form.post(route('admin.schools.transition', props.school.id), {
        preserveScroll: true,
        onSuccess: () => form.reset('note'),
    });
};

const kb = (b) => Math.max(1, Math.round(b / 1024)) + ' KB';
</script>

<template>
    <Head :title="school.name" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">{{ school.name }}</h2>
        </template>

        <div class="mx-auto max-w-4xl space-y-6 px-4 py-8 text-slate-800 dark:text-slate-200">
            <Link :href="route('admin.schools.index')" class="inline-block text-sm font-semibold text-indigo-600 transition hover:-translate-x-1 dark:text-indigo-400">&larr; Daftar sekolah</Link>

            <div v-if="usePage().props.flash?.status" role="status" class="rise rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ usePage().props.flash.status }}</div>

            <section class="rise rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                <h3 class="font-bold">Data sekolah</h3>
                <dl class="mt-4 grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500 dark:text-slate-400">Status</dt><dd class="font-semibold text-indigo-600 dark:text-indigo-400">{{ school.status }}</dd></div>
                    <div><dt class="text-slate-500 dark:text-slate-400">NPSN</dt><dd>{{ school.npsn ?? '-' }}</dd></div>
                    <div><dt class="text-slate-500 dark:text-slate-400">Jenjang</dt><dd class="uppercase">{{ school.level }}</dd></div>
                    <div v-for="(label, key) in profileLabels" :key="key">
                        <dt class="text-slate-500 dark:text-slate-400">{{ label }}</dt><dd class="break-words">{{ school.profile?.[key] ?? '-' }}</dd>
                    </div>
                </dl>
                <p v-if="school.profile?.review?.note" class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-800">
                    Catatan terakhir: {{ school.profile.review.note }}
                </p>
            </section>

            <section class="rise rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800" style="animation-delay: 0.1s">
                <h3 class="font-bold">Administrator awal</h3>
                <ul class="mt-3 space-y-2 text-sm">
                    <li v-for="(m, i) in members" :key="i" class="break-words">{{ m.name }} ({{ m.email }}, {{ m.username }}) · {{ m.status }}</li>
                </ul>
            </section>

            <section class="rise rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800" style="animation-delay: 0.2s">
                <h3 class="font-bold">Dokumen</h3>
                <ul class="mt-3 space-y-2 text-sm">
                    <li v-for="d in documents" :key="d.index">
                        <a :href="route('admin.schools.document', [school.id, d.index])" class="flex justify-between gap-3 rounded-xl border border-slate-200 px-4 py-3 transition hover:translate-x-1 hover:border-indigo-400 dark:border-slate-700">
                            <span class="break-all font-semibold text-indigo-600 dark:text-indigo-400">{{ d.name }}</span>
                            <span class="shrink-0 text-slate-500">{{ kb(d.size) }}</span>
                        </a>
                    </li>
                    <li v-if="!documents.length" class="text-slate-500">Tidak ada dokumen.</li>
                </ul>
            </section>

            <section v-if="actions.length" class="rise rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800" style="animation-delay: 0.3s">
                <h3 class="font-bold">Tindakan</h3>
                <textarea v-model="form.note" rows="3" placeholder="Catatan (wajib untuk revisi dan penolakan)" aria-label="Catatan"
                    class="mt-3 w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200"></textarea>
                <InputError class="mt-1" :message="form.errors.note" />
                <InputError class="mt-1" :message="form.errors.action" />
                <div class="mt-3 flex flex-wrap justify-end gap-2">
                    <button v-for="a in actions" :key="a" type="button" :disabled="form.processing" @click="run(a)"
                        class="rounded-lg px-4 py-2 text-sm font-semibold text-white transition hover:-translate-y-0.5 active:scale-95 disabled:opacity-50"
                        :class="actionTones[a] ?? 'bg-indigo-600 hover:bg-indigo-700'">
                        {{ actionLabels[a] }}
                    </button>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.rise {
    animation: rise 0.5s ease-out backwards;
}

@keyframes rise {
    from {
        opacity: 0;
        transform: translateY(16px);
    }
}

@media (prefers-reduced-motion: reduce) {
    .rise {
        animation: none;
    }
}
</style>