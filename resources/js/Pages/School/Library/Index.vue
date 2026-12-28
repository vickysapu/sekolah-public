<script setup>
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { ref } from 'vue';

const props = defineProps({
    books: Array,
    canManage: Boolean,
    filters: Object,
    ocrEngineAvailable: Boolean,
});

const q = ref(props.filters?.q || '');
const category = ref(props.filters?.category || '');

const form = useForm({
    title: '',
    author: '',
    category: '',
    tags: '',
    description: '',
    license_type: 'school_internal',
    copyright_holder: '',
    allow_download: false,
    extracted_text: '',
    file: null,
});

const search = () => router.get(route('school.library.index'), { q: q.value, category: category.value }, { preserveState: true });
const upload = () => form.post(route('school.library.store'), { preserveScroll: true, onSuccess: () => form.reset() });

const box = 'rounded-lg border border-gray-200 p-4 dark:border-gray-700';
const field = 'w-full rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900';
const btn = 'rounded-md bg-indigo-600 px-4 py-1.5 text-sm text-white hover:bg-indigo-700 disabled:opacity-50';
</script>

<template>
    <Head title="Perpustakaan Digital" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Perpustakaan Digital</h2>
        </template>

        <div class="mx-auto max-w-5xl space-y-6 px-4 py-6 text-gray-800 dark:text-gray-200">
            <div v-if="usePage().props.flash?.status" class="text-sm text-green-600">{{ usePage().props.flash.status }}</div>

            <section :class="box">
                <form @submit.prevent="search" class="grid gap-3 sm:grid-cols-4">
                    <input v-model="q" placeholder="Cari judul, penulis, tag, atau teks..." :class="field" class="sm:col-span-2" />
                    <input v-model="category" placeholder="Kategori..." :class="field" />
                    <button :class="btn">Cari</button>
                </form>
            </section>

            <section v-if="canManage" :class="box">
                <h3 class="font-semibold">Unggah buku digital (PDF)</h3>
                <p v-if="!ocrEngineAvailable" class="mt-1 text-xs text-amber-600">
                    Catatan: Mesin OCR otomatis &amp; pemindaian kamera belum tersedia di server ini; Anda dapat menempelkan teks manual untuk ditinjau sebelum publikasi.
                </p>
                <form @submit.prevent="upload" class="mt-3 grid gap-3 sm:grid-cols-2">
                    <div><input v-model="form.title" placeholder="Judul buku" :class="field" /><InputError :message="form.errors.title" /></div>
                    <div><input v-model="form.author" placeholder="Penulis" :class="field" /><InputError :message="form.errors.author" /></div>
                    <div><input v-model="form.category" placeholder="Kategori, mis. Matematika" :class="field" /><InputError :message="form.errors.category" /></div>
                    <div><input v-model="form.tags" placeholder="Tag, pisahkan koma" :class="field" /></div>
                    <div><input v-model="form.license_type" placeholder="Lisensi (school_internal / cc_by)" :class="field" /></div>
                    <div><input v-model="form.copyright_holder" placeholder="Pemegang hak cipta" :class="field" /></div>
                    <div class="sm:col-span-2">
                        <input type="file" accept="application/pdf" @change="(e) => (form.file = e.target.files[0])" class="text-sm" />
                        <InputError :message="form.errors.file" />
                    </div>
                    <label class="flex items-center gap-2 text-sm sm:col-span-2">
                        <input type="checkbox" v-model="form.allow_download" /> Izinkan siswa mengunduh PDF
                    </label>
                    <div class="sm:col-span-2"><button :disabled="form.processing" :class="btn">Unggah sebagai draft</button></div>
                </form>
            </section>

            <section :class="box">
                <h3 class="font-semibold">Koleksi buku</h3>
                <div class="mt-3 divide-y divide-gray-200 dark:divide-gray-700">
                    <div v-for="b in books" :key="b.id" class="flex items-center justify-between py-3 text-sm">
                        <div>
                            <Link :href="route('school.library.show', b.id)" class="font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                                {{ b.title }}
                            </Link>
                            <p class="text-xs text-gray-500">{{ b.author }} · {{ b.category }} · Status: {{ b.status }} · Progres: {{ b.progress }}%</p>
                        </div>
                        <Link :href="route('school.library.show', b.id)" class="text-xs underline">Buka Reader</Link>
                    </div>
                    <p v-if="!books.length" class="py-4 text-sm text-gray-500">Belum ada buku yang sesuai.</p>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
