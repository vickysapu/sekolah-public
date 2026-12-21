<script setup>
    import {
        computed,
        ref
    } from 'vue';
    import {
        Head,
        Link,
        useForm
    } from '@inertiajs/vue3';
    import InputError from '@/Components/InputError.vue';
    import InputLabel from '@/Components/InputLabel.vue';
    import TextInput from '@/Components/TextInput.vue';
    import PrimaryButton from '@/Components/PrimaryButton.vue';
    import ThemeToggle from '@/Components/ThemeToggle.vue';
    import Card from '@/Components/Card.vue';

    const form = useForm({
        name: '',
        npsn: '',
        level: '',
        ownership: '',
        address: '',
        city: '',
        province: '',
        school_phone: '',
        school_email: '',
        responsible_name: '',
        responsible_position: '',
        responsible_phone: '',
        teacher_count: 0,
        student_count: 0,
        admin_name: '',
        admin_email: '',
        admin_username: '',
        password: '',
        password_confirmation: '',
        documents: [],
        terms: false,
    });

    const f = (key, label, type = 'text', options) => ({
        key,
        label,
        type,
        options
    });

    const sections = [{
            title: 'Identitas sekolah',
            fields: [
                f('name', 'Nama sekolah'), f('npsn', 'NPSN (jika ada)'),
                f('level', 'Jenjang', 'select', ['paud', 'sd', 'smp', 'sma', 'smk', 'lainnya']),
                f('ownership', 'Status sekolah', 'select', ['negeri', 'swasta']),
                f('address', 'Alamat lengkap'), f('city', 'Kota/Kabupaten'), f('province', 'Provinsi'),
            ]
        },
        {
            title: 'Kontak resmi',
            fields: [f('school_phone', 'Telepon sekolah', 'tel'), f('school_email', 'Email resmi sekolah', 'email')]
        },
        {
            title: 'Penanggung jawab',
            fields: [f('responsible_name', 'Nama'), f('responsible_position', 'Jabatan'), f('responsible_phone',
                'Telepon', 'tel')]
        },
        {
            title: 'Jumlah guru dan murid',
            fields: [f('teacher_count', 'Jumlah guru', 'number'), f('student_count', 'Jumlah murid', 'number')]
        },
        {
            title: 'Akun administrator awal',
            fields: [
                f('admin_name', 'Nama administrator'), f('admin_email', 'Email administrator', 'email'),
                f('admin_username', 'Username (huruf kecil, tanpa @)'), f('password', 'Password', 'password'),
                f('password_confirmation', 'Ulangi password', 'password'),
            ]
        },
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
                    document.getElementById('form-alert')?.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                });
            },
            onFinish: () => form.reset('password', 'password_confirmation'),
        });
</script>

<template>

    <Head title="Daftarkan Sekolah" />

    <div
        class="min-h-screen px-4 py-8 bg-gradient-to-br from-indigo-100 via-violet-100 to-rose-100 text-slate-800 dark:from-slate-950 dark:via-slate-900 dark:to-slate-950 dark:text-slate-100">
        <div class="mx-auto max-w-3xl">
            <div class="flex items-center justify-between">
                <Link :href="route('landing')"
                    class="text-sm font-semibold text-indigo-600 transition hover:-translate-x-1 dark:text-indigo-400">
                &larr; Kembali</Link>
                <ThemeToggle />
            </div>

            <Card
                class="mt-4 !border-0 !bg-indigo-600 bg-gradient-to-br from-indigo-600 to-blue-500 p-6 text-white sm:p-8">
                <h1 class="text-2xl font-bold">Daftarkan Sekolah</h1>
                <p class="mt-1 text-sm text-indigo-100">Pendaftaran akan diperiksa oleh tim SEKOLAH sebelum workspace
                    diaktifkan.</p>
            </Card>

            <div v-if="form.hasErrors" id="form-alert" :key="Object.keys(form.errors).join()" role="alert"
                class="alert-pop mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-300">
                Oops, pendaftaran belum bisa dikirim. Ada {{ Object . keys(form . errors) . length }} isian yang perlu
                diperbaiki, lihat tanda merah di bawah.
            </div>

            <form @submit.prevent="submit" class="mt-6 space-y-6" :class="{ 'shake-x': oops }">
                <Card v-for="(s, i) in sections" :key="s.title" :delay="0.1 + i * 0.08" class="p-5 sm:p-7">
                    <h2 class="mb-4 flex items-center gap-3 font-bold"><span
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-sm font-bold text-white">{{ i + 1 }}</span>{{ s . title }}
                    </h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div v-for="field in s.fields" :key="field.key"
                            :class="{ 'sm:col-span-2': field.key === 'address' }">
                            <InputLabel :for="field.key" :value="field.label" />
                            <select v-if="field.type === 'select'" :id="field.key" v-model="form[field.key]"
                                class="mt-1 block w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                                <option value="" disabled>Pilih</option>
                                <option v-for="o in field.options" :key="o" :value="o">
                                    {{ o . toUpperCase() }}</option>
                            </select>
                            <TextInput v-else :id="field.key" :type="field.type" v-model="form[field.key]"
                                class="mt-1 block w-full" />
                            <InputError class="mt-1" :message="form.errors[field.key]" />
                        </div>
                    </div>
                </Card>

                <Card :delay="0.5" class="p-5 sm:p-7">
                    <h2 class="mb-4 flex items-center gap-3 font-bold"><span
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-sm font-bold text-white">{{ sections . length + 1 }}</span>Dokumen
                        pendukung</h2>
                    <div
                        class="rounded-xl border-2 border-dashed border-slate-300 p-5 transition hover:border-indigo-400 hover:bg-indigo-50/50 dark:border-slate-600 dark:hover:bg-slate-700/50">
                        <input type="file" multiple accept=".pdf,.jpg,.jpeg,.png" aria-label="Dokumen pendukung"
                            @change="form.documents = Array.from($event.target.files)"
                            class="block w-full text-sm file:me-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-4 file:py-2 file:font-semibold file:text-white" />
                        <p class="mt-2 text-xs text-slate-500">PDF/JPG/PNG, maksimal 5 file, masing-masing 2 MB.</p>
                        <ul v-if="form.documents.length" class="mt-3 space-y-1 text-sm">
                            <li v-for="d in form.documents" :key="d.name" class="break-all">✓
                                {{ d . name }}</li>
                        </ul>
                    </div>
                    <InputError v-for="e in docErrors" :key="e" class="mt-1" :message="e" />

                    <label class="mt-5 flex items-start gap-2 text-sm">
                        <input type="checkbox" v-model="form.terms"
                            class="mt-0.5 rounded text-indigo-600 focus:ring-indigo-500" />
                        <span>Saya menyetujui kebijakan platform SEKOLAH.</span>
                    </label>
                    <InputError class="mt-1" :message="form.errors.terms" />

                    <PrimaryButton class="mt-6 w-full" :disabled="form.processing">
                        {{ form . processing ? 'Mengirim...' : 'Kirim pendaftaran' }}
                    </PrimaryButton>
                </Card>
            </form>
        </div>
    </div>
</template>

<style scoped>
    .alert-pop {
        animation: pop 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    .shake-x {
        animation: shake 0.5s;
    }

    @keyframes pop {
        from {
            opacity: 0;
            transform: scale(0.9);
        }
    }

    @keyframes shake {

        20%,
        60% {
            transform: translateX(-8px);
        }

        40%,
        80% {
            transform: translateX(8px);
        }
    }

    @media (prefers-reduced-motion: reduce) {

        .alert-pop,
        .shake-x {
            animation: none;
        }
    }
</style>
