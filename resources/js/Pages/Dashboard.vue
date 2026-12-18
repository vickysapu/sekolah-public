<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({ isSchoolAdmin: Boolean });
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Dashboard</h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="space-y-3 overflow-hidden bg-white p-6 text-gray-900 shadow-sm sm:rounded-lg dark:bg-gray-800 dark:text-gray-100">
                    <p>Anda berhasil masuk.</p>
                    <Link v-if="isSchoolAdmin" :href="route('school.accounts.index')"
                        class="inline-block text-indigo-600 underline dark:text-indigo-400">
                        Kelola akun
                    </Link>
                    <Link v-if="isSchoolAdmin" :href="route('school.guardians.index')" class="inline-block text-indigo-600 underline dark:text-indigo-400">Wali murid</Link>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>