<script setup>
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Pendaftaran Terkirim" />
    <div class="flex min-h-screen items-center justify-center bg-white px-4 text-center text-slate-800 dark:bg-slate-900 dark:text-slate-100">
        <div class="max-w-md">
            <h1 class="text-2xl font-bold">Pendaftaran terkirim</h1>
            <p class="mt-3 text-slate-600 dark:text-slate-300">
                Tim SEKOLAH akan memeriksa data dan dokumen Anda. Akun administrator baru bisa dipakai
                setelah pendaftaran disetujui.
            </p>
            <Link :href="route('landing')" class="mt-6 inline-block text-indigo-600 underline dark:text-indigo-400">
                Kembali ke beranda
            </Link>
        </div>
    </div>
</template>