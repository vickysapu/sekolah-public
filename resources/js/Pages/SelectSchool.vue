<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, router } from '@inertiajs/vue3';

defineProps({ schools: Array });

const roles = { admin: 'Administrator', teacher: 'Guru', student: 'Murid', parent: 'Orang tua' };
const pick = (id) => router.post(route('school.select.store'), { school_id: id });
</script>

<template>
    <GuestLayout>
        <Head title="Pilih Sekolah" />
        <h1 class="mb-5 text-center text-xl font-bold text-slate-900 dark:text-white">Pilih sekolah</h1>
        <ul class="space-y-3">
            <li v-for="(s, i) in schools" :key="s.id" class="item" :style="{ animationDelay: `${0.15 + i * 0.08}s` }">
                <button type="button" @click="pick(s.id)"
                    class="group flex w-full items-center gap-3 rounded-2xl border border-slate-200 p-4 text-left transition hover:-translate-y-0.5 hover:border-indigo-400 hover:bg-indigo-50 hover:shadow-md dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700">
                    <span aria-hidden="true" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-600 to-blue-500 font-bold uppercase text-white">{{ s.name.charAt(0) }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-semibold">{{ s.name }}</span>
                        <span class="text-sm text-slate-500 dark:text-slate-400">{{ roles[s.role] }}</span>
                    </span>
                    <span aria-hidden="true" class="text-indigo-600 transition group-hover:translate-x-1 dark:text-indigo-300">&rarr;</span>
                </button>
            </li>
        </ul>
    </GuestLayout>
</template>

<style scoped>
.item {
    animation: rise 0.5s ease-out backwards;
}

@keyframes rise {
    from {
        opacity: 0;
        transform: translateY(12px);
    }
}

@media (prefers-reduced-motion: reduce) {
    .item {
        animation: none;
    }
}
</style>