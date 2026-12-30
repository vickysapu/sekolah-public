
<script setup>
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { computed } from 'vue';

const props = defineProps({
    book: Object,
    progress: Object,
    bookmarks: Array,
    canManage: Boolean,
    ocrEngineAvailable: Boolean,
});

const page = usePage();

const editForm = useForm({
    status: props.book.status,
    ocr_status: props.book.ocr_status,
    extracted_text: props.book.extracted_text || '',
    allow_download: props.book.allow_download,
});

const progressForm = useForm({
    current_page: props.progress.current_page,
    total_pages: props.progress.total_pages,
});

const bookmarkForm = useForm({
    page_number: props.progress.current_page || 1,
    note: '',
});

const progressPercent = computed(() =>
    Math.min(100, Math.max(0, Number(props.progress.percent) || 0))
);

const saveMeta = () => {
    editForm.patch(route('school.library.update', props.book.id), {
        preserveScroll: true,
    });
};

const saveProgress = () => {
    progressForm.post(route('school.library.progress', props.book.id), {
        preserveScroll: true,
    });
};

const addBookmark = () => {
    bookmarkForm.post(route('school.library.bookmark.store', props.book.id), {
        preserveScroll: true,
        onSuccess: () => bookmarkForm.reset('note'),
    });
};

