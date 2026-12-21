<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({ isSchoolAdmin: Boolean });

const user = computed(() => usePage().props.auth.user);

const hour = new Date().getHours();
const greeting = hour < 11 ? 'Selamat pagi' : hour < 15 ? 'Selamat siang' : hour < 18 ? 'Selamat sore' : 'Selamat malam';

const today = new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });

const menus = computed(() =>
    [
        { admin: true, route: 'school.accounts.index', title: 'Kelola akun', text: 'Atur akun guru, murid, dan orang tua.', icon: 'M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0zM2 21a7 7 0 0 1 14 0M19 8v6M16 11h6' },
        { admin: true, route: 'school.guardians.index', title: 'Wali murid', text: 'Lihat dan kelola data wali murid.', icon: 'M12 7a3 3 0 1 1-6 0 3 3 0 0 1 6 0zM3 20a6 6 0 0 1 12 0M16 5a3 3 0 0 1 0 6M18 15a5 5 0 0 1 3 5' },
        { admin: false, route: 'profile.edit', title: 'Profil saya', text: 'Perbarui data diri dan password.', icon: 'M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0zM4 21a8 8 0 0 1 16 0' },
    ].filter((menu) => !menu.admin || props.isSchoolAdmin),
);

const bubbles = [
    { size: 90, left: 52, top: -25, time: 9 },
    { size: 36, left: 66, top: 60, time: 7 },
    { size: 150, left: 80, top: 15, time: 12 },
    { size: 56, left: 38, top: 72, time: 10 },
];
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Dashboard</h2>
        </template>

        <div class="py-6 sm:py-10">
            <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
                <section class="rise relative overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-600 via-indigo-500 to-blue-500 p-6 text-white shadow-xl shadow-indigo-600/20 sm:p-10">
                    <span
                        v-for="(b, i) in bubbles"
                        :key="i"
                        aria-hidden="true"
                        class="bubble"
                        :style="{ width: `${b.size}px`, height: `${b.size}px`, left: `${b.left}%`, top: `${b.top}%`, animationDuration: `${b.time}s` }"
                    />
                    <div class="relative">
                        <p class="text-sm text-indigo-100">{{ today }}</p>
                        <h1 class="mt-2 break-words text-2xl font-bold sm:text-3xl">{{ greeting }}, {{ user.name }}</h1>
                        <p class="mt-2 text-sm text-indigo-100">
                            {{ isSchoolAdmin ? 'Apa yang ingin Anda kelola hari ini?' : 'Selamat datang di SEKOLAH.' }}
                        </p>
                    </div>
                </section>

                <nav aria-label="Menu utama" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <Link
                        v-for="(menu, i) in menus"
                        :key="menu.route"
                        :href="route(menu.route)"
                        class="rise group rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-indigo-300 hover:shadow-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-800"
                        :style="{ animationDelay: `${0.12 + i * 0.1}s` }"
                    >
                        <span aria-hidden="true" class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 transition duration-300 group-hover:rotate-6 group-hover:scale-110 group-hover:bg-indigo-600 group-hover:text-white dark:bg-indigo-950 dark:text-indigo-300">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6">
                                <path :d="menu.icon" />
                            </svg>
                        </span>
                        <p class="mt-4 font-bold text-gray-900 dark:text-gray-100">{{ menu.title }}</p>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ menu.text }}</p>
                    </Link>
                </nav>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.rise {
    animation: rise 0.6s ease-out backwards;
}

.bubble {
    position: absolute;
    border-radius: 9999px;
    background: rgb(255 255 255 / 0.12);
    animation: float ease-in-out infinite alternate;
}

@keyframes rise {
    from {
        opacity: 0;
        transform: translateY(24px);
    }
}

@keyframes float {
    to {
        transform: translate(-16px, 20px) scale(1.12);
    }
}

@media (prefers-reduced-motion: reduce) {
    .rise,
    .bubble {
        animation: none;
    }
}
</style>