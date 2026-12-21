<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import AuthHeading from '@/Components/AuthHeading.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';

defineProps({ status: String });

const form = useForm({ email: '' });

const submit = () => form.post(route('password.email'));
</script>

<template>
    <GuestLayout>
        <Head title="Lupa Password" />
        <AuthHeading title="Lupa password?" text="Masukkan email Anda, kami akan mengirim tautan untuk mengatur ulang password." />

        <div v-if="status" role="status" class="mb-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <div>
                <InputLabel for="email" value="Email" />
                <TextInput id="email" type="email" class="mt-1 block w-full" v-model="form.email" required autocomplete="username" autofocus />
                <InputError class="mt-2" :message="form.errors.email" />
            </div>
            <PrimaryButton class="w-full" :disabled="form.processing">
                {{ form.processing ? 'Mengirim...' : 'Kirim tautan' }}
            </PrimaryButton>
        </form>
    </GuestLayout>
</template>