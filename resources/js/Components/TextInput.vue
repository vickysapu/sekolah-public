<script setup>
import { onMounted, ref } from 'vue';

const model = defineModel({ type: String, required: true });

const input = ref(null);

onMounted(() => {
    if (input.value.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value.focus() });
</script>

<template>
    <input
        ref="input"
        v-model="model"
        class="rounded-lg border-slate-300 shadow-sm transition duration-200 hover:border-indigo-300 focus:border-indigo-500 focus:ring-indigo-500 motion-reduce:transition-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 dark:placeholder-slate-400"
    />
</template>