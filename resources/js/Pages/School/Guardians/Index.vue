<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import Pagination from '@/Components/Pagination.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';

defineProps({ links: Object, students: Array, parents: Array, relations: Array });

const labels = { pending: 'Menunggu verifikasi', verified: 'Terverifikasi', revoked: 'Dicabut' };
const tones = { pending: 'bg-amber-100 text-amber-800', verified: 'bg-emerald-100 text-emerald-800', revoked: 'bg-red-100 text-red-800' };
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

        <div class="mx-auto max-w-5xl space-y-6 px-4 py-8 text-slate-800 dark:text-slate-200">
            <div v-if="usePage().props.flash?.status" role="status" class="rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">{{ usePage().props.flash.status }}</div>

            <Card class="p-5">
                <form @submit.prevent="submit" class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <select v-model="form.student_member_id" aria-label="Pilih murid" class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                            <option value="" disabled>Pilih murid</option>
                            <option v-for="s in students" :key="s.id" :value="s.id">{{ s.name }}</option>
                        </select>
                        <InputError class="mt-1" :message="form.errors.student_member_id" />
                    </div>
                    <div>
                        <select v-model="form.parent_member_id" aria-label="Pilih orang tua/wali" class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                            <option value="" disabled>Pilih orang tua/wali</option>
                            <option v-for="p in parents" :key="p.id" :value="p.id">{{ p.name }}</option>
                        </select>
                        <InputError class="mt-1" :message="form.errors.parent_member_id" />
                    </div>
                    <div>
                        <select v-model="form.relation" aria-label="Hubungan" class="w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                            <option v-for="r in relations" :key="r" :value="r">{{ r }}</option>
                        </select>
                        <InputError class="mt-1" :message="form.errors.relation" />
                    </div>
                    <div class="flex justify-end sm:col-span-3">
                        <button :disabled="form.processing" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-600/30 transition hover:-translate-y-0.5 hover:bg-indigo-700 active:scale-95 disabled:opacity-50">Tautkan</button>
                    </div>
                </form>
            </Card>

            <Card :delay="0.1" class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-indigo-50 text-indigo-900 dark:bg-slate-700 dark:text-indigo-100">
                        <tr><th v-for="h in ['Murid', 'Orang tua/wali', 'Hubungan', 'Status', 'Aksi']" :key="h" class="px-4 py-3">{{ h }}</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="l in links.data" :key="l.id" class="border-t border-slate-100 transition-colors hover:bg-indigo-50/60 dark:border-slate-700 dark:hover:bg-slate-700/60">
                            <td class="px-4 py-3 font-semibold">{{ l.student }}</td>
                            <td class="px-4 py-3 ">{{ l.parent }}</td>
                            <td class="px-4 py-3 capitalize">{{ l.relation }}</td>
                            <td class="px-4 py-3 "><span class="whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold" :class="tones[l.status]">{{ labels[l.status] }}</span></td>
                            <td class="px-4 py-3 ">
                                <div class="flex gap-2">
                                    <button v-if="l.status === 'pending'" type="button" @click="act('school.guardians.verify', l.id)" class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition hover:-translate-y-0.5 border-indigo-200 text-indigo-700 hover:bg-indigo-50 dark:border-indigo-800 dark:text-indigo-300 dark:hover:bg-slate-700">Verifikasi</button>
                                    <button v-if="l.status !== 'revoked'" type="button" @click="act('school.guardians.revoke', l.id)" class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition hover:-translate-y-0.5 border-red-200 text-red-600 hover:bg-red-50 dark:border-red-900 dark:text-red-400 dark:hover:bg-red-950">Cabut</button>
                                </div></td>
                        </tr>
                        <tr v-if="!links.data.length"><td colspan="5" class="px-4 py-10 text-center text-slate-500">Belum ada relasi.</td></tr>
                    </tbody>
                </table>
            </Card>

            <Pagination :page="links" />
        </div>
    </AuthenticatedLayout>
</template>