const removeBookmark = (id) => {
    router.delete(route('school.library.bookmark.destroy', id), {
        preserveScroll: true,
    });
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

const ocrLabel = (status) => ({
    not_available: 'Belum tersedia',
    pending_review: 'Menunggu peninjauan',
    verified: 'Terverifikasi',
}[String(status || '').toLowerCase()] || status || 'Tidak diketahui');

const field = 'w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:focus:bg-slate-800';

const label = 'mb-2 block text-xs font-bold text-slate-600 dark:text-slate-300';
</script>

<template>
    <Head :title="book.title" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2 text-xs text-slate-400">
                        <Link
                            :href="route('school.library.index')"
                            class="transition hover:text-blue-600"
                        >
                            Perpustakaan
                        </Link>
                        <span>/</span>
                        <span class="text-slate-600 dark:text-slate-300">Detail Buku</span>
                    </div>

                    <h2 class="mt-1 text-xl font-bold text-slate-800 dark:text-white">
                        Detail Buku
                    </h2>
                </div>

                <Link
                    :href="route('school.library.index')"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-600 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6M9 12h12"/>
                    </svg>
                    Kembali ke koleksi
                </Link>
            </div>
        </template>

        <div class="w-full space-y-6 px-4 py-6 text-slate-800 sm:px-6 lg:px-9 dark:text-slate-100">

            <!-- Flash -->
            <div
                v-if="page.props.flash?.status"
                role="status"
                class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/30 dark:text-emerald-400"
            >
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-emerald-100 dark:bg-emerald-900/50">
                    ✓
                </span>
                {{ page.props.flash.status }}
            </div>

            <!-- Book Information -->
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="grid lg:grid-cols-[230px_1fr]">

                    <!-- Book Cover Placeholder -->
                    <div class="flex min-h-[220px] items-center justify-center bg-gradient-to-br from-blue-50 via-indigo-50 to-slate-100 p-8 dark:from-blue-950/40 dark:via-indigo-950/30 dark:to-slate-800">
                        <div class="relative flex h-44 w-32 items-center justify-center rounded-r-xl rounded-l-md border-l-4 border-blue-700 bg-gradient-to-br from-blue-500 to-indigo-700 shadow-xl shadow-blue-900/20">
                            <div class="absolute inset-y-0 left-1 w-px bg-white/20" />
                            <div class="px-3 text-center text-white">
                                <svg class="mx-auto mb-3 h-9 w-9 opacity-80" fill="none" stroke="currentColor" stroke-width="1.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v18H6.5A2.5 2.5 0 0 1 4 18.5z M4 5.5v13 M8 7h8 M8 11h8"/>
                                </svg>
                                <p class="line-clamp-3 text-xs font-bold leading-relaxed">
                                    {{ book.title }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Book Details -->
                    <div class="flex flex-col justify-center p-6 sm:p-8">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-blue-50 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-blue-600 dark:bg-blue-500/10 dark:text-blue-400">
                                {{ book.category || 'Umum' }}
                            </span>

                            <span class="rounded-full px-3 py-1 text-[10px] font-bold" :class="statusClass(book.status)">
                                {{ statusLabel(book.status) }}
                            </span>
                        </div>

                        <h1 class="mt-4 max-w-3xl text-2xl font-bold leading-tight tracking-tight text-slate-800 sm:text-3xl dark:text-white">
                            {{ book.title }}
                        </h1>

                        <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">
                            Ditulis oleh
                            <span class="font-semibold text-slate-700 dark:text-slate-200">
                                {{ book.author || 'Penulis tidak dicantumkan' }}
                            </span>
                        </p>

                        <div class="mt-6 flex flex-wrap gap-3">
                            <a
                                :href="book.file_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-xs font-bold text-white shadow-sm transition hover:bg-blue-700"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 5a2 2 0 0 1 2-2h9l5 5v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2z M14 3v6h6 M8 13h8 M8 17h8"/>
                                </svg>
                                Buka PDF
                            </a>

                            <a
                                v-if="book.download_url"
                                :href="book.download_url"
                                class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-5 py-3 text-xs font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m-5-5 5 5 5-5M4 17v3h16v-3"/>
                                </svg>
                                Unduh PDF
                            </a>
                        </div>

                        <p v-if="!book.download_url" class="mt-3 text-xs text-slate-400">
                            <svg class="mr-1 inline h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                <rect x="5" y="10" width="14" height="11" rx="2"/>
                                <path stroke-linecap="round" d="M8 10V7a4 4 0 0 1 8 0v3"/>
                            </svg>
                            Unduhan dibatasi oleh pemilik hak cipta.
                        </p>
                    </div>
                </div>

                <div class="grid gap-4 border-t border-slate-100 bg-slate-50/70 p-5 sm:grid-cols-2 lg:grid-cols-3 dark:border-slate-800 dark:bg-slate-800/30">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Penulis</p>
                        <p class="mt-1 text-sm font-semibold">{{ book.author || '-' }}</p>
                    </div>

                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Lisensi</p>
                        <p class="mt-1 break-words text-sm font-semibold">{{ book.license_type || '-' }}</p>
                    </div>

                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Pemegang Hak Cipta</p>
                        <p class="mt-1 text-sm font-semibold">{{ book.copyright_holder || '-' }}</p>
                    </div>
                </div>
            </section>

            <!-- Reading Progress and Bookmark -->
            <div class="grid gap-6 xl:grid-cols-[1fr_1fr]">

                <!-- Progress -->
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 19V5 M4 19h16 M8 15l4-4 3 3 5-7"/>
                                </svg>
                            </div>

                            <div>
                                <h3 class="text-sm font-bold text-slate-800 dark:text-white">
                                    Progres Membaca
                                </h3>
                                <p class="mt-1 text-[11px] text-slate-400">
                                    Pantau perkembangan bacaanmu.
                                </p>
                            </div>
                        </div>

                        <span class="text-2xl font-extrabold text-blue-600 dark:text-blue-400">
                            {{ progressPercent }}%
                        </span>
                    </div>

                    <div class="mt-6">
                        <div class="mb-2 flex items-center justify-between text-xs">
                            <span class="text-slate-400">Kemajuan membaca</span>
                            <span class="font-bold text-slate-600 dark:text-slate-300">
                                Halaman {{ progress.current_page || 0 }} / {{ progress.total_pages || 0 }}
                            </span>
                        </div>

                        <div class="h-2.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-700">
                            <div
                                class="h-full rounded-full bg-gradient-to-r from-blue-500 to-indigo-500 transition-all duration-500"
                                :style="{ width: `${progressPercent}%` }"
                            />
                        </div>
                    </div>

                    <form @submit.prevent="saveProgress" class="mt-6 space-y-4">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label :class="label">Halaman saat ini</label>
                                <input
                                    v-model.number="progressForm.current_page"
                                    type="number"
                                    min="1"
                                    :class="field"
                                />
                            </div>

                            <div>
                                <label :class="label">Total halaman</label>
                                <input
                                    v-model.number="progressForm.total_pages"
                                    type="number"
                                    min="1"
                                    :class="field"
                                />
                            </div>
                        </div>

                        <InputError :message="progressForm.errors.current_page" />
                        <InputError :message="progressForm.errors.total_pages" />

                        <button
                            type="submit"
                            :disabled="progressForm.processing"
                            class="w-full rounded-xl bg-blue-600 px-5 py-3 text-xs font-bold text-white transition hover:bg-blue-700 disabled:opacity-50"
                        >
                            {{ progressForm.processing ? 'Menyimpan...' : 'Simpan Progres' }}
                        </button>
                    </form>
                </section>

                <!-- Bookmark -->
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18l-6-4-6 4z"/>
                            </svg>
                        </div>

                        <div>
                            <h3 class="text-sm font-bold text-slate-800 dark:text-white">
                                Bookmark & Catatan
                            </h3>
                            <p class="mt-1 text-[11px] text-slate-400">
                                Simpan halaman penting untuk dibaca kembali.
                            </p>
                        </div>
                    </div>

                    <form @submit.prevent="addBookmark" class="mt-6 space-y-3">
                        <div class="grid grid-cols-[100px_1fr] gap-3">
                            <div>
                                <label :class="label">Halaman</label>
                                <input
                                    v-model.number="bookmarkForm.page_number"
                                    type="number"
                                    min="1"
                                    :class="field"
                                />
                            </div>

                            <div>
                                <label :class="label">Catatan</label>
                                <input
                                    v-model="bookmarkForm.note"
                                    type="text"
                                    placeholder="Tulis catatan..."
                                    :class="field"
                                />
                            </div>
                        </div>

                        <InputError :message="bookmarkForm.errors.page_number" />
                        <InputError :message="bookmarkForm.errors.note" />

                        <button
                            type="submit"
                            :disabled="bookmarkForm.processing"
                            class="w-full rounded-xl border border-blue-200 bg-blue-50 px-5 py-3 text-xs font-bold text-blue-700 transition hover:bg-blue-100 disabled:opacity-50 dark:border-blue-900 dark:bg-blue-500/10 dark:text-blue-400"
                        >
                            {{ bookmarkForm.processing ? 'Menyimpan...' : '+ Tambahkan Bookmark' }}
                        </button>
                    </form>

                    <div class="mt-5 border-t border-slate-100 pt-4 dark:border-slate-800">
                        <div class="mb-3 flex items-center justify-between">
                            <p class="text-xs font-bold text-slate-700 dark:text-slate-200">
                                Bookmark tersimpan
                            </p>
                            <span class="text-[10px] text-slate-400">
                                {{ bookmarks.length }} catatan
                            </span>
                        </div>

                        <div v-if="bookmarks.length" class="max-h-52 space-y-2 overflow-y-auto">
                            <div
                                v-for="bm in bookmarks"
                                :key="bm.id"
                                class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-800/60"
                            >
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white text-xs font-bold text-blue-600 shadow-sm dark:bg-slate-700 dark:text-blue-400">
                                        {{ bm.page_number }}
                                    </span>

                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-slate-700 dark:text-slate-200">
                                            Halaman {{ bm.page_number }}
                                        </p>
                                        <p class="mt-0.5 truncate text-[11px] text-slate-400">
                                            {{ bm.note || 'Tidak ada catatan' }}
                                        </p>
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    @click="removeBookmark(bm.id)"
                                    class="shrink-0 rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10"
                                    aria-label="Hapus bookmark"
                                >
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16 M10 11v6 M14 11v6 M5 7l1 14h12l1-14 M9 7V4h6v3"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div v-else class="rounded-xl bg-slate-50 px-4 py-7 text-center dark:bg-slate-800/50">
                            <p class="text-xs text-slate-400">
                                Belum ada bookmark tersimpan.
                            </p>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Management -->
            <section
                v-if="canManage"
                class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="flex items-center gap-3 border-b border-slate-100 p-5 sm:p-6 dark:border-slate-800">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-400">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-1.7 2.9-.2-.1a1.7 1.7 0 0 0-1.8.1l-.2.1h-3.4l-.1-.2a1.7 1.7 0 0 0-1.6-1l-.3.1-3-1.7.1-.2a1.7 1.7 0 0 0-.1-1.8l-.1-.2v-3.4l.2-.1a1.7 1.7 0 0 0 1-1.6l-.1-.3 1.7-3 .2.1a1.7 1.7 0 0 0 1.8-.1l.2-.1h3.4l.1.2a1.7 1.7 0 0 0 1.6 1l.3-.1 3 1.7-.1.2a1.7 1.7 0 0 0 .1 1.8l.1.2v3.4z"/>
                        </svg>
                    </div>

                    <div>
                        <h3 class="text-sm font-bold text-slate-800 dark:text-white">
                            Pengelolaan & Kurasi Buku
                        </h3>
                        <p class="mt-1 text-[11px] text-slate-400">
                            Pengaturan publikasi, validasi OCR, dan hak unduh.
                        </p>
                    </div>
                </div>

                <form @submit.prevent="saveMeta" class="space-y-5 p-5 sm:p-6">
                    <div
                        v-if="!ocrEngineAvailable"
                        class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs leading-relaxed text-amber-800 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-300"
                    >
                        OCR otomatis belum tersedia. Koreksi teks hasil OCR dapat dilakukan secara manual.
                    </div>

                    <div class="grid gap-5 md:grid-cols-2">
                        <div>
                            <label :class="label">Status Publikasi</label>
                            <select v-model="editForm.status" :class="field">
                                <option value="draft">Draft</option>
                                <option value="published">Published</option>
                                <option value="archived">Archived</option>
                            </select>
                            <InputError :message="editForm.errors.status" class="mt-1" />
                        </div>

                        <div>
                            <label :class="label">Status OCR</label>
                            <select v-model="editForm.ocr_status" :class="field">
                                <option value="not_available">Belum tersedia</option>
                                <option value="pending_review">Menunggu peninjauan</option>
                                <option value="verified">Terverifikasi</option>
                            </select>
                            <InputError :message="editForm.errors.ocr_status" class="mt-1" />
                        </div>
                    </div>

                    <div>
                        <label :class="label">Teks Hasil OCR / Ringkasan</label>
                        <textarea
                            v-model="editForm.extracted_text"
                            rows="7"
                            placeholder="Masukkan teks hasil OCR atau ringkasan buku untuk mendukung pencarian..."
                            :class="field"
                        />
                        <InputError :message="editForm.errors.extracted_text" class="mt-1" />
                    </div>

                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/50">
                        <input
                            v-model="editForm.allow_download"
                            type="checkbox"
                            class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                        />
                        <span>
                            <span class="block text-sm font-bold text-slate-700 dark:text-slate-200">
                                Izinkan unduh PDF
                            </span>
                            <span class="mt-1 block text-xs text-slate-400">
                                Pengguna yang memiliki akses dapat mengunduh dokumen.
                            </span>
                        </span>
                    </label>

                    <div class="flex justify-end border-t border-slate-100 pt-5 dark:border-slate-800">
                        <button
                            type="submit"
                            :disabled="editForm.processing"
                            class="rounded-xl bg-blue-600 px-6 py-3 text-xs font-bold text-white shadow-sm transition hover:bg-blue-700 disabled:opacity-50"
                        >
                            {{ editForm.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
