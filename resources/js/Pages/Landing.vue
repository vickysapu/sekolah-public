<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import ThemeToggle from '@/Components/ThemeToggle.vue';

defineProps({ canLogin: Boolean });

const mascotOk = ref(true);

const features = [
    { title: 'Perpustakaan Digital', text: 'Buku, PDF, dan materi pelajaran dalam satu tempat yang mudah dicari.' },
    { title: 'Belajar dan Ujian', text: 'Tugas, bank soal, dan ujian online dengan penilaian otomatis.' },
    { title: 'Manajemen Akademik', text: 'Kelas, absensi, nilai, dan raport digital yang rapi.' },
    { title: 'Pantauan Orang Tua', text: 'Orang tua melihat perkembangan anak kapan saja.' },
];
</script>

<template>
    <Head title="SEKOLAH - Platform Belajar Digital" />

    <div class="min-h-screen bg-white text-slate-800 dark:bg-slate-900 dark:text-slate-100">
        <header class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4">
            <span class="text-xl font-bold text-indigo-600 dark:text-indigo-400">SEKOLAH</span>
            <nav class="flex items-center gap-2 sm:gap-3">
                <Link :href="route('school.register')"
                    class="hidden rounded-lg border border-indigo-600 px-4 py-1.5 text-sm font-medium text-indigo-600 hover:bg-indigo-50 sm:inline-block dark:text-indigo-400 dark:hover:bg-slate-800">
                    Daftarkan Sekolah
                </Link>
                <ThemeToggle />
                <Link v-if="canLogin" :href="route('login')"
                    class="rounded-lg bg-indigo-600 px-4 py-1.5 text-sm font-medium text-white transition hover:bg-indigo-700 motion-reduce:transition-none">
                    Masuk
                </Link>
            </nav>
        </header>

        <main>
            <!-- Hero: ilustrasi di atas pada ponsel, di kanan pada desktop -->
            <section class="mx-auto grid max-w-6xl items-center gap-8 px-4 py-10 lg:grid-cols-2 lg:py-16">
                <div class="order-2 text-center lg:order-1 lg:text-left">
                    <h1 class="text-3xl font-bold tracking-tight sm:text-5xl">
                        Satu platform untuk sekolah, guru, murid, dan orang tua
                    </h1>
                    <p class="mt-4 max-w-xl text-slate-600 lg:max-w-lg dark:text-slate-300">
                        Kelola pembelajaran, ujian, nilai, dan raport secara digital, dengan data setiap sekolah
                        tersimpan terpisah dan aman.
                    </p>
                    <div class="mt-8 flex flex-wrap justify-center gap-3 lg:justify-start">
                        <Link :href="route('school.register')"
                            class="rounded-lg bg-indigo-600 px-6 py-3 font-medium text-white transition hover:bg-indigo-700 active:scale-[0.98] motion-reduce:transition-none motion-reduce:active:scale-100">
                            Daftarkan Sekolah
                        </Link>
                        <a href="#fitur"
                            class="rounded-lg border border-slate-300 px-6 py-3 font-medium hover:bg-slate-50 dark:border-slate-600 dark:hover:bg-slate-800">
                            Lihat Fitur
                        </a>
                    </div>
                </div>

                <div class="order-1 flex h-52 items-center justify-center overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-500 via-blue-500 to-sky-400 sm:h-72 lg:order-2 lg:h-96 lg:rounded-l-[6rem]">
                    <img v-if="mascotOk" src="/images/mascot.png" alt="Maskot SEKOLAH" loading="lazy"
                        class="max-h-full max-w-[70%] object-contain p-4" @error="mascotOk = false" />
                    <span v-else class="text-3xl font-bold tracking-wide text-white/90 lg:text-5xl">SEKOLAH</span>
                </div>
            </section>

            <section id="fitur" class="mx-auto grid max-w-6xl gap-4 px-4 pb-16 sm:grid-cols-2 lg:grid-cols-4">
                <article v-for="f in features" :key="f.title"
                    class="rounded-xl border border-slate-200 p-5 transition hover:-translate-y-0.5 hover:shadow-md motion-reduce:transition-none motion-reduce:hover:translate-y-0 dark:border-slate-700 dark:bg-slate-800">
                    <h2 class="font-semibold">{{ f.title }}</h2>
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ f.text }}</p>
                </article>
            </section>

            <section class="mx-auto mb-16 max-w-6xl px-4">
                <div class="rounded-2xl bg-indigo-50 px-6 py-8 text-center dark:bg-slate-800">
                    <h2 class="text-xl font-semibold">Siap memulai di sekolah Anda?</h2>
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                        Pendaftaran sekolah diverifikasi dulu oleh tim SEKOLAH. Akun guru, murid, dan orang tua
                        dibuat oleh admin sekolah.
                    </p>
                    <Link :href="route('school.register')"
                        class="mt-5 inline-block rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-medium text-white hover:bg-indigo-700">
                        Daftarkan Sekolah
                    </Link>
                </div>
            </section>
        </main>

        <footer class="border-t border-slate-200 py-6 text-center text-sm text-slate-500 dark:border-slate-700">
            &copy; {{ new Date().getFullYear() }} SEKOLAH
        </footer>
    </div>
</template>