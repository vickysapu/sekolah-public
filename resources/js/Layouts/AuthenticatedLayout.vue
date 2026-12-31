
<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import Dropdown from '@/Components/Dropdown.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';

const page = usePage();
const menuOpen = ref(false);
const isOnline = ref(typeof navigator !== 'undefined' ? navigator.onLine : true);

const syncOnline = () => {
    isOnline.value = navigator.onLine;
};

const closeOnEscape = (e) => {
    if (e.key === 'Escape') menuOpen.value = false;
};

const stopNavigate = router.on('navigate', () => {
    menuOpen.value = false;
});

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
        navigator.serviceWorker?.controller?.postMessage({
            type: 'CLEAR_CACHE'
        });
    } catch {}
};

const roleNames = {
    admin: 'Administrator',
    staff: 'Staf',
    teacher: 'Guru',
    student: 'Murid',
    parent: 'Orang tua'
};

const nav = computed(() => page.props.auth.nav);
const user = computed(() => page.props.auth.user);

const menuItem = 'block w-full rounded-xl px-4 py-2.5 text-left text-sm font-medium text-slate-600 transition hover:bg-blue-50 hover:text-blue-700 dark:text-slate-300 dark:hover:bg-slate-700';

const iconPaths = {
    dashboard: 'M3 3h7v7H3z M14 3h7v5h-7z M14 12h7v9h-7z M3 14h7v7H3z',
    accounts: 'M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2 M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M20 8v6 M23 11h-6',
    academic: 'M4 5h16v15H4z M8 3v4 M16 3v4 M4 10h16',
    classroom: 'M3 21V5l9-3 9 3v16 M3 10h18 M9 21v-6h6v6',
    subjects: 'M12 6v14 M12 6C10 4 6 4 3 5v14c3-1 7-1 9 1 2-2 6-2 9-1V5c-3-1-7-1-9 1z',
    assignments: 'M8 6h13 M8 12h13 M8 18h13 M3 6h.01 M3 12h.01 M3 18h.01',
    calendar: 'M3 4h18v17H3z M16 2v4 M8 2v4 M3 10h18',
    guardians: 'M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2 M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M20 8a4 4 0 0 1 0 8 M20 16a4 4 0 0 1 3 4',
    permissions: 'M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z M9 12l2 2 4-4',
    audit: 'M3 3v18h18 M7 14l4-4 4 4 6-7',
    settings: 'M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8 M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-1.7 2.9-.2-.1a1.7 1.7 0 0 0-1.8.1l-.2.1h-3.4l-.1-.2a1.7 1.7 0 0 0-1.6-1l-.3.1-3-1.7.1-.2a1.7 1.7 0 0 0-.1-1.8l-.1-.2v-3.4l.2-.1a1.7 1.7 0 0 0 1-1.6l-.1-.3 1.7-3 .2.1a1.7 1.7 0 0 0 1.8-.1l.2-.1h3.4l.1.2a1.7 1.7 0 0 0 1.6 1l.3-.1 3 1.7-.1.2a1.7 1.7 0 0 0 .1 1.8l.1.2v3.4z',
    library: 'M4 19.5A2.5 2.5 0 0 1 6.5 17H20 M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z',
    learning: 'M12 3 2 8l10 5 10-5-10-5z M2 12l10 5 10-5 M2 16l10 5 10-5',
    exams: 'M9 11l3 3L22 4 M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11',
    grades: 'M4 19V5 M4 19h16 M8 15l4-4 3 3 5-7',
    parent: 'M12 21s-8-4.5-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 10c0 6.5-8 11-8 11z',
    notifications: 'M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9 M10 21h4',
    analytics: 'M3 3v18h18 M18 17V9 M13 17V5 M8 17v-3',
    support: 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20 M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3 M12 17h.01',
    school: 'M3 10 12 3l9 7 M5 9v11h14V9 M9 20v-7h6v7'
};

const item = (label, name, permission, icon, match = name.replace(/\.[^.]+$/, '.*')) => ({
    label,
    name,
    permission,
    icon,
    match
});

