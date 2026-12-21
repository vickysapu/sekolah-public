<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import AuthHeading from '@/Components/AuthHeading.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({ password: '' });

const submit = () => form.post(route('password.confirm'), {
    onFinish: () => form.reset(),
});
</script>

<template>
    <GuestLayout>
        <Head title="Konfirmasi Password" />
        <AuthHeading title="Konfirmasi password" text="Area ini dilindungi. Masukkan password untuk melanjutkan." />

        <form @submit.prevent="submit" class="space-y-4">
            <div>
                <InputLabel for="password" value="Password" />
                <TextInput id="password" type="password" class="mt-1 block w-full" v-model="form.password" required autocomplete="current-password" autofocus />
                <InputError class="mt-2" :message="form.errors.password" />
            </div>
            <PrimaryButton class="w-full" :disabled="form.processing">
                {{ form.processing ? 'Memeriksa...' : 'Konfirmasi' }}
            </PrimaryButton>
        </form>
    </GuestLayout>
</template>