<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';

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
        <div class="mx-auto max-w-xl space-y-4 px-4 py-6 text-gray-800 dark:text-gray-200">
            <Link :href="route('school.accounts.index')" class="text-sm text-indigo-600 dark:text-indigo-400">&larr; Kelola akun</Link>
            <div v-if="usePage().props.flash?.status" class="text-sm text-green-600">{{ usePage().props.flash.status }}</div>
            <form @submit.prevent="submit" class="space-y-4">
                <div v-if="member.role === 'student'">
                    <label class="text-sm">NISN (10 digit)</label>
                    <input v-model="form.nisn" class="mt-1 w-full rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900" />
                    <InputError :message="form.errors.nisn" />
                </div>
                <div v-for="f in fields" :key="f">
                    <label class="text-sm">{{ labels[f] }}</label>
                    <input v-model="form[f]" class="mt-1 w-full rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900" />
                    <InputError :message="form.errors[f]" />
                </div>
                <p v-if="!fields.length && member.role !== 'student'" class="text-sm text-gray-500">Role ini tidak punya profil tambahan.</p>
                <button :disabled="form.processing" class="rounded-md bg-indigo-600 px-4 py-1.5 text-sm text-white hover:bg-indigo-700 disabled:opacity-50">Simpan</button>
            </form>
        </div>
    </AuthenticatedLayout>
</template>