const menu = [
    {
        title: 'Administrasi',
        items: [
            item('Akun', 'school.accounts.index', 'accounts.view', 'accounts'),
            item('Semester', 'school.academic.index', 'academic.view', 'academic', 'school.academic.index'),
            item('Kelas', 'school.academic.classrooms.index', 'academic.view', 'classroom'),
            item('Mata pelajaran', 'school.academic.subjects.index', 'academic.view', 'subjects'),
            item('Penugasan guru', 'school.academic.assignments.index', 'academic.view', 'assignments'),
            item('Kalender akademik', 'school.academic.events.index', 'academic.view', 'calendar'),
            item('Keanggotaan siswa', 'school.academic.enrollments.index', 'academic.view', 'guardians'),
            item('Wali murid', 'school.guardians.index', 'guardians.manage', 'guardians'),
            item('Role & hak akses', 'school.roles.index', 'roles.manage', 'permissions'),
            item('Log audit', 'school.audit.index', 'audit.view', 'audit'),
            item('Pengaturan', 'school.settings.edit', 'school.settings', 'settings')
        ]
    },
    {
        title: 'Pembelajaran',
        items: [
            item('Perpustakaan', 'school.library.index', 'library.view', 'library'),
            item('Materi', 'school.learning.index', 'materials.view', 'learning', 'school.learning.index'),
            item('Tugas', 'school.learning.assignments.index', 'materials.view', 'assignments'),
            item('Ujian', 'school.exams.index', 'exams.view', 'exams'),
            item('Bank soal', 'school.question-bank.index', 'exams.manage', 'library'),
            item('Absensi', 'school.attendance.index', 'grades.manage', 'calendar'),
            item('Nilai', 'school.grades.index', 'grades.view', 'grades', 'school.grades.index'),
            item('Raport', 'school.reports.index', 'grades.view', 'library'),
            item('Portal orang tua', 'school.parent.index', 'parent.portal', 'parent')
        ]
    },
    {
        title: 'Lainnya',
        items: [
            item('Notifikasi', 'school.notifications.index', 'notifications.view', 'notifications'),
            item('Analitik', 'school.analytics.index', 'analytics.view', 'analytics'),
            item('Bantuan', 'school.support.index', 'support.view', 'support')
        ]
    }
];

const groups = computed(() => {
    const home = {
        title: null,
        items: [
            item('Dashboard', 'dashboard', null, 'dashboard', 'dashboard')
        ]
    };

    if (user.value?.is_super_admin) {
        home.items.push(
            item('Verifikasi sekolah', 'admin.schools.index', null, 'school'),
            item('Permission', 'admin.permissions.index', null, 'permissions'),
            item('Izin sekolah', 'admin.school-access.index', null, 'school')
        );
        return [home];
    }

    const allowed = nav.value?.routes ?? [];

    return [
        home,
        ...menu
            .map(group => ({
                ...group,
                items: group.items.filter(i => allowed.includes(i.name))
            }))
            .filter(group => group.items.length)
    ];
});

const isActive = (i) => Boolean(page.url) && route().current(i.match);

const userInitial = computed(() =>
    user.value?.name?.charAt(0)?.toUpperCase() ?? 'U'
);

const currentRole = computed(() =>
    roleNames[nav.value?.role] ??
    (user.value?.is_super_admin ? 'Super Admin' : 'Pengguna')
);
</script>

