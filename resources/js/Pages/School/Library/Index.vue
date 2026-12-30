
<script setup>
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { computed, onMounted, onUnmounted, ref } from 'vue';

const props = defineProps({
    books: Array,
    canManage: Boolean,
    filters: Object,
    ocrEngineAvailable: Boolean,
});

const page = usePage();

const q = ref(props.filters?.q || '');
const category = ref(props.filters?.category || '');

const modal = ref(null);
const selectedBook = ref(null);
const deleteProcessing = ref(false);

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

const editForm = useForm({
    status: '',
    ocr_status: '',
    extracted_text: '',
    allow_download: false,
});

const books = computed(() => props.books || []);

const search = () => {
    router.get(
        route('school.library.index'),
        { q: q.value, category: category.value },
        { preserveState: true, preserveScroll: true }
    );
};

const resetSearch = () => {
    q.value = '';
    category.value = '';
    search();
};

const openAddModal = () => {
    form.reset();
    form.clearErrors();
    modal.value = 'add';
};

const openEditModal = (book) => {
    selectedBook.value = book;

    editForm.clearErrors();
    editForm.status = book.status || 'draft';
    editForm.ocr_status = book.ocr_status || 'not_available';
    editForm.extracted_text = book.extracted_text || '';
    editForm.allow_download = Boolean(book.allow_download);

    modal.value = 'edit';
};

const openDeleteModal = (book) => {
    selectedBook.value = book;
    modal.value = 'delete';
};

const closeModal = () => {
    if (form.processing || editForm.processing || deleteProcessing.value) return;

    modal.value = null;
    selectedBook.value = null;
};

const handleEscape = (event) => {
    if (event.key === 'Escape') closeModal();
};

onMounted(() => {
    window.addEventListener('keydown', handleEscape);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleEscape);
});

const upload = () => {
    form.post(route('school.library.store'), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            modal.value = null;
            form.reset();
        },
    });
};

const fileChanged = (event) => {
    form.file = event.target.files?.[0] || null;
};

const saveEdit = () => {
    editForm.patch(route('school.library.update', selectedBook.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            modal.value = null;
            selectedBook.value = null;
        },
    });
};

const deleteBook = () => {
    if (!selectedBook.value || deleteProcessing.value) return;

    deleteProcessing.value = true;

    router.delete(
        route('school.library.destroy', selectedBook.value.id),
        {
            preserveScroll: true,
            onFinish: () => {
                deleteProcessing.value = false;
                modal.value = null;
                selectedBook.value = null;
            },
        }
    );
};

const statusLabel = (status) => ({
    draft: 'Draft',
    published: 'Terpublikasi',
    archived: 'Diarsipkan',
}[String(status || '').toLowerCase()] || status || 'Tidak diketahui');

const statusClass = (status) => {
    const value = String(status || '').toLowerCase();

    if (value === 'published') {
        return 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400';
    }

    if (value === 'draft') {
        return 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400';
    }

    return 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300';
};

const field = 'w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:focus:bg-slate-800';

const label = 'mb-2 block text-xs font-bold text-slate-600 dark:text-slate-300';
</script>

