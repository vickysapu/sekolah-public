<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ page: { type: Object, required: true } });

const button = 'rounded-full border border-slate-300 px-4 py-2 text-sm font-semibold text-indigo-600 transition hover:border-indigo-400 hover:bg-indigo-50 dark:border-slate-600 dark:text-indigo-300 dark:hover:bg-slate-800';
</script>

<template>
    <div class="flex justify-between gap-4">
        <Link v-if="page.prev_page_url" :href="page.prev_page_url" :class="button">&larr; Sebelumnya</Link>
        <Link v-if="page.next_page_url" :href="page.next_page_url" :class="[button, 'ms-auto']">Berikutnya &rarr;</Link>
    </div>
</template>