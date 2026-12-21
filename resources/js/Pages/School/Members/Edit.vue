<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';

const props = defineProps({ member: Object, fields: Array });

const labels = {
    nip: 'NIP', phone: 'Telepon', address: 'Alamat', birth_date: 'Tanggal lahir (YYYY-MM-DD)',
    gender: 'Jenis kelamin (L/P)', entry_year: 'Tahun masuk', occupation: 'Pekerjaan',
};

const form = useForm({ nisn: props.member.nisn ?? '', ...Object.fromEntries(props.fields.map((f) => [f, props.member.profile?.[f] ?? ''])) });

const submit = () => form.put(route('school.members.update', props.member.id), { preserveScroll: true });
</script>

<template>
    <Head title="Profil Anggota" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Profil: {{ member.name }}</h2>
        </template>

        <div class="mx-auto max-w-xl space-y-6 px-4 py-8 text-slate-800 dark:text-slate-200">
            <Link :href="route('school.accounts.index')" class="inline-block text-sm font-semibold text-indigo-600 transition hover:-translate-x-1 dark:text-indigo-400">&larr; Kelola akun</Link>
            <div v-if="usePage().props.flash?.status" role="status" class="rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">{{ usePage().props.flash.status }}</div>

            <Card class="p-6">
                <form @submit.prevent="submit" class="space-y-5">
                    <div v-if="member.role === 'student'">
                        <label class="text-sm font-semibold">NISN (10 digit)
                            <input v-model="form.nisn" type="text" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200" />
                        </label>
                        <InputError class="mt-1" :message="form.errors.nisn" />
                    </div>
                    <div v-for="f in fields" :key="f">
                        <label class="text-sm font-semibold">{{ labels[f] }}
                            <input v-model="form[f]" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200" />
                        </label>
                        <InputError class="mt-1" :message="form.errors[f]" />
                    </div>
                    <p v-if="!fields.length && member.role !== 'student'" class="text-sm text-slate-500">Role ini tidak punya profil tambahan.</p>
                    <div class="flex justify-end">
                        <button :disabled="form.processing" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-600/30 transition hover:-translate-y-0.5 hover:bg-indigo-700 active:scale-95 disabled:opacity-50">Simpan</button>
                    </div>
                </form>
            </Card>
        </div>
    </AuthenticatedLayout>
</template>