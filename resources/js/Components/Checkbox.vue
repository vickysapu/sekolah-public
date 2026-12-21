<script setup>
import { computed } from 'vue';

const emit = defineEmits(['update:checked']);

const props = defineProps({
    checked: { type: [Array, Boolean], required: true },
    value: { default: null },
});

const proxyChecked = computed({
    get: () => props.checked,
    set: (val) => emit('update:checked', val),
});
</script>

<template>
    <input
        type="checkbox"
        :value="value"
        v-model="proxyChecked"
        class="cursor-pointer rounded border-gray-300 text-indigo-600 shadow-sm transition duration-200 checked:scale-110 hover:border-indigo-400 focus:ring-indigo-500 active:scale-90 motion-reduce:transform-none motion-reduce:transition-none dark:border-slate-600 dark:bg-slate-700 dark:checked:bg-indigo-600"
    />
</template>