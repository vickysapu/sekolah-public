<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    href: { type: String, required: true },
    active: { type: Boolean },
});

const classes = computed(() => [
    'block w-full border-l-4 py-2 pe-4 ps-3 text-start text-base font-medium transition-all duration-200 focus:outline-none motion-reduce:transition-none',
    props.active
        ? 'border-indigo-500 bg-indigo-50 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300'
        : 'border-transparent text-gray-600 hover:border-indigo-300 hover:bg-gray-50 hover:ps-5 focus:bg-gray-50 dark:text-slate-300 dark:hover:bg-slate-800 dark:focus:bg-slate-800',
]);
</script>

<template>
    <Link :href="href" :class="classes" :aria-current="active ? 'page' : undefined">
        <slot />
    </Link>
</template>