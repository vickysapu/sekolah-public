<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const form = useForm({
    name: '', npsn: '', level: '', ownership: '', address: '', city: '', province: '',
    school_phone: '', school_email: '',
    responsible_name: '', responsible_position: '', responsible_phone: '',
    teacher_count: 0, student_count: 0,
    admin_name: '', admin_email: '', admin_username: '', password: '', password_confirmation: '',
    documents: [], terms: false,
});

const sections = [
    { title: 'Identitas sekolah', fields: [
        { key: 'name', label: 'Nama sekolah' },
        { key: 'npsn', label: 'NPSN (jika ada)' },
        { key: 'level', label: 'Jenjang', type: 'select', options: ['paud', 'sd', 'smp', 'sma', 'smk', 'lainnya'] },
        { key: 'ownership', label: 'Status sekolah', type: 'select', options: ['negeri', 'swasta'] },
        { key: 'address', label: 'Alamat lengkap' },
        { key: 'city', label: 'Kota/Kabupaten' },
        { key: 'province', label: 'Provinsi' },
    ]},
    { title: 'Kontak resmi', fields: [
        { key: 'school_phone', label: 'Telepon sekolah', type: 'tel' },
        { key: 'school_email', label: 'Email resmi sekolah', type: 'email' },
    ]},
    { title: 'Penanggung jawab', fields: [
        { key: 'responsible_name', label: 'Nama' },
        { key: 'responsible_position', label: 'Jabatan' },
        { key: 'responsible_phone', label: 'Telepon', type: 'tel' },
    ]},
    { title: 'Jumlah guru dan murid', fields: [
        { key: 'teacher_count', label: 'Jumlah guru', type: 'number' },
        { key: 'student_count', label: 'Jumlah murid', type: 'number' },
    ]},
    { title: 'Akun administrator awal', fields: [
        { key: 'admin_name', label: 'Nama administrator' },
        { key: 'admin_email', label: 'Email administrator', type: 'email' },
        { key: 'admin_username', label: 'Username (huruf kecil, tanpa @)' },
        { key: 'password', label: 'Password', type: 'password' },
        { key: 'password_confirmation', label: 'Ulangi password', type: 'password' },
    ]},
];

const docErrors = computed(() =>
    Object.entries(form.errors).filter(([k]) => k.startsWith('documents')).map(([, v]) => v)
);

const oops = ref(false);

const submit = () =>
    form.post(route('school.register.store'), {
        forceFormData: true,
        onError: () => {
            oops.value = false;
            requestAnimationFrame(() => {
                oops.value = true;
                setTimeout(() => (oops.value = false), 700);
                document.getElementById('form-alert')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            });
        },
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
</script>

<template>
    <Head title="Daftarkan Sekolah" />

    <div class="min-h-screen bg-white px-4 py-8 text-slate-800 dark:bg-slate-900 dark:text-slate-100">
        <div class="mx-auto max-w-3xl">
            <Link :href="route('landing')" class="text-sm text-indigo-600 dark:text-indigo-400">&larr; Kembali</Link>
            <h1 class="mt-2 text-2xl font-bold">Daftarkan Sekolah</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                Pendaftaran akan diperiksa oleh tim SEKOLAH sebelum workspace diaktifkan.
            </p>

            <div v-if="form.hasErrors" id="form-alert" :key="Object.keys(form.errors).join()" role="alert"
                class="alert-pop mt-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-300">
                Oops, pendaftaran belum bisa dikirim. Ada {{ Object.keys(form.errors).length }} isian yang perlu diperbaiki, lihat tanda merah di bawah.
            </div>

            <form @submit.prevent="submit" class="mt-6 space-y-8" :class="{ 'shake-x': oops }">
                <section v-for="s in sections" :key="s.title">
                    <h2 class="mb-3 font-semibold">{{ s.title }}</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div v-for="f in s.fields" :key="f.key">
                            <InputLabel :for="f.key" :value="f.label" />
                            <select v-if="f.type === 'select'" :id="f.key" v-model="form[f.key]"
                                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                                <option value="" disabled>Pilih</option>
                                <option v-for="o in f.options" :key="o" :value="o">{{ o.toUpperCase() }}</option>
                            </select>
                            <TextInput v-else :id="f.key" :type="f.type || 'text'" v-model="form[f.key]"
                                class="mt-1 block w-full" />
                            <InputError class="mt-1" :message="form.errors[f.key]" />
                        </div>
                    </div>
                </section>

                <section>
                    <h2 class="mb-3 font-semibold">Dokumen pendukung</h2>
                    <input type="file" multiple accept=".pdf,.jpg,.jpeg,.png"
                        @change="form.documents = Array.from($event.target.files)" class="block w-full text-sm" />
                    <p class="mt-1 text-xs text-slate-500">PDF/JPG/PNG, maksimal 5 file, masing-masing 2 MB.</p>
                    <InputError v-for="e in docErrors" :key="e" class="mt-1" :message="e" />
                </section>

                <section>
                    <label class="flex items-start gap-2 text-sm">
                        <input type="checkbox" v-model="form.terms" class="mt-1 rounded" />
                        <span>Saya menyetujui kebijakan platform SEKOLAH.</span>
                    </label>
                    <InputError class="mt-1" :message="form.errors.terms" />
                </section>

                <PrimaryButton :disabled="form.processing" :class="{ 'opacity-25': form.processing }">
                    Kirim pendaftaran
                </PrimaryButton>
            </form>
        </div>
    </div>
</template>