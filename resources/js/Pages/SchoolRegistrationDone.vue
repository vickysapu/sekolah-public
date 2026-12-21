<script setup>
import { Head, Link } from '@inertiajs/vue3';
import Card from '@/Components/Card.vue';
</script>

<template>
    <Head title="Pendaftaran Terkirim" />
    <div class="flex min-h-screen items-center justify-center px-4 text-center bg-gradient-to-br from-indigo-100 via-violet-100 to-rose-100 text-slate-800 dark:from-slate-950 dark:via-slate-900 dark:to-slate-950 dark:text-slate-100">
        <Card class="w-full max-w-md p-8">
            <span aria-hidden="true" class="check mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-emerald-500 text-4xl font-bold text-white shadow-lg shadow-emerald-500/30">✓</span>
            <h1 class="mt-5 text-2xl font-bold">Pendaftaran terkirim</h1>
            <p class="mt-3 text-slate-600 dark:text-slate-300">
                Tim SEKOLAH akan memeriksa data dan dokumen Anda. Akun administrator baru bisa dipakai setelah pendaftaran disetujui.
            </p>
            <Link :href="route('landing')" class="mt-6 inline-block rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:-translate-y-0.5 hover:bg-indigo-700">
                Kembali ke beranda
            </Link>
        </Card>
    </div>
</template>

<style scoped>
.check {
    animation: pop 0.7s 0.2s cubic-bezier(0.34, 1.56, 0.64, 1) backwards;
}

@keyframes pop {
    from {
        opacity: 0;
        transform: scale(0) rotate(-45deg);
    }
}

@media (prefers-reduced-motion: reduce) {
    .check {
        animation: none;
    }
}
</style>