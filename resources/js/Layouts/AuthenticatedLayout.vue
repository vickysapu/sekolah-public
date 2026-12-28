<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Dropdown from '@/Components/Dropdown.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';

const page = usePage();
const menuOpen = ref(false);
const isOnline = ref(typeof navigator !== 'undefined' ? navigator.onLine : true);

const syncOnline = () => { isOnline.value = navigator.onLine; };
onMounted(() => {
    window.addEventListener('online', syncOnline);
    window.addEventListener('offline', syncOnline);
});
onUnmounted(() => {
    window.removeEventListener('online', syncOnline);
    window.removeEventListener('offline', syncOnline);
});

const clearClientCache = () => {
    try {
        if (navigator.serviceWorker?.controller) {
            navigator.serviceWorker.controller.postMessage({ type: 'CLEAR_CACHE' });
        }
    } catch {}
};

// Menu hanya tampilan. Backend tetap memeriksa hak akses di setiap endpoint.
const links = computed(() => {
    const list = [{ label: 'Dashboard', href: route('dashboard'), active: route().current('dashboard') }];
    const role = page.props.auth.nav?.role;

    if (page.props.auth.user?.is_super_admin) {
        list.push({ label: 'Verifikasi sekolah', href: route('admin.schools.index'), active: route().current('admin.schools.*') });
        return list;
    }

    if (page.props.auth.nav?.isSchoolAdmin || role === 'admin') {
        list.push(
            { label: 'Akun', href: route('school.accounts.index'), active: route().current('school.accounts.*') },
            { label: 'Akademik', href: route('school.academic.index'), active: route().current('school.academic.*') },
            { label: 'Wali murid', href: route('school.guardians.index'), active: route().current('school.guardians.*') },
            { label: 'Log audit', href: route('school.audit.index'), active: route().current('school.audit.*') },
            { label: 'Pengaturan', href: route('school.settings.edit'), active: route().current('school.settings.*') },
        );
    }

    if (role && role !== 'parent') {
        list.push(
            { label: 'Perpustakaan', href: route('school.library.index'), active: route().current('school.library.*') },
            { label: 'Pembelajaran', href: route('school.learning.index'), active: route().current('school.learning.*') },
            { label: 'Ujian', href: route('school.exams.index'), active: route().current('school.exams.*') },
            { label: 'Nilai & Raport', href: route('school.grades.index'), active: route().current('school.grades.*') },
        );
    }

    if (role === 'parent') {
        list.push({ label: 'Portal Orang Tua', href: route('school.parent.index'), active: route().current('school.parent.*') });
    }

    if (role) {
        list.push({ label: 'Notifikasi', href: route('school.notifications.index'), active: route().current('school.notifications.*') });
    }

    return list;
});

const activeClass = 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30';

const desktopLink = (active) => [
    'rounded-full px-4 py-2 text-sm font-medium transition duration-200 motion-reduce:transition-none',
    active ? activeClass : 'text-slate-600 hover:-translate-y-0.5 hover:bg-indigo-50 hover:text-indigo-700 dark:text-slate-300 dark:hover:bg-slate-700',
];

const mobileLink = (active) => [
    'block rounded-xl px-4 py-3 text-base font-medium',
    active ? activeClass : 'text-slate-700 hover:bg-indigo-50 dark:text-slate-200 dark:hover:bg-slate-700',
];

const menuItem = 'block w-full px-4 py-2 text-left text-sm text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 dark:text-slate-200 dark:hover:bg-slate-700';
</script>

<template>
    <div class="min-h-screen bg-slate-50 dark:bg-slate-900">
        <a href="#isi" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded-md focus:bg-white focus:px-3 focus:py-2 focus:text-sm focus:text-slate-900">
            Lewati ke konten
        </a>

        <nav class="border-b border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800" aria-label="Navigasi utama">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-6">
                    <Link :href="route('dashboard')" class="rounded-md text-xl font-extrabold tracking-tight text-indigo-700 dark:text-indigo-300">
                        SEKOLAH
                    </Link>
                    <div class="hidden items-center gap-1 lg:flex">
                        <Link v-for="l in links" :key="l.href" :href="l.href" :class="desktopLink(l.active)" :aria-current="l.active ? 'page' : undefined">
                            {{ l.label }}
                        </Link>
                    </div>
                </div>

                <div class="hidden items-center gap-3 lg:flex">
                    <ThemeToggle />
                    <Dropdown align="right" width="48">
                        <template #trigger>
                            <button type="button" class="inline-flex items-center gap-2 rounded-full py-1 pe-3 ps-1 text-sm font-medium text-slate-600 transition hover:bg-indigo-50 dark:text-slate-300 dark:hover:bg-slate-700">
                                <span aria-hidden="true" class="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-indigo-600 to-blue-500 font-bold uppercase text-white">{{ page.props.auth.user.name.charAt(0) }}</span>
                                {{ page.props.auth.user.name }}
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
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

                <button type="button" class="inline-flex items-center justify-center rounded-lg p-2 text-slate-600 hover:bg-indigo-50 lg:hidden dark:text-slate-300 dark:hover:bg-slate-700"
                    :aria-expanded="menuOpen" aria-controls="menu-mobile" aria-label="Buka menu" @click="menuOpen = !menuOpen">
                    <svg class="h-6 w-6 transition-transform duration-300" :class="{ 'rotate-90': menuOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path v-if="!menuOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <Transition enter-active-class="transition duration-300 ease-out motion-reduce:transition-none" enter-from-class="-translate-y-3 opacity-0"
                leave-active-class="transition duration-150 motion-reduce:transition-none" leave-to-class="-translate-y-2 opacity-0">
                <div v-show="menuOpen" id="menu-mobile" class="border-t border-slate-200 px-4 pb-4 pt-2 lg:hidden dark:border-slate-700">
                    <Link v-for="l in links" :key="l.href" :href="l.href" :class="mobileLink(l.active)" :aria-current="l.active ? 'page' : undefined">
                        {{ l.label }}
                    </Link>
                    <div class="mt-3 border-t border-slate-200 pt-3 dark:border-slate-700">
                        <p class="px-4 text-sm font-medium text-slate-800 dark:text-slate-100">{{ page.props.auth.user.name }}</p>
                        <p class="px-4 text-sm text-slate-500 dark:text-slate-400">{{ page.props.auth.user.email }}</p>
                        <Link :href="route('profile.edit')" :class="mobileLink(false)">Profil</Link>
                        <Link :href="route('logout')" method="post" as="button" :class="[mobileLink(false), 'w-full text-left']" @click="clearClientCache">Keluar</Link>
                        <div class="mt-2 px-4"><ThemeToggle /></div>
                    </div>
                </div>
            </Transition>
        </nav>

        <div v-if="!isOnline" role="status" aria-live="polite" class="bg-amber-600 px-4 py-2 text-center text-xs font-medium text-white">
            Anda sedang offline. Beberapa fitur memerlukan koneksi internet untuk sinkronisasi.
        </div>

        <header v-if="$slots.header" class="border-b border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
            <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
                <slot name="header" />
            </div>
        </header>

        <main id="isi" tabindex="-1">
            <slot />
        </main>
    </div>
</template>