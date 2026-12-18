<script setup>
    import {
        Head,
        Link
    } from '@inertiajs/vue3';
    import ThemeToggle from '@/Components/ThemeToggle.vue';

    defineProps({
        canLogin: Boolean
    });

    const features = [{
            title: 'Perpustakaan Digital',
            text: 'Buku, PDF, dan materi pelajaran dalam satu tempat yang mudah dicari.'
        },
        {
            title: 'Belajar dan Ujian',
            text: 'Tugas, bank soal, dan ujian online dengan penilaian otomatis.'
        },
        {
            title: 'Manajemen Akademik',
            text: 'Kelas, absensi, nilai, dan raport digital yang rapi.'
        },
        {
            title: 'Pantauan Orang Tua',
            text: 'Orang tua melihat perkembangan anak kapan saja.'
        },
    ];
</script>

<template>

    <Head title="SEKOLAH - Platform Belajar Digital" />

    <div class="min-h-screen bg-white text-slate-800 dark:bg-slate-900 dark:text-slate-100">
        <header class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4">
            <span class="text-xl font-bold text-indigo-600 dark:text-indigo-400">SEKOLAH</span>
            <nav class="flex items-center gap-3">
                <Link :href="route('school.register')"
                    class="rounded-lg border border-indigo-600 px-4 py-1.5 text-sm font-medium text-indigo-600 hover:bg-indigo-50 dark:text-indigo-400 dark:hover:bg-slate-800">
                    Daftarkan Sekolah
                </Link>
                <ThemeToggle />
                <Link v-if="canLogin" :href="route('login')"
                    class="rounded-lg bg-indigo-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-indigo-700">
                Masuk
                </Link>
            </nav>
        </header>

        <main>
            <section class="mx-auto max-w-6xl px-4 py-16 text-center sm:py-24">
                <h1 class="text-3xl font-bold tracking-tight sm:text-5xl">
                    Satu platform untuk sekolah, guru, murid, dan orang tua
                </h1>
                <p class="mx-auto mt-4 max-w-2xl text-slate-600 dark:text-slate-300">
                    Kelola pembelajaran, ujian, nilai, dan raport secara digital, dengan data setiap sekolah
                    tersimpan terpisah dan aman.
                </p>
                <a href="#fitur"
                    class="mt-8 inline-block rounded-lg bg-indigo-600 px-6 py-3 font-medium text-white hover:bg-indigo-700">
                    Lihat Fitur
                </a>
            </section>

            <section id="fitur" class="mx-auto grid max-w-6xl gap-4 px-4 pb-20 sm:grid-cols-2 lg:grid-cols-4">
                <article v-for="f in features" :key="f.title"
                    class="rounded-xl border border-slate-200 p-5 dark:border-slate-700 dark:bg-slate-800">
                    <h2 class="font-semibold">{{ f . title }}</h2>
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ f . text }}</p>
                </article>
            </section>
        </main>

        <footer class="border-t border-slate-200 py-6 text-center text-sm text-slate-500 dark:border-slate-700">
            &copy; {{ new Date() . getFullYear() }} SEKOLAH
        </footer>
    </div>
</template>
