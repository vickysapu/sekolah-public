<script setup>
defineProps({ delay: { type: Number, default: 0 } });
</script>

<template>
    <div class="card rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800" :style="{ animationDelay: `${delay}s` }">
        <slot />
    </div>
</template>

<style scoped>
.card {
    animation: rise 0.5s ease-out backwards;
}

@keyframes rise {
    from {
        opacity: 0;
        transform: translateY(16px);
    }
}

@media (prefers-reduced-motion: reduce) {
    .card {
        animation: none;
    }
}
</style>