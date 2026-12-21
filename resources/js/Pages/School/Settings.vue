<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';

const props = defineProps({ school: Object, settings: Object });
const form = useForm({ ...props.settings, logo: null, _method: 'post' });

const submit = () => form.post(route('school.settings.update'), { forceFormData: true, preserveScroll: true });
</script>

<template>
    <Head title="Pengaturan Sekolah" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Pengaturan {{ school.name }}</h2>
        </template>

        <div class="mx-auto max-w-2xl space-y-6 px-4 py-8 text-slate-800 dark:text-slate-200">
            <div v-if="usePage().props.flash?.status" role="status" class="rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">{{ usePage().props.flash.status }}</div>

            <Card class="p-6">
                <form @submit.prevent="submit" class="space-y-5">
                    <div>
                        <label class="text-sm font-semibold">Email kontak
                            <input v-model="form.contact_email" type="email" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200" />
                        </label>
                        <InputError class="mt-1" :message="form.errors.contact_email" />
                    </div>
                    <div>
                        <label class="text-sm font-semibold">Telepon kontak
                            <input v-model="form.contact_phone" type="text" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200" />
                        </label>
                        <InputError class="mt-1" :message="form.errors.contact_phone" />
                    </div>
                    <div>
                        <label class="text-sm font-semibold">Tahun ajaran aktif (contoh 2026/2027)
                            <input v-model="form.academic_year" type="text" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200" />
                        </label>
                        <InputError class="mt-1" :message="form.errors.academic_year" />
                    </div>
                    <div class="rounded-xl border-2 border-dashed border-slate-300 p-4 transition hover:border-indigo-400 dark:border-slate-600">
                        <label class="text-sm font-semibold">Logo (JPG/PNG, maks 1 MB)
                            <img v-if="settings.has_logo" :src="route('school.settings.logo')" alt="Logo sekolah" class="my-2 h-16" />
                            <input type="file" accept=".jpg,.jpeg,.png" @change="form.logo = $event.target.files[0]"
                                class="mt-2 block w-full text-sm font-normal file:me-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:font-semibold file:text-indigo-700" />
                        </label>
                        <InputError class="mt-1" :message="form.errors.logo" />
                    </div>
                    <div class="flex justify-end">
                        <button :disabled="form.processing" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-600/30 transition hover:-translate-y-0.5 hover:bg-indigo-700 active:scale-95 disabled:opacity-50">Simpan</button>
                    </div>
                </form>
            </Card>
        </div>
    </AuthenticatedLayout>
</template>