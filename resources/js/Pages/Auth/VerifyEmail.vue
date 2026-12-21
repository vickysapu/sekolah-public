<script setup>
import { computed } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import AuthHeading from '@/Components/AuthHeading.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({ status: String });

const form = useForm({});

const submit = () => form.post(route('verification.send'));

const verificationLinkSent = computed(() => props.status === 'verification-link-sent');
</script>

<template>
    <GuestLayout>
        <Head title="Verifikasi Email" />
        <AuthHeading title="Cek email Anda" text="Klik tautan yang kami kirim untuk memverifikasi email. Belum menerima? Kirim ulang di bawah." />

        <div v-if="verificationLinkSent" role="status" class="mb-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
            Tautan verifikasi baru sudah dikirim ke email Anda.
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <PrimaryButton class="w-full" :disabled="form.processing">
                {{ form.processing ? 'Mengirim...' : 'Kirim ulang email' }}
            </PrimaryButton>
        </form>
        <div class="mt-4 text-center">
            <Link :href="route('logout')" method="post" as="button" class="rounded-md text-sm font-semibold text-indigo-600 hover:underline dark:text-indigo-400">Keluar</Link>
        </div>
    </GuestLayout>
</template>