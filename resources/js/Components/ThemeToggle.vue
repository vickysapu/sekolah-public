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
        class="group inline-flex items-center gap-2 rounded-full border border-slate-300 px-3 py-1.5 text-sm text-slate-700 transition hover:border-indigo-400 hover:bg-indigo-50 active:scale-95 motion-reduce:transition-none dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800"
    >
        <span aria-hidden="true" class="inline-block transition-transform duration-500 group-hover:rotate-45 motion-reduce:transition-none" :class="theme === 'dark' ? 'text-amber-300' : 'rotate-[360deg] text-indigo-600'">
            {{ theme === 'dark' ? '☀' : '☾' }}
        </span>
        {{ theme === 'dark' ? 'Terang' : 'Gelap' }}
    </button>
</template>