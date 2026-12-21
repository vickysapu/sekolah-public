<script setup>
defineProps({
    message: { type: String },
});
</script>

<template>
    <Transition
        enter-active-class="transition duration-300 ease-out motion-reduce:transition-none"
        enter-from-class="-translate-y-2 opacity-0"
        leave-active-class="transition duration-150 motion-reduce:transition-none"
        leave-to-class="opacity-0"
    >
        <div v-show="message" role="alert">
            <p class="text-sm font-medium text-red-600 dark:text-red-400">{{ message }}</p>
        </div>
    </Transition>
</template>