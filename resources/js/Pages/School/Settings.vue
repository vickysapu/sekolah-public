<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';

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
        <div class="mx-auto max-w-2xl space-y-4 px-4 py-6 text-gray-800 dark:text-gray-200">
            <div v-if="usePage().props.flash?.status" class="text-sm text-green-600">{{ usePage().props.flash.status }}</div>
            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <label class="text-sm">Email kontak</label>
                    <input v-model="form.contact_email" type="email" class="mt-1 w-full rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900" />
                    <InputError :message="form.errors.contact_email" />
                </div>
                <div>
                    <label class="text-sm">Telepon kontak</label>
                    <input v-model="form.contact_phone" class="mt-1 w-full rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900" />
                    <InputError :message="form.errors.contact_phone" />
                </div>
                <div>
                    <label class="text-sm">Tahun ajaran aktif (contoh 2026/2027)</label>
                    <input v-model="form.academic_year" class="mt-1 w-full rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900" />
                    <InputError :message="form.errors.academic_year" />
                </div>
                <div>
                    <label class="text-sm">Logo (JPG/PNG, maks 1 MB)</label>
                    <img v-if="settings.has_logo" :src="route('school.settings.logo')" alt="Logo sekolah" class="my-2 h-16" />
                    <input type="file" accept=".jpg,.jpeg,.png" @change="form.logo = $event.target.files[0]" class="block w-full text-sm" />
                    <InputError :message="form.errors.logo" />
                </div>
                <button :disabled="form.processing" class="rounded-md bg-indigo-600 px-4 py-1.5 text-sm text-white hover:bg-indigo-700 disabled:opacity-50">Simpan</button>
            </form>
        </div>
    </AuthenticatedLayout>
</template>