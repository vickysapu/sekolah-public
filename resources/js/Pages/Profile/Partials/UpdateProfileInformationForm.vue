<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: { type: Boolean },
    status: { type: String },
});

const user = usePage().props.auth.user;

const form = useForm({
    name: user.name,
    email: user.email,
});
</script>

<template>
    <section>
        <header class="sm:pr-16">
            <h2 class="text-lg font-bold text-gray-900 dark:text-white">Informasi profil</h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-slate-300">Perbarui nama dan alamat email akun Anda.</p>
        </header>

        <form @submit.prevent="form.patch(route('profile.update'))" class="mt-6 space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <InputLabel for="name" value="Nama" />
                    <TextInput id="name" type="text" class="mt-1 block w-full" v-model="form.name" required autofocus autocomplete="name" />
                    <InputError class="mt-2" :message="form.errors.name" />
                </div>
                <div>
                    <InputLabel for="email" value="Email" />
                    <TextInput id="email" type="email" class="mt-1 block w-full" v-model="form.email" required autocomplete="username" />
                    <InputError class="mt-2" :message="form.errors.email" />
                </div>
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null" class="rounded-xl bg-amber-50 p-4">
                <p class="text-sm text-amber-800">
                    Email Anda belum diverifikasi.
                    <Link :href="route('verification.send')" method="post" as="button" class="font-semibold underline">
                        Kirim ulang email verifikasi
                    </Link>
                </p>
                <p v-show="status === 'verification-link-sent'" class="mt-2 text-sm font-medium text-green-700">
                    Tautan verifikasi baru sudah dikirim ke email Anda.
                </p>
            </div>

            <div class="flex items-center justify-end gap-4 border-t border-slate-100 dark:border-slate-700 pt-5">
                <Transition
                    enter-active-class="transition duration-300 ease-out"
                    enter-from-class="translate-x-4 opacity-0"
                    leave-active-class="transition duration-300"
                    leave-to-class="opacity-0"
                >
                    <p v-if="form.recentlySuccessful" role="status" class="text-sm font-semibold text-indigo-700">✓ Tersimpan</p>
                </Transition>
                <PrimaryButton :disabled="form.processing">{{ form.processing ? 'Menyimpan...' : 'Simpan' }}</PrimaryButton>
            </div>
        </form>
    </section>
</template>