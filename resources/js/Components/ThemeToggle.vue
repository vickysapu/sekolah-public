<script setup>
import { onMounted } from 'vue';
import { useTheme } from '@/Composables/useTheme';

const { theme, init, toggle } = useTheme();
onMounted(init);
</script>

<template>
    <button
        type="button"
        @click="toggle"
        :aria-label="theme === 'dark' ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'"
        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-700 transition hover:bg-slate-100 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800"
    >
        {{ theme === 'dark' ? 'Terang' : 'Gelap' }}
    </button>
</template>