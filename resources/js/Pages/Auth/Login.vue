<script setup>
    import {
        ref
    } from 'vue';
    import Checkbox from '@/Components/Checkbox.vue';
    import InputError from '@/Components/InputError.vue';
    import {
        Head,
        Link,
        useForm
    } from '@inertiajs/vue3';

    defineProps({
        canResetPassword: Boolean,
        status: String
    });

    const form = useForm({
        login: '',
        password: '',
        remember: false
    });
    const showPassword = ref(false);
    const mascotOk = ref(true);
    const oops = ref(false);

    const bubbles = [{
            s: 14,
            l: 8,
            d: 9,
            delay: 0
        },
        {
            s: 26,
            l: 22,
            d: 12,
            delay: 2
        },
        {
            s: 10,
            l: 38,
            d: 8,
            delay: 4
        },
        {
            s: 34,
            l: 55,
            d: 14,
            delay: 1
        },
        {
            s: 18,
            l: 70,
            d: 10,
            delay: 5
        },
        {
            s: 12,
            l: 82,
            d: 8,
            delay: 3
        },
        {
            s: 28,
            l: 92,
            d: 13,
            delay: 6
        },
    ];

    const triggerOops = () => {
        oops.value = false;
        requestAnimationFrame(() => {
            oops.value = true;
            setTimeout(() => (oops.value = false), 800);
        });
    };

    const submit = () => {
        form.post(route('login'), {
            onError: triggerOops,
            onFinish: () => form.reset('password'),
        });
    };

    const input =
        'block w-full rounded-lg border-0 bg-slate-100 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:ring-2 focus:ring-indigo-500 dark:bg-slate-700 dark:text-slate-100 dark:placeholder-slate-400 dark:focus:bg-slate-600';
</script>

