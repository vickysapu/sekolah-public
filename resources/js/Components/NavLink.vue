<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    href: { type: String, required: true },
    active: { type: Boolean },
});

const classes = computed(() => [
    'relative inline-flex items-center px-1 pt-1 text-sm font-medium leading-5 transition-colors duration-200 after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:rounded-full after:bg-indigo-500 after:transition-transform after:duration-300 focus:outline-none focus-visible:text-indigo-600 motion-reduce:after:transition-none',
    props.active
        ? 'text-indigo-700 after:scale-x-100 dark:text-indigo-300'
        : 'text-gray-500 after:scale-x-0 hover:text-indigo-600 hover:after:scale-x-100 focus-visible:after:scale-x-100 dark:text-slate-400 dark:hover:text-indigo-300',
]);
</script>

<template>
    <Link :href="href" :class="classes" :aria-current="active ? 'page' : undefined">
        <slot />
    </Link>
</template>