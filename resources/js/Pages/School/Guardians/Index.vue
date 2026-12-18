<script setup>
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';

defineProps({ links: Object, students: Array, parents: Array, relations: Array });

const labels = { pending: 'Menunggu verifikasi', verified: 'Terverifikasi', revoked: 'Dicabut' };
const form = useForm({ student_member_id: '', parent_member_id: '', relation: 'ayah' });

const submit = () => form.post(route('school.guardians.store'), { preserveScroll: true, onSuccess: () => form.reset('student_member_id', 'parent_member_id') });
const act = (name, id) => router.post(route(name, id), {}, { preserveScroll: true });
</script>

<template>
    <Head title="Wali Murid" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Wali Murid</h2>
        </template>

        <div class="mx-auto max-w-5xl space-y-6 px-4 py-6 text-gray-800 dark:text-gray-200">
            <div v-if="usePage().props.flash?.status" class="text-sm text-green-600">{{ usePage().props.flash.status }}</div>

            <form @submit.prevent="submit" class="grid gap-3 rounded-lg border border-gray-200 p-4 sm:grid-cols-3 dark:border-gray-700">
                <div>
                    <select v-model="form.student_member_id" class="w-full rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900">
                        <option value="" disabled>Pilih murid</option>
                        <option v-for="s in students" :key="s.id" :value="s.id">{{ s.name }}</option>
                    </select>
                    <InputError class="mt-1" :message="form.errors.student_member_id" />
                </div>
                <div>
                    <select v-model="form.parent_member_id" class="w-full rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900">
                        <option value="" disabled>Pilih orang tua/wali</option>
                        <option v-for="p in parents" :key="p.id" :value="p.id">{{ p.name }}</option>
                    </select>
                    <InputError class="mt-1" :message="form.errors.parent_member_id" />
                </div>
                <div>
                    <select v-model="form.relation" class="w-full rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900">
                        <option v-for="r in relations" :key="r" :value="r">{{ r }}</option>
                    </select>
                    <InputError class="mt-1" :message="form.errors.relation" />
                </div>
                <div class="sm:col-span-3">
                    <button :disabled="form.processing" class="rounded-md bg-indigo-600 px-4 py-1.5 text-sm text-white hover:bg-indigo-700 disabled:opacity-50">Tautkan</button>
                </div>
            </form>

            <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr><th class="px-4 py-2">Murid</th><th class="px-4 py-2">Orang tua/wali</th><th class="px-4 py-2">Hubungan</th><th class="px-4 py-2">Status</th><th class="px-4 py-2"></th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="l in links.data" :key="l.id" class="border-t border-gray-200 dark:border-gray-700">
                            <td class="px-4 py-2">{{ l.student }}</td>
                            <td class="px-4 py-2">{{ l.parent }}</td>
                            <td class="px-4 py-2">{{ l.relation }}</td>
                            <td class="px-4 py-2">{{ labels[l.status] }}</td>
                            <td class="px-4 py-2">
                                <button v-if="l.status === 'pending'" type="button" @click="act('school.guardians.verify', l.id)" class="text-indigo-600 underline dark:text-indigo-400">Verifikasi</button>
                                <button v-if="l.status !== 'revoked'" type="button" @click="act('school.guardians.revoke', l.id)" class="ms-3 text-red-600 underline">Cabut</button>
                            </td>
                        </tr>
                        <tr v-if="!links.data.length"><td colspan="5" class="px-4 py-6 text-center text-gray-500">Belum ada relasi.</td></tr>
                    </tbody>
                </table>
            </div>

            <div class="flex gap-4 text-sm">
                <Link v-if="links.prev_page_url" :href="links.prev_page_url" class="text-indigo-600 dark:text-indigo-400">&larr; Sebelumnya</Link>
                <Link v-if="links.next_page_url" :href="links.next_page_url" class="text-indigo-600 dark:text-indigo-400">Berikutnya &rarr;</Link>
            </div>
        </div>
    </AuthenticatedLayout>
</template>