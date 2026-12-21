<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const user = computed(() => usePage().props.auth.user);

const initials = computed(() =>
    (user.value.name || '?')
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((word) => word[0])
        .join('')
        .toUpperCase(),
);

const sections = [
    { id: 'informasi', label: 'Informasi profil', icon: 'M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0zM4 21a8 8 0 0 1 16 0' },
    { id: 'password', label: 'Ubah password', icon: 'M6 11h12v10H6zM8 11V7a4 4 0 0 1 8 0v4' },
    { id: 'hapus-akun', label: 'Hapus akun', icon: 'M4 7h16M9 7V4h6v3M6 7l1 14h10l1-14' },
];

const bubbles = [
    { size: 90, left: 48, top: -20, time: 9 },
    { size: 40, left: 62, top: 55, time: 7 },
    { size: 140, left: 78, top: 20, time: 12 },
    { size: 24, left: 92, top: 15, time: 6 },
    { size: 60, left: 33, top: 70, time: 10 },
];

// Menandai menu sesuai bagian yang sedang dilihat
const active = ref(sections[0].id);

const onScroll = () => {
    const atBottom = window.innerHeight + window.scrollY >= document.body.scrollHeight - 4;
    const passed = sections.filter((s) => document.getElementById(s.id)?.getBoundingClientRect().top <= 160);
    active.value = (atBottom ? sections.at(-1) : passed.at(-1) ?? sections[0]).id;
};

const goTo = (id) => {
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.getElementById(id).scrollIntoView({ behavior: reduce ? 'auto' : 'smooth' });
    active.value = id;
};

onMounted(() => window.addEventListener('scroll', onScroll, { passive: true }));
onBeforeUnmount(() => window.removeEventListener('scroll', onScroll));
</script>

