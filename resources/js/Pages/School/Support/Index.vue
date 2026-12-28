<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { reactive, ref } from 'vue';

const props = defineProps({
    canManage: Boolean,
    tickets: Array,
    articles: Array,
    metrics: Object,
    filters: Object,
});

const q = ref(props.filters?.q || '');
const ticketForm = useForm({ category: 'academic', priority: 'medium', subject: '', description: '', attachment: null });
const kbForm = useForm({ visibility: 'school', category: 'Panduan', title: '', body: '' });
const commentForms = reactive({});
const getCommentForm = (id) => (commentForms[id] ??= useForm({ body: '' }));

const searchKb = () => router.get(route('school.support.index'), { q: q.value }, { preserveState: true });
const sendTicket = () => ticketForm.post(route('school.support.tickets.store'), { preserveScroll: true, onSuccess: () => ticketForm.reset() });
const sendKb = () => kbForm.post(route('school.support.kb.store'), { preserveScroll: true, onSuccess: () => kbForm.reset('title', 'body') });
const sendComment = (id) => getCommentForm(id).post(route('school.support.tickets.comment', id), { preserveScroll: true, onSuccess: () => getCommentForm(id).reset() });
const setStatus = (id, status) => router.patch(route('school.support.tickets.status', id), { status }, { preserveScroll: true });

const box = 'rounded-lg border border-gray-200 p-4 dark:border-gray-700';
const field = 'w-full rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900';
const btn = 'rounded-md bg-indigo-600 px-4 py-1.5 text-sm text-white hover:bg-indigo-700 disabled:opacity-50';
</script>

<template>
    <Head title="Helpdesk &amp; Pusat Bantuan" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Helpdesk &amp; Knowledge Base</h2>
        </template>

        <div class="mx-auto max-w-5xl space-y-6 px-4 py-6 text-gray-800 dark:text-gray-200">
            <div v-if="usePage().props.flash?.status" class="text-sm text-green-600">{{ usePage().props.flash.status }}</div>

            <section v-if="metrics" :class="box" class="grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
                <div><p class="text-xs text-gray-500">Total Tiket</p><p class="text-lg font-bold">{{ metrics.total }}</p></div>
                <div><p class="text-xs text-gray-500">Tiket Aktif</p><p class="text-lg font-bold">{{ metrics.open_count }}</p></div>
                <div><p class="text-xs text-gray-500">Rata-rata Respons Pertama</p><p class="text-lg font-bold">{{ metrics.avg_first_response_minutes ?? '-' }} mnt</p></div>
                <div><p class="text-xs text-gray-500">Rata-rata Penyelesaian</p><p class="text-lg font-bold">{{ metrics.avg_resolution_minutes ?? '-' }} mnt</p></div>
            </section>

            <section :class="box">
                <h3 class="font-semibold">Kirim tiket bantuan</h3>
                <form @submit.prevent="sendTicket" class="mt-3 space-y-2">
                    <div class="grid gap-2 sm:grid-cols-2">
                        <select v-model="ticketForm.category" :class="field">
                            <option value="login">Login &amp; Akun</option>
                            <option value="academic">Akademik &amp; Nilai</option>
                            <option value="exam">Ujian Online</option>
                            <option value="bug">Laporan Bug</option>
                            <option value="other">Lainnya</option>
                        </select>
                        <select v-model="ticketForm.priority" :class="field">
                            <option value="low">Rendah</option>
                            <option value="medium">Sedang</option>
                            <option value="high">Tinggi</option>
                            <option value="urgent">Mendesak</option>
                        </select>
                    </div>
                    <input v-model="ticketForm.subject" placeholder="Subjek kendala" :class="field" />
                    <InputError :message="ticketForm.errors.subject" />
                    <textarea v-model="ticketForm.description" rows="3" placeholder="Jelaskan kendala Anda..." :class="field" />
                    <button :disabled="ticketForm.processing" :class="btn">Kirim tiket</button>
                </form>
            </section>

            <section :class="box">
                <h3 class="font-semibold">Daftar tiket</h3>
                <div class="mt-3 space-y-3 text-sm">
                    <div v-for="t in tickets" :key="t.id" class="rounded border border-gray-200 p-3 dark:border-gray-700">
                        <div class="flex items-center justify-between">
                            <p class="font-medium">#{{ t.id }} {{ t.subject }} <span class="text-xs text-gray-500">({{ t.status }} · {{ t.priority }})</span></p>
                            <div v-if="canManage" class="flex gap-2 text-xs">
                                <button @click="setStatus(t.id, 'in_progress')" class="underline">Proses</button>
                                <button @click="setStatus(t.id, 'resolved')" class="text-green-600 underline">Selesai</button>
                            </div>
                        </div>
                        <p class="mt-1 text-gray-600 dark:text-gray-300">{{ t.description }}</p>
                        <form @submit.prevent="sendComment(t.id)" class="mt-2 flex gap-2">
                            <input v-model="getCommentForm(t.id).body" placeholder="Balas tiket..." :class="field" />
                            <button :class="btn">Kirim</button>
                        </form>
                    </div>
                    <p v-if="!tickets.length" class="text-gray-500">Belum ada tiket.</p>
                </div>
            </section>

            <section :class="box">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold">Knowledge Base</h3>
                    <form @submit.prevent="searchKb" class="flex gap-2">
                        <input v-model="q" placeholder="Cari panduan..." :class="field" />
                        <button :class="btn">Cari</button>
                    </form>
                </div>
                <form v-if="canManage" @submit.prevent="sendKb" class="mt-3 space-y-2 border-b pb-4 dark:border-gray-700">
                    <div class="grid gap-2 sm:grid-cols-2">
                        <select v-model="kbForm.visibility" :class="field">
                            <option value="school">Panduan Sekolah</option>
                            <option value="internal">Panduan Internal</option>
                            <option value="public">Artikel Publik</option>
                        </select>
                        <input v-model="kbForm.category" placeholder="Kategori" :class="field" />
                    </div>
                    <input v-model="kbForm.title" placeholder="Judul panduan" :class="field" />
                    <textarea v-model="kbForm.body" rows="2" placeholder="Isi panduan..." :class="field" />
                    <button :disabled="kbForm.processing" :class="btn">Simpan panduan</button>
                </form>
                <div class="mt-3 space-y-2 text-sm">
                    <div v-for="a in articles" :key="a.id" class="border-t pt-2 dark:border-gray-700">
                        <p class="font-medium">{{ a.title }} <span class="text-xs text-gray-500">[{{ a.visibility }} · {{ a.category }}]</span></p>
                        <p class="text-gray-600 dark:text-gray-300">{{ a.body }}</p>
                    </div>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
