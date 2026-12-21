<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);
const show = ref(false);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

// Indikator sederhana, bukan pengganti validasi di server
const score = computed(() => {
    const p = form.password;
    return [p.length >= 8, /[a-z]/.test(p) && /[A-Z]/.test(p), /\d/.test(p), /[^A-Za-z0-9]/.test(p)].filter(Boolean).length;
});
const levels = ['Sangat lemah', 'Lemah', 'Cukup', 'Baik', 'Kuat'];
const colors = ['bg-red-500', 'bg-red-500', 'bg-amber-500', 'bg-indigo-500', 'bg-indigo-700'];

const updatePassword = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value.focus();
            }
        },
    });
};
</script>

<template>
    <section>
        <header class="sm:pr-16">
            <h2 class="text-lg font-bold text-gray-900 dark:text-white">Ubah password</h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-slate-300">Gunakan password yang panjang dan sulit ditebak.</p>
        </header>

        <form @submit.prevent="updatePassword" class="mt-6 space-y-5">
            <div>
                <InputLabel for="current_password" value="Password saat ini" />
                <TextInput id="current_password" ref="currentPasswordInput" v-model="form.current_password" :type="show ? 'text' : 'password'" class="mt-1 block w-full" autocomplete="current-password" />
                <InputError :message="form.errors.current_password" class="mt-2" />
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <InputLabel for="password" value="Password baru" />
                    <TextInput id="password" ref="passwordInput" v-model="form.password" :type="show ? 'text' : 'password'" class="mt-1 block w-full" autocomplete="new-password" />
                    <InputError :message="form.errors.password" class="mt-2" />
                </div>
                <div>
                    <InputLabel for="password_confirmation" value="Ulangi password baru" />
                    <TextInput id="password_confirmation" v-model="form.password_confirmation" :type="show ? 'text' : 'password'" class="mt-1 block w-full" autocomplete="new-password" />
                    <InputError :message="form.errors.password_confirmation" class="mt-2" />
                </div>
            </div>

            <div v-if="form.password" aria-live="polite">
                <div class="flex gap-1.5" aria-hidden="true">
                    <span v-for="n in 4" :key="n" class="h-1.5 flex-1 rounded-full transition-colors duration-500" :class="n <= score ? colors[score] : 'bg-slate-200'" />
                </div>
                <p class="mt-1.5 text-xs text-gray-600 dark:text-slate-300">Kekuatan: {{ levels[score] }}</p>
            </div>

            <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-slate-300">
                <input v-model="show" type="checkbox" class="rounded border-gray-300 text-indigo-700 focus:ring-indigo-600" />
                Tampilkan password
            </label>

            <div class="flex items-center justify-end gap-4 border-t border-slate-100 dark:border-slate-700 pt-5">
                <Transition
                    enter-active-class="transition duration-300 ease-out"
                    enter-from-class="translate-x-4 opacity-0"
                    leave-active-class="transition duration-300"
                    leave-to-class="opacity-0"
                >
                    <p v-if="form.recentlySuccessful" role="status" class="text-sm font-semibold text-indigo-700">✓ Tersimpan</p>
                </Transition>
                <PrimaryButton :disabled="form.processing">{{ form.processing ? 'Menyimpan...' : 'Simpan password' }}</PrimaryButton>
            </div>
        </form>
    </section>
</template>