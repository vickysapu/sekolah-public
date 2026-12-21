<script setup>
import { Link } from '@inertiajs/vue3';
import ThemeToggle from '@/Components/ThemeToggle.vue';
</script>

<template>
    <div class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-gradient-to-br from-indigo-100 via-violet-100 to-rose-100 px-4 py-10 dark:from-slate-950 dark:via-slate-900 dark:to-slate-950">
        <span aria-hidden="true" class="blob -left-20 -top-20 h-72 w-72" />
        <span aria-hidden="true" class="blob -bottom-24 -right-16 h-96 w-96" style="animation-delay: -5s" />

        <div class="absolute right-4 top-4 z-10">
            <ThemeToggle />
        </div>

        <Link href="/" class="rise relative rounded-md text-2xl font-extrabold tracking-tight text-indigo-700 dark:text-indigo-300">
            SEKOLAH
        </Link>

        <main class="guest-card rise relative mt-6 w-full max-w-md rounded-3xl border border-white bg-white px-6 py-8 shadow-2xl shadow-indigo-900/10 dark:border-slate-700 dark:bg-slate-800" style="animation-delay: 0.1s">
            <slot />
        </main>
    </div>
</template>

<style scoped>
.rise {
    animation: rise 0.5s ease-out backwards;
}

.blob {
    position: absolute;
    border-radius: 9999px;
    background: rgb(99 102 241 / 0.15);
    animation: float 10s ease-in-out infinite alternate;
}

@keyframes float {
    to {
        transform: translate(30px, 30px) scale(1.15);
    }
}

@keyframes rise {
    from {
        opacity: 0;
        transform: translateY(16px);
    }
}

@media (prefers-reduced-motion: reduce) {
    .rise,
    .blob {
        animation: none;
    }
}
</style>