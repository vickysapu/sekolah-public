<script setup>
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';

const props = defineProps({
    book: Object,
    progress: Object,
    bookmarks: Array,
    canManage: Boolean,
    ocrEngineAvailable: Boolean,
});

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

const saveMeta = () => editForm.patch(route('school.library.update', props.book.id), { preserveScroll: true });
const saveProgress = () => progressForm.post(route('school.library.progress', props.book.id), { preserveScroll: true });
const addBookmark = () => bookmarkForm.post(route('school.library.bookmark.store', props.book.id), { preserveScroll: true, onSuccess: () => bookmarkForm.reset('note') });
const removeBookmark = (id) => router.delete(route('school.library.bookmark.destroy', id), { preserveScroll: true });

const box = 'rounded-lg border border-gray-200 p-4 dark:border-gray-700';
const field = 'w-full rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900';
const btn = 'rounded-md bg-indigo-600 px-4 py-1.5 text-sm text-white hover:bg-indigo-700 disabled:opacity-50';
</script>

<template>
    <Head :title="book.title" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">{{ book.title }}</h2>
                <Link :href="route('school.library.index')" class="text-sm underline">Kembali ke katalog</Link>
            </div>
        </template>

        <div class="mx-auto max-w-5xl space-y-6 px-4 py-6 text-gray-800 dark:text-gray-200">
            <div v-if="usePage().props.flash?.status" class="text-sm text-green-600">{{ usePage().props.flash.status }}</div>

            <section :class="box" class="space-y-2 text-sm">
                <p><strong>Penulis:</strong> {{ book.author }} · <strong>Kategori:</strong> {{ book.category }}</p>
                <p><strong>Lisensi:</strong> {{ book.license_type }} <span v-if="book.copyright_holder">({{ book.copyright_holder }})</span></p>
                <div class="flex gap-3 pt-2">
                    <a :href="book.file_url" target="_blank" :class="btn">Buka PDF Privat</a>
                    <a v-if="book.download_url" :href="book.download_url" class="rounded-md border px-4 py-1.5 text-sm">Unduh PDF</a>
                    <span v-else class="self-center text-xs text-gray-500">Unduhan dibatasi oleh pemilik hak cipta.</span>
                </div>
            </section>

            <div class="grid gap-6 lg:grid-cols-2">
                <section :class="box">
                    <h3 class="font-semibold">Progres baca ({{ progress.percent }}%)</h3>
                    <form @submit.prevent="saveProgress" class="mt-3 grid gap-3 sm:grid-cols-3">
                        <div><label class="text-xs">Halaman</label><input v-model.number="progressForm.current_page" type="number" min="1" :class="field" /></div>
                        <div><label class="text-xs">Total Halaman</label><input v-model.number="progressForm.total_pages" type="number" min="1" :class="field" /></div>
                        <div class="self-end"><button :disabled="progressForm.processing" :class="btn">Simpan</button></div>
                    </form>
                </section>

                <section :class="box">
                    <h3 class="font-semibold">Bookmark &amp; catatan pribadi</h3>
                    <form @submit.prevent="addBookmark" class="mt-3 flex gap-2">
                        <input v-model.number="bookmarkForm.page_number" type="number" min="1" class="w-20 rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900" />
                        <input v-model="bookmarkForm.note" placeholder="Catatan halaman..." :class="field" />
                        <button :disabled="bookmarkForm.processing" :class="btn">Tambah</button>
                    </form>
                    <ul class="mt-3 space-y-1 text-sm">
                        <li v-for="bm in bookmarks" :key="bm.id" class="flex items-center justify-between">
                            <span>Hal. {{ bm.page_number }} — {{ bm.note || '-' }}</span>
                            <button @click="removeBookmark(bm.id)" class="text-xs text-red-600 underline">Hapus</button>
                        </li>
                    </ul>
                </section>
            </div>

            <section v-if="canManage" :class="box">
                <h3 class="font-semibold">Kurasi, publikasi &amp; tinjauan OCR</h3>
                <p v-if="!ocrEngineAvailable" class="mt-1 text-xs text-amber-600">OCR otomatis belum tersedia; koreksi teks dapat dilakukan manual di bawah.</p>
                <form @submit.prevent="saveMeta" class="mt-3 space-y-3">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="text-xs">Status Publikasi</label>
                            <select v-model="editForm.status" :class="field">
                                <option value="draft">Draft</option>
                                <option value="published">Published</option>
                                <option value="archived">Archived</option>
                            </select>
                            <InputError :message="editForm.errors.status" />
                        </div>
                        <div>
                            <label class="text-xs">Status OCR</label>
                            <select v-model="editForm.ocr_status" :class="field">
                                <option value="not_available">Belum tersedia</option>
                                <option value="pending_review">Menunggu peninjauan</option>
                                <option value="verified">Terverifikasi</option>
                            </select>
                        </div>
                    </div>
                    <textarea v-model="editForm.extracted_text" rows="4" placeholder="Teks hasil OCR / ringkasan untuk pencarian..." :class="field" />
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" v-model="editForm.allow_download" /> Izinkan unduh PDF
                    </label>
                    <button :disabled="editForm.processing" :class="btn">Simpan perubahan</button>
                </form>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
