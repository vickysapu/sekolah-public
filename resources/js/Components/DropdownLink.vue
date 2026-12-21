<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    href: { type: String, required: true },
});
</script>

<template>
    <Link
        :href="href"
        class="block w-full border-s-2 border-transparent px-4 py-2 text-start text-sm leading-5 text-gray-700 transition-all duration-200 ease-out hover:border-indigo-500 hover:bg-indigo-50 hover:ps-5 hover:text-indigo-700 focus:border-indigo-500 focus:bg-indigo-50 focus:outline-none motion-reduce:transition-none dark:text-slate-200 dark:hover:bg-slate-700 dark:hover:text-white dark:focus:bg-slate-700"
    >
        <slot />
    </Link>
</template>