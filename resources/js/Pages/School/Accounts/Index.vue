<script setup>
import { computed } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import Pagination from '@/Components/Pagination.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';

const props = defineProps({ members: Object, roles: Array });

const form = useForm({ name: '', email: '', role: props.roles.find((r) => r.key === 'teacher')?.key ?? props.roles[0]?.key, nis: '' });
const isStudent = computed(() => props.roles.find((r) => r.key === form.role)?.base_type === 'student');

const submit = () => form.post(route('school.accounts.store'), { preserveScroll: true, onSuccess: () => form.reset() });
const toggle = (m) => router.patch(route('school.accounts.status', m.id), { status: m.status === 'active' ? 'suspended' : 'active' }, { preserveScroll: true });
const resend = (m) => router.post(route('school.accounts.resend', m.id), {}, { preserveScroll: true });

const field = 'w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200';
</script>

<template>
    <Head title="Kelola Akun" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Kelola Akun</h2>
        </template>

        <div class="mx-auto max-w-5xl space-y-6 px-4 py-8 text-slate-800 dark:text-slate-200">
            <div v-if="usePage().props.flash?.status" role="status" class="rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">{{ usePage().props.flash.status }}</div>
            <InputError :message="usePage().props.errors?.status" />

            <Card class="p-5">
                <form @submit.prevent="submit" class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <input v-model="form.name" placeholder="Nama lengkap" aria-label="Nama lengkap" :class="field" />
                        <InputError class="mt-1" :message="form.errors.name" />
                    </div>
                    <div>
                        <input v-model="form.email" type="email" placeholder="Email" aria-label="Email" :class="field" />
                        <InputError class="mt-1" :message="form.errors.email" />
                    </div>
                    <div>
                        <select v-model="form.role" aria-label="Role" :class="field">
                            <option v-for="r in roles" :key="r.key" :value="r.key">{{ r.name }}</option>
                        </select>
                        <InputError class="mt-1" :message="form.errors.role" />
                    </div>
                    <div v-if="isStudent">
                        <input v-model="form.nis" placeholder="NIS" aria-label="NIS" :class="field" />
                        <InputError class="mt-1" :message="form.errors.nis" />
                    </div>
                    <div class="flex justify-end sm:col-span-2">
                        <button :disabled="form.processing" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50">Buat akun dan kirim undangan</button>
                    </div>
                </form>
            </Card>

            <Card class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-indigo-50 text-indigo-900 dark:bg-slate-700 dark:text-indigo-100">
                        <tr><th v-for="h in ['Nama', 'Role', 'Username', 'Status', 'Aksi']" :key="h" class="px-4 py-3">{{ h }}</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="m in members.data" :key="m.id" class="border-t border-slate-100 dark:border-slate-700">
                            <td class="px-4 py-3"><span class="font-semibold">{{ m.name }}</span><span class="block text-xs text-slate-500">{{ m.email }}</span></td>
                            <td class="px-4 py-3">{{ m.role }}<span v-if="m.nis" class="block text-xs text-slate-500">NIS {{ m.nis }}</span></td>
                            <td class="px-4 py-3">{{ m.username }}</td>
                            <td class="px-4 py-3">{{ m.user_status === 'invited' ? 'Menunggu aktivasi' : m.status === 'active' ? 'Aktif' : 'Ditangguhkan' }}</td>
                            <td class="space-x-3 whitespace-nowrap px-4 py-3 text-xs font-semibold">
                                <button type="button" @click="toggle(m)" :class="m.status === 'active' ? 'text-red-600' : 'text-indigo-600'">{{ m.status === 'active' ? 'Tangguhkan' : 'Aktifkan' }}</button>
                                <button v-if="m.user_status === 'invited'" type="button" @click="resend(m)" class="text-indigo-600">Kirim ulang undangan</button>
                            </td>
                        </tr>
                        <tr v-if="!members.data.length"><td colspan="5" class="px-4 py-10 text-center text-slate-500">Belum ada akun.</td></tr>
                    </tbody>
                </table>
            </Card>
            <Pagination :page="members" />
        </div>
    </AuthenticatedLayout>
</template>
