<script setup>
import { computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const nav = computed(() => page.props.auth.nav ?? { routes: [] });

const shortcuts = computed(() =>
    [
        { title: 'Akun pengguna', text: 'Buat dan kelola akun guru, murid, dan orang tua.', to: 'school.accounts.index', perm: 'accounts.view' },
        { title: 'Wali murid', text: 'Tautkan orang tua dengan murid, lalu verifikasi.', to: 'school.guardians.index', perm: 'guardians.manage' },
        { title: 'Log audit', text: 'Lihat siapa mengubah apa di sekolah Anda.', to: 'school.audit.index', perm: 'audit.view' },
        { title: 'Pengaturan sekolah', text: 'Kontak, logo, dan tahun ajaran aktif.', to: 'school.settings.edit', perm: 'school.settings' },
    ].filter((s) => (nav.value.routes ?? []).includes(s.to)),
);
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-slate-800">Dashboard</h2>
        </template>

        <div class="mx-auto max-w-5xl space-y-6 px-2 py-4">
            <div>
                <h1 class="text-2xl font-bold">Halo, {{ page.props.auth.user.name }}</h1>
                <p class="mt-1 text-slate-600 dark:text-slate-400">{{ nav.school }}</p>
            </div>

            <ul v-if="shortcuts.length" class="divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white dark:divide-slate-800 dark:border-slate-800 dark:bg-slate-900">
                <li v-for="s in shortcuts" :key="s.to">
                    <Link :href="route(s.to)" class="block px-5 py-4 hover:bg-indigo-50 dark:hover:bg-slate-800">
                        <span class="font-semibold text-indigo-700 dark:text-indigo-300">{{ s.title }}</span>
                        <span class="block text-sm text-slate-600 dark:text-slate-400">{{ s.text }}</span>
                    </Link>
                </li>
            </ul>

            <p v-else-if="nav.canSwitchSchool && !nav.school">
                <Link :href="route('school.select')" class="text-indigo-600 underline dark:text-indigo-400">Pilih sekolah</Link>
                untuk melihat menu.
            </p>
            <p v-else class="text-slate-600 dark:text-slate-400">Belum ada menu lain untuk peran Anda.</p>
        </div>
    </AuthenticatedLayout>
</template>