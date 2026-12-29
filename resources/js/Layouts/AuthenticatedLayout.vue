<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import Dropdown from '@/Components/Dropdown.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';

const page = usePage();
const menuOpen = ref(false);
const isOnline = ref(typeof navigator !== 'undefined' ? navigator.onLine : true);

const syncOnline = () => { isOnline.value = navigator.onLine; };
const closeOnEscape = (e) => { if (e.key === 'Escape') menuOpen.value = false; };
const stopNavigate = router.on('navigate', () => { menuOpen.value = false; });

onMounted(() => {
    window.addEventListener('online', syncOnline);
    window.addEventListener('offline', syncOnline);
    window.addEventListener('keydown', closeOnEscape);
});
onUnmounted(() => {
    window.removeEventListener('online', syncOnline);
    window.removeEventListener('offline', syncOnline);
    window.removeEventListener('keydown', closeOnEscape);
    stopNavigate();
});

const clearClientCache = () => {
    try {
        navigator.serviceWorker?.controller?.postMessage({ type: 'CLEAR_CACHE' });
    } catch {}
};

const roleNames = { admin: 'Administrator', staff: 'Staf', teacher: 'Guru', student: 'Murid', parent: 'Orang tua' };
const nav = computed(() => page.props.auth.nav);
const user = computed(() => page.props.auth.user);
const menuItem = 'block w-full px-4 py-2 text-left text-sm text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 dark:text-slate-200 dark:hover:bg-slate-700';

const item = (label, name, permission, match = name.replace(/\.[^.]+$/, '.*')) => ({ label, name, permission, match });

const menu = [
    { title: 'Administrasi', items: [
        item('Akun', 'school.accounts.index', 'accounts.view'),
        item('Akademik', 'school.academic.index', 'academic.view'),
        item('Wali murid', 'school.guardians.index', 'guardians.manage'),
        item('Hak akses', 'school.permissions.index', 'permissions.manage'),
        item('Log audit', 'school.audit.index', 'audit.view'),
        item('Pengaturan', 'school.settings.edit', 'school.settings'),
    ] },
    { title: 'Belajar', items: [
        item('Perpustakaan', 'school.library.index', 'library.view'),
        item('Materi dan tugas', 'school.learning.index', 'materials.view'),
        item('Ujian', 'school.exams.index', 'exams.view'),
        item('Nilai dan raport', 'school.grades.index', 'grades.view'),
        item('Portal orang tua', 'school.parent.index', 'parent.portal'),
    ] },
    { title: 'Lainnya', items: [
        item('Notifikasi', 'school.notifications.index', 'notifications.view'),
        item('Analitik', 'school.analytics.index', 'analytics.view'),
        item('Bantuan', 'school.support.index', 'support.view'),
    ] },
];

const groups = computed(() => {
    const home = { title: null, items: [item('Dashboard', 'dashboard', null, 'dashboard')] };

    if (user.value?.is_super_admin) {
        home.items.push(item('Verifikasi sekolah', 'admin.schools.index', null));
        return [home];
    }

    const allowed = nav.value?.permissions ?? [];

    return [home, ...menu
        .map((group) => ({ ...group, items: group.items.filter((i) => allowed.includes(i.permission)) }))
        .filter((group) => group.items.length)];
});

const isActive = (i) => Boolean(page.url) && route().current(i.match);
</script>

<template>
    <div class="min-h-screen bg-slate-50 dark:bg-slate-900">
        <a href="#isi" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded-md focus:bg-white focus:px-3 focus:py-2 focus:text-sm focus:text-slate-900">
            Lewati ke konten
        </a>

        <div v-if="menuOpen" class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden" @click="menuOpen = false" />

        <aside
            id="sidebar"
            class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-indigo-950 text-indigo-100 transition-transform duration-200 motion-reduce:transition-none lg:visible lg:translate-x-0"
            :class="menuOpen ? 'translate-x-0' : 'invisible -translate-x-full'"
        >
            <div class="px-5 pb-4 pt-5">
                <Link :href="route('dashboard')" class="text-xl font-extrabold tracking-tight text-white">SEKOLAH</Link>
                <p v-if="nav?.school" class="mt-1 truncate text-sm text-indigo-300">{{ nav.school }}</p>
            </div>

            <nav aria-label="Navigasi utama" class="flex-1 overflow-y-auto px-3 pb-4">
                <div v-for="group in groups" :key="group.title ?? 'utama'" class="mt-4 first:mt-0">
                    <p v-if="group.title" class="px-3 pb-1 text-xs font-semibold text-indigo-400">{{ group.title }}</p>
                    <Link
                        v-for="i in group.items"
                        :key="i.name"
                        :href="route(i.name)"
                        :aria-current="isActive(i) ? 'page' : undefined"
                        class="block rounded-lg px-3 py-2 text-sm font-medium"
                        :class="isActive(i) ? 'bg-white text-indigo-950' : 'hover:bg-indigo-900 hover:text-white'"
                    >
                        {{ i.label }}
                    </Link>
                </div>
            </nav>

        </aside>

        <div class="lg:pl-64">
            <div class="flex h-14 items-center justify-between border-b border-slate-200 bg-white px-4 dark:border-slate-700 dark:bg-slate-800 lg:justify-end lg:px-8">
                <button type="button" class="rounded-lg p-2 text-slate-600 dark:text-slate-300 lg:hidden" aria-controls="sidebar" :aria-expanded="menuOpen" aria-label="Buka menu" @click="menuOpen = true">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                <div class="flex items-center gap-3">
                    <ThemeToggle />
                    <Dropdown align="right" width="48">
                        <template #trigger>
                            <button type="button" class="inline-flex items-center gap-2 rounded-full py-1 pe-2 ps-1 text-left hover:bg-slate-100 dark:hover:bg-slate-700" aria-label="Menu akun">
                                <span aria-hidden="true" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-sm font-bold uppercase text-white">{{ user.name.charAt(0) }}</span>
                                <span class="hidden sm:block">
                                    <span class="block max-w-40 truncate text-sm font-semibold leading-4 text-slate-800 dark:text-slate-100">{{ user.name }}</span>
                                    <span class="block text-xs text-slate-500 dark:text-slate-400">{{ roleNames[nav?.role] ?? (user.is_super_admin ? 'Super Admin' : '') }}</span>
                                </span>
                                <svg class="h-4 w-4 text-slate-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </template>
                        <template #content>
                            <Link :href="route('profile.edit')" :class="menuItem">Profil</Link>
                            <Link :href="route('logout')" method="post" as="button" :class="menuItem" @click="clearClientCache">Keluar</Link>
                        </template>
                    </Dropdown>
                </div>
            </div>

            <div v-if="!isOnline" role="status" class="bg-amber-600 px-4 py-2 text-center text-xs font-medium text-white">
                Anda sedang offline. Beberapa fitur memerlukan koneksi internet.
            </div>

            <header v-if="$slots.header" class="border-b border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                <div class="mx-auto max-w-7xl px-4 py-4 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <main id="isi" tabindex="-1">
                <slot />
            </main>
        </div>
    </div>
</template>