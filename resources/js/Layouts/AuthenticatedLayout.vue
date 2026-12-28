<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import ThemeToggle from '@/Components/ThemeToggle.vue';

const page = usePage();
const menuOpen = ref(false);
const isOnline = ref(navigator.onLine);
const syncOnline = () => (isOnline.value = navigator.onLine);
const onKey = (e) => e.key === 'Escape' && (menuOpen.value = false);

onMounted(() => {
    window.addEventListener('online', syncOnline);
    window.addEventListener('offline', syncOnline);
    window.addEventListener('keydown', onKey);
});
onUnmounted(() => {
    window.removeEventListener('online', syncOnline);
    window.removeEventListener('offline', syncOnline);
    window.removeEventListener('keydown', onKey);
});

const clearClientCache = () => navigator.serviceWorker?.controller?.postMessage({ type: 'CLEAR_CACHE' });

const item = (label, name, match = name.replace(/\.[^.]+$/, '.*')) => ({
    label,
    href: route(name),
    active: route().current(match),
});

// Menu hanya tampilan. Backend tetap memeriksa hak akses.
const groups = computed(() => {
    const role = page.props.auth.nav?.role;
    const list = [{ title: null, links: [item('Beranda', 'dashboard', 'dashboard')] }];

    if (page.props.auth.user?.is_super_admin) {
        list[0].links = [item('Verifikasi sekolah', 'admin.schools.index')];
        return list;
    }
    if (role && role !== 'parent') {
        list.push({ title: 'Belajar', links: [
            item('Pembelajaran', 'school.learning.index'),
            item('Perpustakaan', 'school.library.index'),
            item('Ujian', 'school.exams.index'),
            item('Nilai dan raport', 'school.grades.index'),
        ] });
    }
    if (role === 'admin') {
        list.push({ title: 'Kelola sekolah', links: [
            item('Akun', 'school.accounts.index'),
            item('Struktur akademik', 'school.academic.index'),
            item('Wali murid', 'school.guardians.index'),
            item('Log audit', 'school.audit.index'),
            item('Pengaturan', 'school.settings.edit'),
        ] });
    }
    if (role) {
        const links = [item('Notifikasi', 'school.notifications.index'), item('Bantuan', 'school.support.index')];
        if (role === 'parent') links.unshift(item('Portal orang tua', 'school.parent.index'));
        if (role === 'admin' || role === 'teacher') links.push(item('Analitik', 'school.analytics.index'));
        list.push({ title: 'Lainnya', links });
    }
    return list;
});
</script>

<template>
    <div class="min-h-screen bg-slate-100 dark:bg-slate-950">
        <a href="#isi" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded-md focus:bg-white focus:px-3 focus:py-2 focus:text-slate-900">Lewati ke konten</a>

        <header class="sticky top-0 z-30 flex h-14 items-center justify-between bg-indigo-950 px-4 text-white lg:hidden">
            <Link :href="route('dashboard')" class="text-lg font-extrabold">SEKOLAH</Link>
            <button type="button" class="rounded-lg px-3 py-2 text-sm font-semibold hover:bg-white/10" :aria-expanded="menuOpen" aria-controls="sidebar" @click="menuOpen = true">Menu</button>
        </header>

        <div v-if="menuOpen" class="fixed inset-0 z-30 bg-slate-900/60 lg:hidden" @click="menuOpen = false" />

        <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 w-64 flex-col bg-indigo-950 text-indigo-100 lg:flex" :class="menuOpen ? 'flex' : 'hidden'">
            <div class="flex items-center justify-between px-6 py-5">
                <Link :href="route('dashboard')" class="text-xl font-extrabold tracking-tight text-white">SEKOLAH</Link>
                <button type="button" class="text-sm lg:hidden" @click="menuOpen = false">Tutup</button>
            </div>
            <nav aria-label="Navigasi utama" class="flex-1 space-y-5 overflow-y-auto px-3 pb-4">
                <div v-for="(g, i) in groups" :key="i">
                    <p v-if="g.title" class="mb-1 px-3 text-xs font-semibold text-indigo-300">{{ g.title }}</p>
                    <Link v-for="l in g.links" :key="l.href" :href="l.href" :aria-current="l.active ? 'page' : undefined"
                        class="block rounded-lg px-3 py-2 text-sm font-medium"
                        :class="l.active ? 'bg-white text-indigo-950' : 'hover:bg-white/10 hover:text-white'"
                        @click="menuOpen = false">{{ l.label }}</Link>
                </div>
            </nav>
            <div class="border-t border-white/10 p-4 text-sm">
                <p class="truncate font-semibold text-white">{{ page.props.auth.user.name }}</p>
                <div class="mt-2 flex gap-4">
                    <Link :href="route('profile.edit')" class="hover:underline">Profil</Link>
                    <Link :href="route('logout')" method="post" as="button" class="hover:underline" @click="clearClientCache">Keluar</Link>
                </div>
                <div class="mt-3 inline-block rounded-full bg-white dark:bg-slate-900"><ThemeToggle /></div>
            </div>
        </aside>

        <div class="lg:pl-64">
            <div v-if="!isOnline" role="status" class="bg-amber-700 px-4 py-2 text-center text-sm text-white">Anda sedang offline. Perubahan belum bisa dikirim.</div>
            <header v-if="$slots.header" class="border-b border-slate-200 bg-white px-4 py-5 sm:px-8 dark:border-slate-800 dark:bg-slate-900">
                <slot name="header" />
            </header>
            <main id="isi" tabindex="-1">
                <slot />
            </main>
        </div>
    </div>
</template>