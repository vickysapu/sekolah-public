<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Dropdown from '@/Components/Dropdown.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';

const page = usePage();
const menuOpen = ref(false);

// Menu hanya tampilan. Backend tetap memeriksa hak akses di setiap endpoint.
const links = computed(() => {
    const list = [{ label: 'Dashboard', href: route('dashboard'), active: route().current('dashboard') }];

    if (page.props.auth.user?.is_super_admin) {
        list.push({ label: 'Verifikasi sekolah', href: route('admin.schools.index'), active: route().current('admin.schools.*') });
    }

    if (page.props.auth.nav?.isSchoolAdmin) {
        list.push(
            { label: 'Akun', href: route('school.accounts.index'), active: route().current('school.accounts.*') },
            { label: 'Wali murid', href: route('school.guardians.index'), active: route().current('school.guardians.*') },
            { label: 'Log audit', href: route('school.audit.index'), active: route().current('school.audit.*') },
            { label: 'Pengaturan', href: route('school.settings.edit'), active: route().current('school.settings.*') },
        );
    }

    return list;
});

const desktopLink = (active) => [
    'rounded-md px-3 py-2 text-sm font-medium transition',
    active
        ? 'bg-brand-50 text-brand-800 dark:bg-brand-900/50 dark:text-brand-200'
        : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800',
];

const mobileLink = (active) => [
    'block rounded-md px-3 py-3 text-base font-medium',
    active
        ? 'bg-brand-50 text-brand-800 dark:bg-brand-900/50 dark:text-brand-200'
        : 'text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800',
];

const menuItem = 'block w-full px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-700';
</script>

<template>
    <div class="min-h-screen bg-slate-50 dark:bg-slate-900">
        <a href="#isi" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded-md focus:bg-white focus:px-3 focus:py-2 focus:text-sm focus:text-slate-900">
            Lewati ke konten
        </a>

        <nav class="border-b border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800" aria-label="Navigasi utama">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-6">
                    <Link :href="route('dashboard')" class="rounded-md text-xl font-bold tracking-tight text-brand-700 dark:text-brand-300">
                        SEKOLAH
                    </Link>
                    <div class="hidden items-center gap-1 md:flex">
                        <Link v-for="l in links" :key="l.href" :href="l.href" :class="desktopLink(l.active)" :aria-current="l.active ? 'page' : undefined">
                            {{ l.label }}
                        </Link>
                    </div>
                </div>

                <div class="hidden items-center gap-3 md:flex">
                    <ThemeToggle />
                    <Dropdown align="right" width="48" content-classes="py-1 bg-white dark:bg-slate-800">
                        <template #trigger>
                            <button type="button" class="inline-flex items-center rounded-md px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700">
                                {{ page.props.auth.user.name }}
                                <svg class="ms-2 h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </template>
                        <template #content>
                            <Link :href="route('profile.edit')" :class="menuItem">Profil</Link>
                            <Link :href="route('logout')" method="post" as="button" :class="menuItem">Keluar</Link>
                        </template>
                    </Dropdown>
                </div>

                <button
                    type="button"
                    class="inline-flex items-center justify-center rounded-md p-2 text-slate-600 hover:bg-slate-100 md:hidden dark:text-slate-300 dark:hover:bg-slate-700"
                    :aria-expanded="menuOpen"
                    aria-controls="menu-mobile"
                    aria-label="Buka menu"
                    @click="menuOpen = !menuOpen"
                >
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path v-if="!menuOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div v-show="menuOpen" id="menu-mobile" class="border-t border-slate-200 px-4 pb-4 pt-2 md:hidden dark:border-slate-700">
                <Link v-for="l in links" :key="l.href" :href="l.href" :class="mobileLink(l.active)" :aria-current="l.active ? 'page' : undefined">
                    {{ l.label }}
                </Link>
                <div class="mt-3 border-t border-slate-200 pt-3 dark:border-slate-700">
                    <p class="px-3 text-sm font-medium text-slate-800 dark:text-slate-100">{{ page.props.auth.user.name }}</p>
                    <p class="px-3 text-sm text-slate-500 dark:text-slate-400">{{ page.props.auth.user.email }}</p>
                    <Link :href="route('profile.edit')" :class="mobileLink(false)">Profil</Link>
                    <Link :href="route('logout')" method="post" as="button" :class="[mobileLink(false), 'w-full text-left']">Keluar</Link>
                    <div class="mt-2 px-3"><ThemeToggle /></div>
                </div>
            </div>
        </nav>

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