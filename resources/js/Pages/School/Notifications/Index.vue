<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';

defineProps({
    canAnnounce: Boolean,
    notifications: Array,
    preferences: Array,
    classrooms: Array,
});

const annForm = useForm({
    classroom_id: '',
    target_role: 'all',
    priority: 'normal',
    title: '',
    body: '',
});

const sendAnn = () => annForm.post(route('school.announcements.store'), { preserveScroll: true, onSuccess: () => annForm.reset('title', 'body') });
const markRead = (id) => router.post(route('school.notifications.read', id), {}, { preserveScroll: true });
const togglePref = (p, key) => {
    router.post(route('school.notifications.preferences'), {
        category: p.category,
        in_app_enabled: key === 'in_app_enabled' ? !p.in_app_enabled : p.in_app_enabled,
        email_enabled: key === 'email_enabled' ? !p.email_enabled : p.email_enabled,
    }, { preserveScroll: true });
};

const box = 'rounded-lg border border-gray-200 p-4 dark:border-gray-700';
const field = 'w-full rounded-md border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900';
const btn = 'rounded-md bg-indigo-600 px-4 py-1.5 text-sm text-white hover:bg-indigo-700 disabled:opacity-50';
</script>

<template>
    <Head title="Notifikasi &amp; Pengumuman" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Pusat Notifikasi &amp; Pengumuman</h2>
        </template>

        <div class="mx-auto max-w-5xl space-y-6 px-4 py-6 text-gray-800 dark:text-gray-200">
            <div v-if="usePage().props.flash?.status" class="text-sm text-green-600">{{ usePage().props.flash.status }}</div>

            <section v-if="canAnnounce" :class="box">
                <h3 class="font-semibold">Buat pengumuman baru</h3>
                <form @submit.prevent="sendAnn" class="mt-3 space-y-2">
                    <div class="grid gap-2 sm:grid-cols-3">
                        <select v-model="annForm.target_role" :class="field">
                            <option value="all">Semua Role</option>
                            <option value="teacher">Guru</option>
                            <option value="student">Siswa</option>
                            <option value="parent">Orang Tua</option>
                        </select>
                        <select v-model="annForm.classroom_id" :class="field">
                            <option value="">Seluruh Sekolah</option>
                            <option v-for="c in classrooms" :key="c.id" :value="c.id">{{ c.year_name }} · {{ c.name }}</option>
                        </select>
                        <select v-model="annForm.priority" :class="field">
                            <option value="normal">Normal</option>
                            <option value="high">Tinggi</option>
                            <option value="urgent">Mendesak</option>
                        </select>
                    </div>
                    <input v-model="annForm.title" placeholder="Judul pengumuman" :class="field" />
                    <InputError :message="annForm.errors.title" />
                    <textarea v-model="annForm.body" rows="3" placeholder="Isi pengumuman..." :class="field" />
                    <button :disabled="annForm.processing" :class="btn">Kirim pengumuman</button>
                </form>
            </section>

            <section :class="box">
                <h3 class="font-semibold">Kotak masuk notifikasi</h3>
                <div class="mt-3 divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    <div v-for="n in notifications" :key="n.id" class="flex items-start justify-between py-3">
                        <div>
                            <p class="font-medium">{{ n.title }} <span class="text-xs text-gray-500">({{ n.category }} · {{ n.priority }})</span></p>
                            <p class="mt-1 text-gray-600 dark:text-gray-300">{{ n.body }}</p>
                        </div>
                        <button v-if="!n.read_at" @click="markRead(n.id)" class="text-xs text-indigo-600 underline">Tandai dibaca</button>
                        <span v-else class="text-xs text-gray-400">Dibaca</span>
                    </div>
                    <p v-if="!notifications.length" class="py-3 text-gray-500">Belum ada notifikasi.</p>
                </div>
            </section>

            <section :class="box">
                <h3 class="font-semibold">Preferensi notifikasi</h3>
                <div class="mt-3 space-y-2 text-sm">
                    <div v-for="p in preferences" :key="p.category" class="flex items-center justify-between border-t pt-2 dark:border-gray-700">
                        <span class="capitalize">{{ p.category }}</span>
                        <div class="flex gap-4">
                            <label class="flex items-center gap-1"><input type="checkbox" :checked="p.in_app_enabled" @change="togglePref(p, 'in_app_enabled')" /> In-App</label>
                            <label class="flex items-center gap-1"><input type="checkbox" :checked="p.email_enabled" @change="togglePref(p, 'email_enabled')" /> Email</label>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
