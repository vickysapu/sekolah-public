<script setup>
defineProps({ title: String, text: String });
</script>

<template>
    <div class="mb-6 text-center">
        <span aria-hidden="true" class="icon mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-600 to-blue-500 text-white shadow-lg shadow-indigo-600/30">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-7 w-7">
                <path d="M6 11h12v10H6zM8 11V7a4 4 0 0 1 8 0v4" />
            </svg>
        </span>
        <h1 class="mt-4 text-xl font-bold text-slate-900 dark:text-white">{{ title }}</h1>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ text }}</p>
    </div>
</template>

<style scoped>
.icon {
    animation: pop 0.6s 0.2s cubic-bezier(0.34, 1.56, 0.64, 1) backwards;
}

@keyframes pop {
    from {
        opacity: 0;
        transform: scale(0.4) rotate(-20deg);
    }
}

@media (prefers-reduced-motion: reduce) {
    .icon {
        animation: none;
    }
}
</style>