<script setup>
import { computed, onMounted, onUnmounted, watch } from 'vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    maxWidth: { type: String, default: '2xl' },
    closeable: { type: Boolean, default: true },
});

const emit = defineEmits(['close']);

watch(
    () => props.show,
    () => {
        document.body.style.overflow = props.show ? 'hidden' : null;
    },
);

const close = () => {
    if (props.closeable) emit('close');
};

const closeOnEscape = (e) => {
    if (e.key === 'Escape' && props.show) close();
};

onMounted(() => document.addEventListener('keydown', closeOnEscape));

onUnmounted(() => {
    document.removeEventListener('keydown', closeOnEscape);
    document.body.style.overflow = null;
});

const maxWidthClass = computed(
    () => ({ sm: 'sm:max-w-sm', md: 'sm:max-w-md', lg: 'sm:max-w-lg', xl: 'sm:max-w-xl', '2xl': 'sm:max-w-2xl' })[props.maxWidth],
);
</script>

<template>
    <Teleport to="body">
        <Transition leave-active-class="duration-200">
            <div v-show="show" class="fixed inset-0 z-50 flex overflow-y-auto px-4 py-6 sm:px-0" scroll-region>
                <Transition
                    enter-active-class="ease-out duration-300"
                    enter-from-class="opacity-0"
                    leave-active-class="ease-in duration-200"
                    leave-to-class="opacity-0"
                >
                    <div v-show="show" class="fixed inset-0 transition-all" @click="close">
                        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" />
                    </div>
                </Transition>

                <Transition
                    enter-active-class="duration-300 ease-[cubic-bezier(0.34,1.56,0.64,1)] motion-reduce:transition-none"
                    enter-from-class="translate-y-8 scale-90 opacity-0"
                    leave-active-class="duration-200 ease-in motion-reduce:transition-none"
                    leave-to-class="translate-y-4 scale-95 opacity-0"
                >
                    <div
                        v-show="show"
                        class="relative m-auto w-full transform overflow-hidden rounded-2xl bg-white shadow-2xl transition-all dark:bg-slate-800"
                        :class="maxWidthClass"
                    >
                        <slot v-if="show" />
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>