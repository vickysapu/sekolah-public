<script setup>
import DangerButton from '@/Components/DangerButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';

const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);

const form = useForm({
    password: '',
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;
    nextTick(() => passwordInput.value.focus());
};

const closeModal = () => {
    confirmingUserDeletion.value = false;
    form.clearErrors();
    form.reset();
};

const deleteUser = () => {
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value.focus(),
        onFinish: () => form.reset(),
    });
};
</script>

<template>
    <section>
        <header class="sm:pr-16">
            <h2 class="text-lg font-bold text-red-700 dark:text-red-400">Hapus akun</h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-slate-300">
                Semua data akun akan dihapus permanen. Unduh dulu data yang masih Anda perlukan.
            </p>
        </header>

        <div class="mt-5 flex justify-end">
            <DangerButton @click="confirmUserDeletion">Hapus akun</DangerButton>
        </div>

        <Modal :show="confirmingUserDeletion" @close="closeModal">
            <div class="p-6">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">Yakin ingin menghapus akun?</h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-slate-300">
                    Tindakan ini tidak bisa dibatalkan. Masukkan password untuk mengonfirmasi.
                </p>

                <div class="mt-6">
                    <InputLabel for="delete_password" value="Password" class="sr-only" />
                    <TextInput id="delete_password" ref="passwordInput" v-model="form.password" type="password" class="block w-full" placeholder="Password" @keyup.enter="deleteUser" />
                    <InputError :message="form.errors.password" class="mt-2" />
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton @click="closeModal">Batal</SecondaryButton>
                    <DangerButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing" @click="deleteUser">
                        Hapus akun
                    </DangerButton>
                </div>
            </div>
        </Modal>
    </section>
</template>