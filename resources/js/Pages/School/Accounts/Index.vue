<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';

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

const statusTone = (m) => m.user_status === 'invited' ? 'bg-amber-100 text-amber-800' : m.status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800';
</script>

<template>
    <Head title="Kelola Akun" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Kelola Akun</h2>
        </template>

        <div class="mx-auto max-w-5xl space-y-6 px-4 py-8 text-slate-800 dark:text-slate-200">
            <div v-if="usePage().props.flash?.status" role="status" class="rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">{{ usePage().props.flash.status }}</div>

            <Card class="p-5">
                <form @submit.prevent="submit" class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <input v-model="form.name" type="text" placeholder="Nama lengkap" aria-label="Nama lengkap" class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200" />
                        <InputError class="mt-1" :message="form.errors.name" />
                    </div>
                    <div>
                        <input v-model="form.email" type="email" placeholder="Email" aria-label="Email" class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200" />
                        <InputError class="mt-1" :message="form.errors.email" />
                    </div>
                    <div>
                        <select v-model="form.role" aria-label="Role" class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                            <option value="teacher">Guru</option>
                            <option value="student">Murid</option>
                            <option value="parent">Orang tua</option>
                        </select>
                        <InputError class="mt-1" :message="form.errors.role" />
                    </div>
                    <div v-if="form.role === 'student'">
                        <input v-model="form.nis" type="text" placeholder="NIS" aria-label="NIS" class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200" />
                        <InputError class="mt-1" :message="form.errors.nis" />
                    </div>
                    <div class="flex justify-end sm:col-span-2">
                        <button :disabled="form.processing" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-600/30 transition hover:-translate-y-0.5 hover:bg-indigo-700 active:scale-95 disabled:opacity-50">Buat akun dan kirim undangan</button>
                    </div>
                </form>
            </Card>

            <Card :delay="0.1" class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-indigo-50 text-indigo-900 dark:bg-slate-700 dark:text-indigo-100">
                        <tr><th v-for="h in ['Nama', 'Role', 'Username', 'Status', 'Aksi']" :key="h" class="px-4 py-3">{{ h }}</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="m in members.data" :key="m.id" class="border-t border-slate-100 transition-colors hover:bg-indigo-50/60 dark:border-slate-700 dark:hover:bg-slate-700/60">
                            <td class="px-4 py-3 "><span class="font-semibold">{{ m.name }}</span><span class="block text-xs text-slate-500">{{ m.email }}</span></td>
                            <td class="px-4 py-3 ">{{ roles[m.role] }}<span v-if="m.nis" class="block text-xs text-slate-500">NIS {{ m.nis }}</span></td>
                            <td class="px-4 py-3 ">{{ m.username }}</td>
                            <td class="px-4 py-3 "><span class="whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold" :class="statusTone(m)">{{ m.user_status === 'invited' ? 'Menunggu aktivasi' : m.status }}</span></td>
                            <td class="px-4 py-3 ">
                                <button type="button" @click="toggle(m)" :class="m.status === 'active' ? 'rounded-lg border px-3 py-1.5 text-xs font-semibold transition hover:-translate-y-0.5 border-red-200 text-red-600 hover:bg-red-50 dark:border-red-900 dark:text-red-400 dark:hover:bg-red-950' : 'rounded-lg border px-3 py-1.5 text-xs font-semibold transition hover:-translate-y-0.5 border-indigo-200 text-indigo-700 hover:bg-indigo-50 dark:border-indigo-800 dark:text-indigo-300 dark:hover:bg-slate-700'">
                                    {{ m.status === 'active' ? 'Tangguhkan' : 'Aktifkan' }}
                                </button></td>
                        </tr>
                        <tr v-if="!members.data.length"><td colspan="5" class="px-4 py-10 text-center text-slate-500">Belum ada akun.</td></tr>
                    </tbody>
                </table>
            </Card>
        </div>
    </AuthenticatedLayout>
</template>