<template>
    <div class="min-h-screen bg-[#F5F8FF] text-slate-800 dark:bg-slate-950 dark:text-slate-100">

        <a
            href="#isi"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-xl focus:bg-white focus:px-4 focus:py-3 focus:text-sm focus:font-semibold focus:text-blue-700 focus:shadow-xl"
        >
            Lewati ke konten
        </a>

        <!-- Mobile Overlay -->
        <Transition
            enter-active-class="transition-opacity duration-200"
            enter-from-class="opacity-0"
            leave-active-class="transition-opacity duration-200"
            leave-to-class="opacity-0"
        >
            <div
                v-if="menuOpen"
                class="fixed inset-0 z-40 bg-slate-950/40 backdrop-blur-[2px] lg:hidden"
                @click="menuOpen = false"
            />
        </Transition>

        <!-- Sidebar -->
        <aside
            id="sidebar"
            class="fixed inset-y-0 left-0 z-50 flex w-[270px] flex-col border-r border-slate-100 bg-white transition-transform duration-300 motion-reduce:transition-none dark:border-slate-800 dark:bg-slate-900 lg:visible lg:translate-x-0"
            :class="menuOpen ? 'translate-x-0' : 'invisible -translate-x-full lg:visible lg:translate-x-0'"
        >

            <!-- Brand -->
            <div class="flex h-[88px] shrink-0 items-center gap-3 border-b border-slate-100 px-6 dark:border-slate-800">

                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-blue-600 text-white shadow-lg shadow-blue-200 dark:shadow-none">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10 12 3l9 7M5 9v11h14V9M9 20v-7h6v7" />
                    </svg>
                </div>

                <div class="min-w-0 flex-1">
                    <Link
                        :href="route('dashboard')"
                        class="block text-lg font-extrabold tracking-tight text-slate-900 dark:text-white"
                    >
                        SEKOLAH<span class="text-blue-600">.</span>
                    </Link>

                    <p class="mt-0.5 truncate text-[11px] font-medium tracking-wide text-slate-400">
                        {{ nav?.school || 'Education Portal' }}
                    </p>
                </div>

                <button
                    type="button"
                    class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 lg:hidden dark:hover:bg-slate-800"
                    aria-label="Tutup menu"
                    @click="menuOpen = false"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="m6 6 12 12M18 6 6 18" />
                    </svg>
                </button>
            </div>

            <!-- Navigation -->
            <nav
                aria-label="Navigasi utama"
                class="flex-1 overflow-y-auto px-4 py-5"
            >
                <div
                    v-for="group in groups"
                    :key="group.title ?? 'utama'"
                    class="mb-7 last:mb-0"
                >

                    <p
                        v-if="group.title"
                        class="mb-3 px-3 text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400 dark:text-slate-500"
                    >
                        {{ group.title }}
                    </p>

                    <Link
                        v-for="i in group.items"
                        :key="i.name"
                        :href="route(i.name)"
                        :aria-current="isActive(i) ? 'page' : undefined"
                        class="group relative mb-1 flex items-center gap-3 rounded-xl px-3.5 py-3 text-[13px] font-medium transition-all duration-200"
                        :class="isActive(i)
                            ? 'bg-blue-50 font-bold text-blue-700 dark:bg-blue-500/15 dark:text-blue-300'
                            : 'text-slate-500 hover:bg-slate-50 hover:text-blue-700 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-blue-300'"
                    >

                        <span
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg transition-colors"
                            :class="isActive(i)
                                ? 'bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300'
                                : 'text-slate-400 group-hover:text-blue-600 dark:group-hover:text-blue-300'"
                        >
                            <svg
                                class="h-[18px] w-[18px]"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <path :d="iconPaths[i.icon]" />
                            </svg>
                        </span>

                        <span class="min-w-0 flex-1 truncate">
                            {{ i.label }}
                        </span>

                        <span
                            v-if="isActive(i)"
                            class="h-1.5 w-1.5 shrink-0 rounded-full bg-blue-600"
                        />
                    </Link>
                </div>
            </nav>

            <!-- Sidebar Footer -->
            <div class="shrink-0 border-t border-slate-100 p-4 dark:border-slate-800">
                <div class="rounded-2xl bg-blue-50/80 p-4 dark:bg-blue-500/10">
                    <div class="flex items-center gap-2">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-white text-blue-600 dark:bg-slate-800">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="10" />
                                <path stroke-linecap="round" d="M12 11v5M12 8h.01" />
                            </svg>
                        </div>

                        <span class="text-xs font-bold text-blue-900 dark:text-blue-300">
                            Pusat Bantuan
                        </span>
                    </div>

                    <p class="mt-2 text-[11px] leading-relaxed text-blue-700/70 dark:text-blue-300/70">
                        Butuh bantuan menggunakan portal sekolah?
                    </p>

                    <Link
                        v-if="route().has('school.support.index')"
                        :href="route('school.support.index')"
                        class="mt-3 inline-flex items-center gap-1 text-xs font-bold text-blue-700 hover:gap-2 dark:text-blue-300"
                    >
                        Hubungi bantuan
                        <span aria-hidden="true">→</span>
                    </Link>
                </div>
            </div>
        </aside>

        <!-- Main Area -->
        <div class="min-h-screen w-full lg:pl-[270px]">

            <!-- Topbar -->
            <header class="sticky top-0 z-30 border-b border-slate-100 bg-white/95 backdrop-blur-xl dark:border-slate-800 dark:bg-slate-900/95">

                <div class="flex h-[76px] items-center justify-between gap-4 px-4 sm:px-6 lg:px-9">

                    <div class="flex min-w-0 items-center gap-3">

                        <button
                            type="button"
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-600 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-600 lg:hidden dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                            aria-controls="sidebar"
                            :aria-expanded="menuOpen"
                            aria-label="Buka menu"
                            @click="menuOpen = true"
                        >
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>

                        <div class="hidden sm:block">
                            <p class="text-xs font-medium text-slate-400">
                                {{ nav?.school || 'Education Portal' }}
                            </p>
                            <p class="mt-0.5 text-sm font-bold text-slate-800 dark:text-white">
                                Selamat datang kembali!
                            </p>
                        </div>

                        <div class="sm:hidden">
                            <p class="text-sm font-bold text-slate-800 dark:text-white">
                                SEKOLAH<span class="text-blue-600">.</span>
                            </p>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-3 sm:gap-5">

                        <!-- Connection Status -->
                        <div
                            class="hidden items-center gap-2 rounded-full bg-slate-50 px-3 py-2 sm:flex dark:bg-slate-800"
                            role="status"
                        >
                            <span
                                class="h-2 w-2 rounded-full"
                                :class="isOnline ? 'bg-emerald-500' : 'bg-amber-500'"
                            />
                            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                                {{ isOnline ? 'Terhubung' : 'Offline' }}
                            </span>
                        </div>

                        <div class="h-7 w-px bg-slate-100 dark:bg-slate-700" />

                        <ThemeToggle />

                        <div class="h-7 w-px bg-slate-100 dark:bg-slate-700" />

                        <!-- User Dropdown -->
                        <Dropdown align="right" width="56">
                            <template #trigger>
                                <button
                                    type="button"
                                    class="group flex items-center gap-2.5 rounded-xl p-1.5 pr-2 transition hover:bg-slate-50 dark:hover:bg-slate-800 sm:gap-3"
                                    aria-label="Menu akun"
                                >
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-sm font-bold uppercase text-white shadow-md shadow-blue-100 dark:shadow-none">
                                        {{ userInitial }}
                                    </span>

                                    <span class="hidden min-w-0 text-left sm:block">
                                        <span class="block max-w-36 truncate text-xs font-bold text-slate-800 dark:text-white">
                                            {{ user?.name }}
                                        </span>
                                        <span class="mt-0.5 block text-[10px] font-medium text-slate-400">
                                            {{ currentRole }}
                                        </span>
                                    </span>

                                    <svg
                                        class="hidden h-4 w-4 text-slate-400 transition group-hover:text-blue-600 sm:block"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        viewBox="0 0 24 24"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m7 10 5 5 5-5" />
                                    </svg>
                                </button>
                            </template>

                            <template #content>
                                <div class="border-b border-slate-100 px-4 py-3 dark:border-slate-700">
                                    <p class="truncate text-sm font-bold text-slate-800 dark:text-white">
                                        {{ user?.name }}
                                    </p>
                                    <p class="mt-1 text-xs text-slate-400">
                                        {{ currentRole }}
                                    </p>
                                </div>

                                <Link
                                    :href="route('profile.edit')"
                                    :class="menuItem"
                                >
                                    Profil Saya
                                </Link>

                                <Link
                                    :href="route('logout')"
                                    method="post"
                                    as="button"
                                    :class="menuItem"
                                    @click="clearClientCache"
                                >
                                    Keluar
                                </Link>
                            </template>
                        </Dropdown>
                    </div>
                </div>
            </header>

            <!-- Offline Notice -->
            <div
                v-if="!isOnline"
                role="status"
                class="border-b border-amber-200 bg-amber-50 px-4 py-3 text-center text-xs font-semibold text-amber-800 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-300"
            >
                <span class="mr-2">●</span>
                Anda sedang offline. Beberapa fitur memerlukan koneksi internet.
            </div>

            <!-- Page Header -->
            <div
                v-if="$slots.header"
                class="border-b border-slate-100 bg-white dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="mx-auto max-w-[1600px] px-4 py-5 sm:px-6 lg:px-9">
                    <slot name="header" />
                </div>
            </div>

            <!-- Page Content -->
            <main
                id="isi"
                tabindex="-1"
                class="min-h-[calc(100vh-76px)] w-full max-w-none outline-none"
            >
                <slot />
            </main>

        </div>
    </div>
</template>
