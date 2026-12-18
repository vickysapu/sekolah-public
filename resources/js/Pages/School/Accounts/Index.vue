<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';

defineProps({ members: Object });

const roles = { admin: 'Administrator', teacher: 'Guru', student: 'Murid', parent: 'Orang tua' };

const form = useForm({ name: '', email: '', role: 'teacher', nis: '' });

const submit = () => form.post(route('school.accounts.store'), {
    preserveScroll: true,
    onSuccess: () => form.reset(),
});

const toggle = (m) => router.patch(route('school.accounts.status', m.id), {
    status: m.status === 'active' ? 'suspended' : 'active',
}, { preserveScroll: true });
</script>

<template>
    <Head title="Kelola Akun" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Kelola Akun</h2>
        </template>

        <div class="mx-auto max-w-5xl space-y-6 px-4 py-6 text-gray-800 dark:text-gray-200">
            <div v-if="usePage().props.flash?.status" class="text-sm text-green-600">{{ usePage().props.flash.status }}</div>

            <form @submit.prevent="submit" class="grid gap-3 rounded-lg border border-gray-200 p-4 sm:grid-cols-2 dark:border-gray-700">
                <div>
                    <input v-model="form.name" placeholder="Nama lengkap" class="w-full rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900" />
                    <InputError class="mt-1" :message="form.errors.name" />
                </div>
                <div>
                    <input v-model="form.email" type="email" placeholder="Email" class="w-full rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900" />
                    <InputError class="mt-1" :message="form.errors.email" />
                </div>
                <div>
                    <select v-model="form.role" class="w-full rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900">
                        <option value="teacher">Guru</option>
                        <option value="student">Murid</option>
                        <option value="parent">Orang tua</option>
                    </select>
                    <InputError class="mt-1" :message="form.errors.role" />
                </div>
                <div v-if="form.role === 'student'">
                    <input v-model="form.nis" placeholder="NIS" class="w-full rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900" />
                    <InputError class="mt-1" :message="form.errors.nis" />
                </div>
                <div class="sm:col-span-2">
                    <button :disabled="form.processing" class="rounded-md bg-indigo-600 px-4 py-1.5 text-sm text-white hover:bg-indigo-700 disabled:opacity-50">
                        Buat akun dan kirim undangan
                    </button>
                </div>
            </form>

            <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr><th class="px-4 py-2">Nama</th><th class="px-4 py-2">Role</th><th class="px-4 py-2">Username</th><th class="px-4 py-2">Status</th><th class="px-4 py-2"></th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="m in members.data" :key="m.id" class="border-t border-gray-200 dark:border-gray-700">
                            <td class="px-4 py-2">{{ m.name }}<span class="block text-xs text-gray-500">{{ m.email }}</span></td>
                            <td class="px-4 py-2">{{ roles[m.role] }}<span v-if="m.nis" class="block text-xs text-gray-500">NIS {{ m.nis }}</span></td>
                            <td class="px-4 py-2">{{ m.username }}</td>
                            <td class="px-4 py-2">{{ m.user_status === 'invited' ? 'Menunggu aktivasi' : m.status }}</td>
                            <td class="px-4 py-2">
                                <button type="button" @click="toggle(m)" class="text-indigo-600 underline dark:text-indigo-400">
                                    {{ m.status === 'active' ? 'Tangguhkan' : 'Aktifkan' }}
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!members.data.length"><td colspan="5" class="px-4 py-6 text-center text-gray-500">Belum ada akun.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>