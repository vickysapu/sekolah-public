<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({ token: String, email: String });

const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' });

const submit = () => form.post(route('activation.store'), {
    onFinish: () => form.reset('password', 'password_confirmation'),
});
</script>

<template>
    <GuestLayout>
        <Head title="Aktivasi Akun" />
        <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">Buat password untuk mengaktifkan akun Anda.</p>

        <form @submit.prevent="submit">
            <div>
                <InputLabel for="email" value="Email" />
                <TextInput id="email" type="email" class="mt-1 block w-full" v-model="form.email" required />
                <InputError class="mt-2" :message="form.errors.email" />
            </div>
            <div class="mt-4">
                <InputLabel for="password" value="Password baru" />
                <TextInput id="password" type="password" class="mt-1 block w-full" v-model="form.password"
                    required autocomplete="new-password" />
                <InputError class="mt-2" :message="form.errors.password" />
            </div>
            <div class="mt-4">
                <InputLabel for="password_confirmation" value="Ulangi password" />
                <TextInput id="password_confirmation" type="password" class="mt-1 block w-full"
                    v-model="form.password_confirmation" required autocomplete="new-password" />
            </div>
            <div class="mt-6 flex justify-end">
                <PrimaryButton :disabled="form.processing">Aktifkan akun</PrimaryButton>
            </div>
        </form>
    </GuestLayout>
</template>