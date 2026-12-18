<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';

const props = defineProps({ school: Object, documents: Array, members: Array, actions: Array });

const actionLabels = {
    review: 'Mulai tinjau', approve: 'Setujui', revise: 'Minta revisi',
    reject: 'Tolak', suspend: 'Tangguhkan', reactivate: 'Aktifkan kembali',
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

        <div class="mx-auto max-w-4xl space-y-6 px-4 py-6 text-gray-800 dark:text-gray-200">
            <Link :href="route('admin.schools.index')" class="text-sm text-indigo-600 dark:text-indigo-400">&larr; Daftar sekolah</Link>

            <div v-if="usePage().props.flash?.status" class="text-sm text-green-600">{{ usePage().props.flash.status }}</div>

            <section class="rounded-lg border border-gray-200 p-4 dark:border-gray-700">
                <h3 class="font-semibold">Data sekolah</h3>
                <dl class="mt-3 grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                    <div><dt class="text-gray-500">Status</dt><dd>{{ school.status }}</dd></div>
                    <div><dt class="text-gray-500">NPSN</dt><dd>{{ school.npsn ?? '-' }}</dd></div>
                    <div><dt class="text-gray-500">Jenjang</dt><dd class="uppercase">{{ school.level }}</dd></div>
                    <div v-for="(label, key) in profileLabels" :key="key">
                        <dt class="text-gray-500">{{ label }}</dt><dd>{{ school.profile?.[key] ?? '-' }}</dd>
                    </div>
                </dl>
                <p v-if="school.profile?.review?.note" class="mt-3 text-sm">
                    <span class="text-gray-500">Catatan terakhir:</span> {{ school.profile.review.note }}
                </p>
            </section>

            <section class="rounded-lg border border-gray-200 p-4 dark:border-gray-700">
                <h3 class="font-semibold">Administrator awal</h3>
                <ul class="mt-2 text-sm">
                    <li v-for="(m, i) in members" :key="i">{{ m.name }} ({{ m.email }}, {{ m.username }}) · {{ m.status }}</li>
                </ul>
            </section>

            <section class="rounded-lg border border-gray-200 p-4 dark:border-gray-700">
                <h3 class="font-semibold">Dokumen</h3>
                <ul class="mt-2 text-sm">
                    <li v-for="d in documents" :key="d.index">
                        <a :href="route('admin.schools.document', [school.id, d.index])" class="text-indigo-600 underline dark:text-indigo-400">{{ d.name }}</a>
                        ({{ kb(d.size) }})
                    </li>
                    <li v-if="!documents.length" class="text-gray-500">Tidak ada dokumen.</li>
                </ul>
            </section>

            <section v-if="actions.length" class="rounded-lg border border-gray-200 p-4 dark:border-gray-700">
                <h3 class="font-semibold">Tindakan</h3>
                <textarea v-model="form.note" rows="3" placeholder="Catatan (wajib untuk revisi dan penolakan)"
                    class="mt-2 w-full rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"></textarea>
                <InputError class="mt-1" :message="form.errors.note" />
                <InputError class="mt-1" :message="form.errors.action" />
                <div class="mt-3 flex flex-wrap gap-2">
                    <button v-for="a in actions" :key="a" type="button" :disabled="form.processing" @click="run(a)"
                        class="rounded-md bg-indigo-600 px-3 py-1.5 text-sm text-white hover:bg-indigo-700 disabled:opacity-50">
                        {{ actionLabels[a] }}
                    </button>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>