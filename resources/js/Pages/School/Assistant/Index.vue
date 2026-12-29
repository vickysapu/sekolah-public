<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';

defineProps({ disclaimer: String, logs: Array });

const form = useForm({ prompt: '' });
const ask = () => form.post(route('school.assistant.ask'), { preserveScroll: true, onSuccess: () => form.reset() });
const rate = (id, helpful) => router.post(route('school.assistant.feedback', id), { helpful }, { preserveScroll: true });
</script>

<template>
    <Head title="Asisten Belajar" />
    <AuthenticatedLayout>
        <div class="mx-auto max-w-3xl space-y-4 px-4 py-6 text-sm text-slate-800 dark:text-slate-200">
            <h1 class="text-xl font-semibold">Asisten belajar</h1>
            <p class="text-slate-500">{{ disclaimer }}</p>
            <form @submit.prevent="ask" class="space-y-2">
                <textarea v-model="form.prompt" required maxlength="500" aria-label="Pertanyaan" class="w-full rounded-lg border-slate-300 text-sm dark:border-slate-600 dark:bg-slate-900" />
                <InputError :message="form.errors.prompt" />
                <button :disabled="form.processing" class="rounded-lg bg-indigo-600 px-4 py-2 font-semibold text-white disabled:opacity-50">Cari materi</button>
            </form>
            <div v-for="l in logs" :key="l.id" class="space-y-1 border-t border-slate-200 pt-3 dark:border-slate-700">
                <p class="font-semibold">{{ l.prompt }}</p>
                <p>{{ l.response }}</p>
                <ul class="list-disc ps-5">
                    <li v-for="s in l.sources" :key="s.type + s.id">{{ s.type }}: {{ s.title }}</li>
                </ul>
                <div class="flex gap-3">
                    <button type="button" :class="{ 'font-bold': l.helpful === true }" @click="rate(l.id, true)">Membantu</button>
                    <button type="button" :class="{ 'font-bold': l.helpful === false }" @click="rate(l.id, false)">Tidak membantu</button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