<template>
    <Head title="Profil" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Profil</h2>
        </template>

        <div class="py-6 sm:py-10">
            <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
                <!-- Kartu identitas -->
                <section class="rise relative flex items-center gap-4 overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-600 via-indigo-500 to-blue-500 p-6 text-white shadow-xl shadow-indigo-600/20 sm:gap-6 sm:p-10">
                    <span
                        v-for="(b, i) in bubbles"
                        :key="i"
                        aria-hidden="true"
                        class="bubble"
                        :style="{ width: `${b.size}px`, height: `${b.size}px`, left: `${b.left}%`, top: `${b.top}%`, animationDuration: `${b.time}s` }"
                    />
                    <div
                        aria-hidden="true"
                        class="avatar relative flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-white text-xl font-extrabold text-indigo-800 sm:h-20 sm:w-20 sm:text-2xl"
                    >
                        {{ initials }}
                    </div>
                    <div class="relative min-w-0">
                        <p class="truncate text-lg font-bold sm:text-2xl">{{ user.name }}</p>
                        <p v-if="user.email" class="truncate text-sm text-indigo-100">{{ user.email }}</p>
                    </div>
                </section>

                <div class="lg:grid lg:grid-cols-[13rem_minmax(0,1fr)] lg:items-start lg:gap-8">
                    <!-- Navigasi bagian (desktop) -->
                    <nav aria-label="Bagian profil" class="rise sticky top-6 hidden space-y-1 lg:block" style="animation-delay: 0.1s">
                        <a
                            v-for="item in sections"
                            :key="item.id"
                            :href="`#${item.id}`"
                            :aria-current="active === item.id ? 'true' : undefined"
                            class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition-all duration-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600"
                            :class="active === item.id ? 'translate-x-1 bg-indigo-700 text-white shadow-md shadow-indigo-700/30' : 'text-slate-600 dark:text-slate-300 hover:translate-x-1 hover:bg-indigo-50 dark:hover:bg-slate-800 hover:text-indigo-800'"
                            @click.prevent="goTo(item.id)"
                        >
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5">
                                <path :d="item.icon" />
                            </svg>
                            {{ item.label }}
                        </a>
                    </nav>

                    <div class="space-y-6">
                        <div id="informasi" class="card rise group relative scroll-mt-6 rounded-2xl border p-5 transition duration-300 hover:-translate-y-0.5 hover:shadow-lg sm:p-8 border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 shadow-sm hover:border-indigo-300" style="animation-delay: 0.15s">
                            <span aria-hidden="true" class="absolute right-5 top-5 hidden h-12 w-12 items-center justify-center rounded-2xl transition duration-300 group-hover:rotate-6 group-hover:scale-110 sm:flex bg-indigo-50 text-indigo-700">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6">
                                    <path :d="sections[0].icon" />
                                </svg>
                            </span>
                            <UpdateProfileInformationForm
                                :must-verify-email="mustVerifyEmail"
                                :status="status"

                            />
                        </div>

                        <div id="password" class="card rise group relative scroll-mt-6 rounded-2xl border p-5 transition duration-300 hover:-translate-y-0.5 hover:shadow-lg sm:p-8 border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 shadow-sm hover:border-indigo-300" style="animation-delay: 0.25s">
                            <span aria-hidden="true" class="absolute right-5 top-5 hidden h-12 w-12 items-center justify-center rounded-2xl transition duration-300 group-hover:rotate-6 group-hover:scale-110 sm:flex bg-indigo-50 text-indigo-700">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6">
                                    <path :d="sections[1].icon" />
                                </svg>
                            </span>
                            <UpdatePasswordForm />
                        </div>

                        <div id="hapus-akun" class="card rise group relative scroll-mt-6 rounded-2xl border p-5 transition duration-300 hover:-translate-y-0.5 hover:shadow-lg sm:p-8 border-red-200 dark:border-red-900 bg-red-50/60 dark:bg-red-950/30 hover:border-red-300" style="animation-delay: 0.35s">
                            <span aria-hidden="true" class="absolute right-5 top-5 hidden h-12 w-12 items-center justify-center rounded-2xl transition duration-300 group-hover:rotate-6 group-hover:scale-110 sm:flex bg-red-100 text-red-600">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6">
                                    <path :d="sections[2].icon" />
                                </svg>
                            </span>
                            <DeleteUserForm />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.rise {
    animation: rise 0.6s ease-out backwards;
}

.bubble {
    position: absolute;
    border-radius: 9999px;
    background: rgb(255 255 255 / 0.12);
    animation: float ease-in-out infinite alternate;
}

.avatar::after {
    content: '';
    position: absolute;
    inset: -6px;
    border-radius: 9999px;
    border: 2px solid rgb(255 255 255 / 0.6);
    animation: pulse-ring 2.4s ease-out infinite;
}

.card :deep(input) {
    transition: box-shadow 0.25s, border-color 0.25s;
}

.card :deep(input:focus) {
    border-color: #6366f1;
    --tw-ring-color: #6366f1;
    box-shadow: 0 0 0 4px rgb(99 102 241 / 0.2);
}

.card :deep(button) {
    transition: transform 0.2s, box-shadow 0.2s;
}

.card :deep(button:hover:not(:disabled)) {
    transform: translateY(-2px);
    box-shadow: 0 8px 16px rgb(15 23 42 / 0.18);
}

.card :deep(form button) {
    background-color: #4f46e5;
}

.card :deep(form button:hover:not(:disabled)) {
    background-color: #4338ca;
}

@keyframes rise {
    from {
        opacity: 0;
        transform: translateY(24px);
    }
}

@keyframes float {
    to {
        transform: translate(-16px, 20px) scale(1.12);
    }
}

@keyframes pulse-ring {
    to {
        opacity: 0;
        transform: scale(1.3);
    }
}

@media (prefers-reduced-motion: reduce) {
    .rise,
    .bubble,
    .avatar::after {
        animation: none;
    }

    .avatar::after {
        display: none;
    }

    .card,
    .card :deep(button) {
        transition: none;
    }
}
</style>