<template>
    <Head title="Perpustakaan Digital" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h2 class="text-xl font-bold text-slate-800 dark:text-white">
                    Perpustakaan Digital
                </h2>
                <p class="mt-1 text-xs text-slate-400">
                    Kelola koleksi dan sumber belajar digital sekolah.
                </p>
            </div>
        </template>

        <div class="w-full space-y-6 px-4 py-6 text-slate-800 sm:px-6 lg:px-9 dark:text-slate-100">

            <!-- Flash Message -->
            <div
                v-if="page.props.flash?.status"
                role="status"
                class="rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/30 dark:text-emerald-400"
            >
                ✓ {{ page.props.flash.status }}
            </div>

            <!-- Hero -->
            <section class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-blue-600 to-blue-500 p-6 text-white shadow-sm sm:p-8">
                <div class="relative z-10 max-w-2xl">
                    <span class="rounded-full bg-white/15 px-3 py-1 text-[10px] font-bold uppercase tracking-wider">
                        Education Library
                    </span>

                    <h3 class="mt-4 text-2xl font-bold tracking-tight sm:text-3xl">
                        Jelajahi Dunia Pengetahuan
                    </h3>

                    <p class="mt-2 text-sm leading-relaxed text-blue-100">
                        Temukan berbagai buku digital dan sumber belajar
                        untuk mendukung kegiatan belajar mengajar.
                    </p>

                    <div class="mt-6 inline-flex items-center gap-3 rounded-xl bg-white/15 px-4 py-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-white/15">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v18H6.5A2.5 2.5 0 0 1 4 18.5z M4 5.5v13"/>
                            </svg>
                        </div>
                        <div>
                            <p class="text-xl font-bold">{{ books.length }}</p>
                            <p class="text-[10px] text-blue-100">Koleksi buku</p>
                        </div>
                    </div>
                </div>

                <div class="pointer-events-none absolute -right-12 -top-20 h-64 w-64 rounded-full border-[35px] border-white/10"/>
                <div class="pointer-events-none absolute -bottom-28 right-32 h-64 w-64 rounded-full border-[30px] border-white/10"/>
            </section>

            <!-- Collection Header & Search -->
            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 p-5 sm:p-6 dark:border-slate-800">
                    <div>
                        <h3 class="text-base font-bold text-slate-800 dark:text-white">
                            Koleksi Perpustakaan
                        </h3>
                        <p class="mt-1 text-xs text-slate-400">
                            Temukan dan akses buku digital yang tersedia.
                        </p>
                    </div>

                    <button
                        v-if="canManage"
                        type="button"
                        @click="openAddModal"
                        class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-blue-700 active:scale-[0.98]"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M12 5v14M5 12h14"/>
                        </svg>
                        Tambah Buku
                    </button>
                </div>

                <div class="flex flex-col gap-3 border-b border-slate-100 p-5 sm:p-6 lg:flex-row dark:border-slate-800">
                    <form @submit.prevent="search" class="flex min-w-0 flex-1 flex-col gap-3 sm:flex-row">
                        <div class="relative min-w-0 flex-1">
                            <svg class="absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                <circle cx="11" cy="11" r="7"/>
                                <path stroke-linecap="round" d="m20 20-4-4"/>
                            </svg>

                            <input
                                v-model="q"
                                type="search"
                                placeholder="Cari judul, penulis, tag, atau teks..."
                                :class="field"
                                class="pl-11"
                            />
                        </div>

                        <input
                            v-model="category"
                            type="text"
                            placeholder="Kategori buku"
                            :class="field"
                            class="sm:max-w-48"
                        />

                        <button
                            type="submit"
                            class="rounded-xl bg-blue-600 px-6 py-3 text-xs font-bold text-white transition hover:bg-blue-700"
                        >
                            Cari
                        </button>
                    </form>

                    <button
                        v-if="q || category"
                        type="button"
                        @click="resetSearch"
                        class="rounded-xl border border-slate-200 px-4 py-3 text-xs font-semibold text-slate-500 transition hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"
                    >
                        Reset Filter
                    </button>
                </div>

                <!-- Book Grid -->
                <div v-if="books.length" class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6 xl:grid-cols-3 2xl:grid-cols-4">
                    <article
                        v-for="b in books"
                        :key="b.id"
                        class="group flex min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white transition duration-200 hover:-translate-y-1 hover:border-blue-200 hover:shadow-lg hover:shadow-blue-900/5 dark:border-slate-700 dark:bg-slate-800 dark:hover:border-blue-500/50"
                    >
                        <!-- Cover -->
                        <div class="relative flex h-44 items-center justify-center overflow-hidden bg-gradient-to-br from-blue-50 via-indigo-50 to-slate-100 dark:from-blue-950/40 dark:via-indigo-950/30 dark:to-slate-800">
                            <div class="flex h-20 w-16 items-center justify-center rounded-lg bg-white shadow-lg shadow-blue-900/10 transition duration-300 group-hover:-translate-y-1 group-hover:rotate-[-3deg] dark:bg-slate-700">
                                <svg class="h-10 w-10 text-blue-500" fill="none" stroke="currentColor" stroke-width="1.3" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 3h9l4 4v14H6z M14 3v5h5 M9 13h7 M9 17h7"/>
                                </svg>
                            </div>

                            <span
                                class="absolute right-3 top-3 rounded-lg px-2.5 py-1 text-[10px] font-bold"
                                :class="statusClass(b.status)"
                            >
                                {{ statusLabel(b.status) }}
                            </span>

                            <span class="absolute bottom-3 left-3 rounded-lg bg-white/80 px-2.5 py-1 text-[10px] font-semibold text-slate-600 backdrop-blur dark:bg-slate-900/80 dark:text-slate-300">
                                {{ b.category || 'Umum' }}
                            </span>
                        </div>

                        <!-- Details -->
                        <div class="flex flex-1 flex-col p-4">
                            <h4 class="line-clamp-2 text-sm font-bold leading-relaxed text-slate-800 dark:text-white">
                                {{ b.title }}
                            </h4>

                            <p class="mt-1 truncate text-xs text-slate-400">
                                {{ b.author || 'Penulis tidak dicantumkan' }}
                            </p>

                            <div class="mt-5">
                                <div class="mb-2 flex items-center justify-between text-[10px]">
                                    <span class="text-slate-400">Progres membaca</span>
                                    <span class="font-bold text-blue-600 dark:text-blue-400">
                                        {{ b.progress || 0 }}%
                                    </span>
                                </div>

                                <div class="h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-700">
                                    <div
                                        class="h-full rounded-full bg-blue-500 transition-all"
                                        :style="{ width: `${Math.min(100, Math.max(0, Number(b.progress) || 0))}%` }"
                                    />
                                </div>
                            </div>

                            <div class="mt-5 flex items-center gap-2 border-t border-slate-100 pt-3 dark:border-slate-700">
                                <Link
                                    :href="route('school.library.show', b.id)"
                                    class="flex flex-1 items-center justify-center gap-2 rounded-xl bg-blue-50 px-3 py-2.5 text-xs font-bold text-blue-700 transition hover:bg-blue-600 hover:text-white dark:bg-blue-500/10 dark:text-blue-400 dark:hover:bg-blue-600 dark:hover:text-white"
                                >
                                    Buka Buku
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/>
                                    </svg>
                                </Link>

                                <template v-if="canManage">
                                    <button
                                        type="button"
                                        @click="openEditModal(b)"
                                        aria-label="Edit buku"
                                        title="Edit buku"
                                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-600 dark:border-slate-700 dark:hover:bg-blue-500/10"
                                    >
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m15 5 4 4M4 20l4-.8L19 8a2.8 2.8 0 0 0-4-4L4 15z"/>
                                        </svg>
                                    </button>

                                    <button
                                        type="button"
                                        @click="openDeleteModal(b)"
                                        aria-label="Hapus buku"
                                        title="Hapus buku"
                                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-400 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600 dark:border-slate-700 dark:hover:bg-rose-500/10"
                                    >
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M5 7l1 14h12l1-14M9 7V4h6v3"/>
                                        </svg>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </article>
                </div>

                <!-- Empty State -->
                <div v-else class="flex flex-col items-center justify-center px-6 py-16 text-center">
                    <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                        <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 3h9l4 4v14H6z M14 3v5h5"/>
                        </svg>
                    </div>

                    <h4 class="mt-4 text-sm font-bold text-slate-700 dark:text-white">
                        Belum ada buku ditemukan
                    </h4>

                    <p class="mt-1 max-w-sm text-xs leading-relaxed text-slate-400">
                        Koleksi belum tersedia atau tidak ada buku yang sesuai dengan pencarian.
                    </p>

                    <button
                        v-if="q || category"
                        type="button"
                        @click="resetSearch"
                        class="mt-5 rounded-xl bg-blue-600 px-5 py-2.5 text-xs font-bold text-white hover:bg-blue-700"
                    >
                        Hapus Filter
                    </button>

                    <button
                        v-else-if="canManage"
                        type="button"
                        @click="openAddModal"
                        class="mt-5 rounded-xl bg-blue-600 px-5 py-2.5 text-xs font-bold text-white hover:bg-blue-700"
                    >
                        Tambahkan Buku Pertama
                    </button>
                </div>
            </section>
        </div>

        <!-- Modal Overlay -->
        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition duration-150 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="modal"
                    class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4 backdrop-blur-sm"
                    @click.self="closeModal"
                >
                    <Transition
                        appear
                        enter-active-class="transition duration-200 ease-out"
                        enter-from-class="translate-y-3 scale-95 opacity-0"
                        enter-to-class="translate-y-0 scale-100 opacity-100"
                    >
                        <!-- ADD MODAL -->
                        <section
                            v-if="modal === 'add'"
                            class="my-auto w-full max-w-2xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900"
                        >
                            <div class="flex items-center justify-between border-b border-slate-100 p-5 sm:p-6 dark:border-slate-800">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m-5 5 5-5 5 5M4 16v4h16v-4"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="text-base font-bold text-slate-800 dark:text-white">
                                            Tambah Buku
                                        </h3>
                                        <p class="mt-1 text-xs text-slate-400">
                                            Lengkapi informasi buku digital.
                                        </p>
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    @click="closeModal"
                                    class="rounded-xl p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800"
                                    aria-label="Tutup modal"
                                >
                                    ✕
                                </button>
                            </div>

                            <form @submit.prevent="upload" class="max-h-[75vh] space-y-5 overflow-y-auto p-5 sm:p-6">
                                <div
                                    v-if="!ocrEngineAvailable"
                                    class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs leading-relaxed text-amber-800 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-300"
                                >
                                    Mesin OCR otomatis belum tersedia. Teks dapat ditinjau secara manual setelah buku diunggah.
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="sm:col-span-2">
                                        <label :class="label">Judul Buku *</label>
                                        <input v-model="form.title" placeholder="Masukkan judul buku" :class="field"/>
                                        <InputError :message="form.errors.title" class="mt-1"/>
                                    </div>

                                    <div>
                                        <label :class="label">Penulis</label>
                                        <input v-model="form.author" placeholder="Nama penulis" :class="field"/>
                                        <InputError :message="form.errors.author" class="mt-1"/>
                                    </div>

                                    <div>
                                        <label :class="label">Kategori</label>
                                        <input v-model="form.category" placeholder="Contoh: Matematika" :class="field"/>
                                        <InputError :message="form.errors.category" class="mt-1"/>
                                    </div>

                                    <div>
                                        <label :class="label">Tag</label>
                                        <input v-model="form.tags" placeholder="Pisahkan dengan koma" :class="field"/>
                                    </div>

                                    <div>
                                        <label :class="label">Jenis Lisensi</label>
                                        <input v-model="form.license_type" :class="field"/>
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label :class="label">Pemegang Hak Cipta</label>
                                        <input v-model="form.copyright_holder" placeholder="Nama pemegang hak cipta" :class="field"/>
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label :class="label">Deskripsi</label>
                                        <textarea v-model="form.description" rows="3" placeholder="Deskripsi singkat buku..." :class="field"/>
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label :class="label">File PDF *</label>
                                        <label class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-200 bg-slate-50 px-4 py-7 text-center transition hover:border-blue-400 hover:bg-blue-50/50 dark:border-slate-700 dark:bg-slate-800/50">
                                            <svg class="mb-2 h-8 w-8 text-blue-500" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m-5 5 5-5 5 5M4 16v4h16v-4"/>
                                            </svg>
                                            <span class="text-xs font-bold text-slate-700 dark:text-slate-200">
                                                {{ form.file?.name || 'Pilih dokumen PDF' }}
                                            </span>
                                            <span class="mt-1 text-[10px] text-slate-400">
                                                Klik untuk memilih file
                                            </span>
                                            <input
                                                type="file"
                                                accept="application/pdf"
                                                class="sr-only"
                                                @change="fileChanged"
                                            />
                                        </label>
                                        <InputError :message="form.errors.file" class="mt-1"/>
                                    </div>
                                </div>

                                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/50">
                                    <input v-model="form.allow_download" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"/>
                                    <span>
                                        <span class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                                            Izinkan siswa mengunduh PDF
                                        </span>
                                        <span class="mt-1 block text-[10px] text-slate-400">
                                            Siswa dapat menyimpan salinan buku.
                                        </span>
                                    </span>
                                </label>

                                <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5 dark:border-slate-800">
                                    <button
                                        type="button"
                                        @click="closeModal"
                                        class="rounded-xl border border-slate-200 px-5 py-2.5 text-xs font-bold text-slate-500 hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"
                                    >
                                        Batal
                                    </button>

                                    <button
                                        type="submit"
                                        :disabled="form.processing"
                                        class="rounded-xl bg-blue-600 px-6 py-2.5 text-xs font-bold text-white hover:bg-blue-700 disabled:opacity-50"
                                    >
                                        {{ form.processing ? 'Mengunggah...' : 'Unggah sebagai Draft' }}
                                    </button>
                                </div>
                            </form>
                        </section>

                        <!-- EDIT MODAL -->
                        <section
                            v-else-if="modal === 'edit'"
                            class="my-auto w-full max-w-xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900"
                        >
                            <div class="flex items-center justify-between border-b border-slate-100 p-5 sm:p-6 dark:border-slate-800">
                                <div>
                                    <h3 class="text-base font-bold text-slate-800 dark:text-white">
                                        Edit Pengelolaan Buku
                                    </h3>
                                    <p class="mt-1 text-xs text-slate-400">
                                        {{ selectedBook?.title }}
                                    </p>
                                </div>

                                <button type="button" @click="closeModal" class="rounded-xl p-2 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">
                                    ✕
                                </button>
                            </div>

                            <form @submit.prevent="saveEdit" class="max-h-[75vh] space-y-5 overflow-y-auto p-5 sm:p-6">
                                <div>
                                    <label :class="label">Status Publikasi</label>
                                    <select v-model="editForm.status" :class="field">
                                        <option value="draft">Draft</option>
                                        <option value="published">Published</option>
                                        <option value="archived">Archived</option>
                                    </select>
                                    <InputError :message="editForm.errors.status" class="mt-1"/>
                                </div>

                                <div>
                                    <label :class="label">Status OCR</label>
                                    <select v-model="editForm.ocr_status" :class="field">
                                        <option value="not_available">Belum tersedia</option>
                                        <option value="pending_review">Menunggu peninjauan</option>
                                        <option value="verified">Terverifikasi</option>
                                    </select>
                                    <InputError :message="editForm.errors.ocr_status" class="mt-1"/>
                                </div>

                                <div>
                                    <label :class="label">Teks Hasil OCR / Ringkasan</label>
                                    <textarea
                                        v-model="editForm.extracted_text"
                                        rows="5"
                                        placeholder="Masukkan teks hasil OCR..."
                                        :class="field"
                                    />
                                    <InputError :message="editForm.errors.extracted_text" class="mt-1"/>
                                </div>

                                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/50">
                                    <input v-model="editForm.allow_download" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"/>
                                    <span class="text-xs font-bold text-slate-700 dark:text-slate-200">
                                        Izinkan unduh PDF
                                    </span>
                                </label>

                                <div class="flex justify-end gap-3 border-t border-slate-100 pt-5 dark:border-slate-800">
                                    <button type="button" @click="closeModal" class="rounded-xl border border-slate-200 px-5 py-2.5 text-xs font-bold text-slate-500 dark:border-slate-700">
                                        Batal
                                    </button>

                                    <button
                                        type="submit"
                                        :disabled="editForm.processing"
                                        class="rounded-xl bg-blue-600 px-6 py-2.5 text-xs font-bold text-white hover:bg-blue-700 disabled:opacity-50"
                                    >
                                        {{ editForm.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                                    </button>
                                </div>
                            </form>
                        </section>

                        <!-- DELETE CONFIRMATION MODAL -->
                        <section
                            v-else-if="modal === 'delete'"
                            class="my-auto w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900"
                        >
                            <div class="p-6 text-center">
                                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400">
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M5 7l1 14h12l1-14M9 7V4h6v3"/>
                                    </svg>
                                </div>

                                <h3 class="mt-4 text-lg font-bold text-slate-800 dark:text-white">
                                    Hapus Buku?
                                </h3>

                                <p class="mt-2 text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                                    Apakah kamu yakin ingin menghapus buku
                                    <span class="font-bold text-slate-700 dark:text-slate-200">
                                        "{{ selectedBook?.title }}"
                                    </span>?
                                </p>

                                <p class="mt-2 text-xs text-rose-500">
                                    Tindakan ini tidak dapat dibatalkan.
                                </p>

                                <div class="mt-6 flex gap-3">
                                    <button
                                        type="button"
                                        @click="closeModal"
                                        :disabled="deleteProcessing"
                                        class="flex-1 rounded-xl border border-slate-200 px-4 py-3 text-xs font-bold text-slate-600 transition hover:bg-slate-50 disabled:opacity-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                                    >
                                        Batal
                                    </button>

                                    <button
                                        type="button"
                                        @click="deleteBook"
                                        :disabled="deleteProcessing"
                                        class="flex-1 rounded-xl bg-rose-600 px-4 py-3 text-xs font-bold text-white transition hover:bg-rose-700 disabled:opacity-50"
                                    >
                                        {{ deleteProcessing ? 'Menghapus...' : 'Ya, Hapus Buku' }}
                                    </button>
                                </div>
                            </div>
                        </section>
                    </Transition>
                </div>
            </Transition>
        </Teleport>
    </AuthenticatedLayout>
</template>
