<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, router } from '@inertiajs/vue3';

defineProps({ schools: Array });

const roles = { admin: 'Administrator', teacher: 'Guru', student: 'Murid', parent: 'Orang tua' };
const pick = (id) => router.post(route('school.select.store'), { school_id: id });
</script>

<template>
    <GuestLayout>
        <Head title="Pilih Sekolah" />
        <h1 class="mb-4 text-lg font-semibold text-gray-800 dark:text-gray-200">Pilih sekolah</h1>
        <ul class="space-y-2">
            <li v-for="s in schools" :key="s.id">
                <button type="button" @click="pick(s.id)"
                    class="w-full rounded-lg border border-gray-300 px-4 py-3 text-left hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
                    <span class="block font-medium">{{ s.name }}</span>
                    <span class="text-sm text-gray-500">{{ roles[s.role] }}</span>
                </button>
            </li>
        </ul>
    </GuestLayout>
</template>