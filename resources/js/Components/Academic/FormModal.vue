<script setup>
import { onBeforeUnmount, onMounted } from 'vue';
import InputError from '@/Components/InputError.vue';

const props = defineProps({
    show: Boolean,
    title: String,
    submitLabel: String,
    form: { type: Object, required: true },
    fields: { type: Array, required: true }
});
const emit = defineEmits(['close', 'submit']);
const input = 'w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-900 dark:text-white';

const close = () => {
    if (!props.form.processing) emit('close');
};
const onKey = event => {
    if (props.show && event.key === 'Escape') close();
};

onMounted(() => window.addEventListener('keydown', onKey));
onBeforeUnmount(() => window.removeEventListener('keydown', onKey));
</script>

<template>
    <Teleport to="body">
        <div v-if="show" class="fixed inset-0 z-[9999] flex overflow-y-auto bg-slate-950/50 p-4 backdrop-blur-sm" @click.self="close">
            <form class="m-auto w-full max-w-lg space-y-5 rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-800" @submit.prevent="emit('submit')">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">{{ title }}</h3>
                <div v-for="f in fields" :key="f.key">
                    <label :for="f.key" class="mb-2 block text-sm font-semibold text-gray-700 dark:text-gray-200">{{ f.label }}</label>
                    <select v-if="f.type === 'select'" :id="f.key" v-model="form[f.key]" :class="input" :required="f.required !== false">
                        <option value="" disabled>{{ f.placeholder }}</option>
                        <option v-for="o in f.options" :key="o.value" :value="o.value">{{ o.label }}</option>
                    </select>
                    <textarea v-else-if="f.type === 'textarea'" :id="f.key" v-model="form[f.key]" rows="3" :placeholder="f.placeholder" :class="input" :required="f.required !== false" />
                    <input v-else-if="f.type === 'file'" :id="f.key" type="file" class="text-sm text-gray-600 dark:text-gray-300" @change="form[f.key] = $event.target.files[0]" />
                    <input v-else-if="f.type === 'checkbox'" :id="f.key" v-model="form[f.key]" type="checkbox" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500" />
                    <input v-else :id="f.key" v-model="form[f.key]" :type="f.type || 'text'" :placeholder="f.placeholder" :class="input" :required="f.required !== false" />
                    <InputError :message="form.errors[f.key]" class="mt-1" />
                </div>
                <InputError v-for="(message, key) in form.errors" v-show="!fields.some(f => f.key === key)" :key="key" :message="message" />
                <div class="flex justify-end gap-3 border-t border-gray-100 pt-5 dark:border-gray-700">
                    <button type="button" class="rounded-xl border border-gray-200 px-5 py-3 text-sm font-semibold text-gray-600 dark:border-gray-600 dark:text-gray-300" :disabled="form.processing" @click="close">
                        Batal
                    </button>
                    <button type="submit" class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : submitLabel }}
                    </button>
                </div>
            </form>
        </div>
    </Teleport>
</template>