<template>

    <Head title="Masuk" />

    <div
        class="min-h-screen bg-gradient-to-br from-indigo-100 via-violet-100 to-rose-100 p-0 sm:p-6 lg:p-8 dark:from-slate-950 dark:via-slate-900 dark:to-slate-950">
        <div class="mx-auto flex min-h-screen max-w-5xl flex-col overflow-hidden bg-indigo-600 sm:min-h-[36rem] sm:rounded-3xl sm:bg-white sm:shadow-2xl lg:min-h-[34rem] lg:flex-row dark:sm:bg-slate-800"
            :class="{ 'shake-x': oops }">

            <aside
                class="relative order-1 h-56 overflow-hidden bg-gradient-to-br from-indigo-600 via-indigo-500 to-blue-500 sm:h-72 lg:order-2 lg:h-auto lg:w-1/2 lg:bg-none">
                <img v-if="mascotOk" src="/asstes_img/maskot_login.png" alt="Maskot SEKOLAH" loading="lazy"
                    class="absolute inset-0 h-full w-full object-cover lg:hidden" @error="mascotOk = false" />

                <div class="absolute left-0 top-1/2 hidden aspect-square h-[135%] -translate-y-1/2 overflow-hidden rounded-full bg-gradient-to-br from-indigo-600 via-indigo-500 to-blue-500 lg:block"
                    aria-hidden="true">
                    <img v-if="mascotOk" src="/asstes_img/maskot_login.png" alt=""
                        class="h-full w-full object-cover" :class="oops ? 'mascot-oops' : 'mascot-float'"
                        @error="mascotOk = false" />
                    <span v-for="(b, i) in bubbles" :key="'d' + i" class="bubble"
                        :style="{ width: b.s + 'px', height: b.s + 'px', left: b.l + '%', '--d': b.d + 's', '--delay': b.delay +
                                's' }"></span>
                </div>

                <div class="absolute inset-0 overflow-hidden lg:hidden" aria-hidden="true">
                    <span v-for="(b, i) in bubbles" :key="'m' + i" class="bubble"
                        :style="{ width: b.s + 'px', height: b.s + 'px', left: b.l + '%', '--d': b.d + 's', '--delay': b.delay +
                                's' }"></span>
                </div>

                <span v-if="!mascotOk"
                    class="absolute inset-0 flex items-center justify-center text-3xl font-extrabold text-white lg:text-5xl">SEKOLAH</span>
            </aside>

            <main
                class="relative order-2 -mt-6 flex flex-1 items-center justify-center rounded-t-3xl bg-white px-6 pb-10 pt-8 sm:mt-0 sm:rounded-none lg:order-1 lg:px-12 dark:bg-slate-800">
                <div class="w-full max-w-sm">
                    <h1 class="text-center text-xl font-bold text-slate-900 dark:text-white">Masuk ke Akun Anda</h1>

                    <div v-if="status" class="mt-4 text-center text-sm font-medium text-green-600">{{ status }}
                    </div>

                    <div v-if="form.hasErrors" :key="form.errors.login + form.errors.password" role="alert"
                        class="alert-pop mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-300">
                        Oops, login belum berhasil. Periksa kembali data Anda lalu coba lagi.
                    </div>

                    <form @submit.prevent="submit" class="mt-6 space-y-5">
                        <div>
                            <label for="login"
                                class="mb-1.5 block text-xs font-bold text-slate-800 dark:text-slate-200">Email,
                                username, atau NIS</label>
                            <input id="login" v-model="form.login" type="text" required autofocus
                                autocomplete="username" placeholder="Masukkan email, username, atau NIS"
                                :class="input" />
                            <InputError class="mt-2" :message="form.errors.login" />
                        </div>

                        <div>
                            <div class="mb-1.5 flex items-center justify-between">
                                <label for="password"
                                    class="text-xs font-bold text-slate-800 dark:text-slate-200">Password</label>
                                <Link v-if="canResetPassword" :href="route('password.request')"
                                    class="text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-400">
                                Lupa password?
                                </Link>
                            </div>
                            <div class="relative">
                                <input id="password" v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'" required autocomplete="current-password"
                                    placeholder="Masukkan password" :class="[input, 'pe-12']" />
                                <button type="button" @click="showPassword = !showPassword"
                                    :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                                    :aria-pressed="showPassword"
                                    class="absolute inset-y-0 end-0 flex items-center px-3 text-slate-400 hover:text-slate-700 dark:hover:text-slate-200">
                                    <svg v-if="!showPassword" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                                        fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                    <svg v-else xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M3 3l18 18M10.6 6.2A9.8 9.8 0 0 1 12 6c6.4 0 10 6 10 6a17 17 0 0 1-3.2 3.9M6.6 6.7C3.7 8.4 2 12 2 12s3.6 7 10 7c1.6 0 3-.4 4.3-1" />
                                    </svg>
                                </button>
                            </div>
                            <InputError class="mt-2" :message="form.errors.password" />
                        </div>

                        <label class="flex items-center">
                            <Checkbox name="remember" v-model:checked="form.remember" />
                            <span class="ms-2 text-xs font-medium text-slate-700 dark:text-slate-300">Ingat saya</span>
                        </label>

                        <button type="submit" :disabled="form.processing"
                            class="w-full rounded-lg bg-indigo-600 py-3 text-xs font-bold uppercase tracking-widest text-white shadow-md shadow-indigo-600/30 transition hover:bg-indigo-700 active:scale-[0.98] disabled:opacity-60 motion-reduce:transition-none motion-reduce:active:scale-100">
                            {{ form . processing ? 'Memproses...' : 'Masuk' }}
                        </button>
                    </form>

                    <p class="mt-6 text-xs font-medium text-slate-700 dark:text-slate-300">
                        Sekolah belum terdaftar?
                        <Link :href="route('school.register')"
                            class="font-bold text-indigo-600 hover:underline dark:text-indigo-400">
                        Daftarkan sekolah
                        </Link>
                    </p>
                    <p class="mt-2 text-xs text-slate-500">Akun guru, murid, dan orang tua dibuat oleh admin sekolah.
                    </p>
                </div>
            </main>
        </div>
    </div>
</template>
