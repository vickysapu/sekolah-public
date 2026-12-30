<script setup>
    import { computed, ref } from 'vue';
    import { router, useForm, usePage } from '@inertiajs/vue3';
    import AcademicPage from '@/Components/AcademicPage.vue';
    import InputError from '@/Components/InputError.vue';

    const props = defineProps({
        terms: {
            type: Array,
            default: () => []
        }
    });

    const page = usePage();

    const modal = ref(null);
    const selectedTerm = ref(null);
    const actionProcessing = ref(false);

    const statusLabel = {
        planned: 'Direncanakan',
        active: 'Sedang Aktif',
        closed: 'Ditutup'
    };

    const statusStyle = {
        planned: 'bg-amber-50 text-amber-700 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/20',
        active: 'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20',
        closed: 'bg-slate-100 text-slate-500 ring-slate-200 dark:bg-slate-700 dark:text-slate-300 dark:ring-slate-600'
    };

    const termForm = useForm({
        year_name: '',
        semester: 1,
        starts_on: '',
        ends_on: ''
    });

    const activeCount = computed(() =>
        props.terms.filter(t => t.status === 'active').length
    );

    const plannedCount = computed(() =>
        props.terms.filter(t => t.status === 'planned').length
    );

    const closedCount = computed(() =>
        props.terms.filter(t => t.status === 'closed').length
    );

    const statusError = computed(() => page.props.errors?.status);

    const openCreateModal = () => {
        termForm.reset();
        termForm.clearErrors();
        termForm.semester = 1;
        modal.value = 'create';
    };

    const openActionModal = (type, term) => {
        selectedTerm.value = term;
        modal.value = type;
    };

    const closeModal = () => {
        if (termForm.processing || actionProcessing.value) return;

        modal.value = null;
        selectedTerm.value = null;
        termForm.clearErrors();
    };

    const saveTerm = () => {
        termForm.post(route('school.academic.terms.store'), {
            preserveScroll: true,
            onSuccess: () => {
                termForm.reset();
                modal.value = null;
            }
        });
    };

    const confirmAction = () => {
        if (!selectedTerm.value || actionProcessing.value) return;

        const action = modal.value === 'activate' ?
            'school.academic.terms.activate' :
            'school.academic.terms.close';

        actionProcessing.value = true;

        router.post(route(action, selectedTerm.value.id), {}, {
            preserveScroll: true,
            onSuccess: () => {
                modal.value = null;
                selectedTerm.value = null;
            },
            onFinish: () => {
                actionProcessing.value = false;
            }
        });
    };

    const formatDate = (date) => {
        if (!date) return '-';

        return new Date(`${date}T00:00:00`).toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric'
        });
    };
</script>

<template>
    <AcademicPage title="Tahun Ajaran dan Semester">
        <div class="space-y-6">
            <section
                class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900">
                <div
                    class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 px-5 py-5 dark:border-slate-800 sm:px-6">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 dark:text-white">
                            Daftar Semester
                        </h3>
                        <p class="mt-1 text-xs text-slate-400">
                            Informasi seluruh periode akademik sekolah.
                        </p>
                    </div>

                    <button type="button" @click="openCreateModal"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-bold text-white shadow-lg shadow-blue-100 transition hover:-translate-y-0.5 hover:bg-blue-700 dark:shadow-none">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                        </svg>
                        Tambah Periode
                    </button>
                </div>

                <div class="flex justify-end px-5 pt-4 sm:px-6">
                    <span
                        class="rounded-full bg-blue-50 px-3 py-1.5 text-xs font-bold text-blue-700 dark:bg-blue-500/10 dark:text-blue-300">
                        {{ terms . length }} Periode
                    </span>
                </div>

                <div v-if="terms.length" class="divide-y divide-slate-100 dark:divide-slate-800">
                    <div v-for="t in terms" :key="t.id"
                        class="flex flex-col gap-4 px-5 py-5 transition hover:bg-slate-50/70 sm:flex-row sm:items-center sm:justify-between sm:px-6 dark:hover:bg-slate-800/30">
                        <div class="flex min-w-0 items-start gap-4">
                            <div
                                class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-xl bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-300">
                                <span class="text-[10px] font-bold uppercase">Smt</span>
                                <span class="text-lg font-extrabold leading-5">
                                    {{ t . semester }}
                                </span>
                            </div>

                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h4 class="text-sm font-bold text-slate-800 dark:text-white">
                                        Tahun Ajaran {{ t . year_name }}
                                    </h4>

                                    <span class="rounded-full px-2.5 py-1 text-[10px] font-bold ring-1 ring-inset"
                                        :class="statusStyle[t.status]">
                                        {{ statusLabel[t . status] || t . status }}
                                    </span>
                                </div>

                                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-400">
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.8"
                                            viewBox="0 0 24 24">
                                            <rect x="3" y="4" width="18" height="17" rx="2" />
                                            <path stroke-linecap="round" d="M16 2v4M8 2v4M3 10h18" />
                                        </svg>
                                        {{ formatDate(t . starts_on) }}
                                    </span>
                                    <span class="text-slate-300">—</span>
                                    <span>{{ formatDate(t . ends_on) }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-2 sm:justify-end">
                            <button v-if="t.status === 'planned'" type="button" @click="openActionModal('activate', t)"
                                class="inline-flex items-center gap-2 rounded-xl bg-blue-50 px-4 py-2.5 text-xs font-bold text-blue-700 transition hover:bg-blue-100 dark:bg-blue-500/10 dark:text-blue-300 dark:hover:bg-blue-500/20">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" />
                                </svg>
                                Aktifkan
                            </button>

                            <button v-if="t.status === 'active'" type="button" @click="openActionModal('close', t)"
                                class="inline-flex items-center gap-2 rounded-xl bg-red-50 px-4 py-2.5 text-xs font-bold text-red-600 transition hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400 dark:hover:bg-red-500/20">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" d="M6 6l12 12M18 6 6 18" />
                                </svg>
                                Tutup Semester
                            </button>
                        </div>
                    </div>
                </div>

                <div v-else class="px-6 py-16 text-center">
                    <div
                        class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-blue-50 text-blue-500 dark:bg-blue-500/10 dark:text-blue-400">
                        <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.5"
                            viewBox="0 0 24 24">
                            <rect x="3" y="4" width="18" height="17" rx="2" />
                            <path stroke-linecap="round" d="M16 2v4M8 2v4M3 10h18" />
                        </svg>
                    </div>

                    <h4 class="mt-4 text-sm font-bold text-slate-800 dark:text-white">
                        Belum ada semester
                    </h4>

                    <p class="mx-auto mt-2 max-w-xs text-xs leading-relaxed text-slate-400">
                        Periode akademik belum tersedia. Tambahkan tahun ajaran dan semester melalui tombol Tambah
                        Periode.
                    </p>
                </div>
            </section>
        </div>

        <Teleport to="body">
            <Transition enter-active-class="duration-200 ease-out" enter-from-class="opacity-0"
                enter-to-class="opacity-100" leave-active-class="duration-150 ease-in" leave-from-class="opacity-100"
                leave-to-class="opacity-0">
                <div v-if="modal"
                    class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4 backdrop-blur-sm"
                    @click.self="closeModal" @keydown.esc="closeModal">
                    <Transition appear enter-active-class="duration-200 ease-out"
                        enter-from-class="translate-y-3 scale-95 opacity-0"
                        enter-to-class="translate-y-0 scale-100 opacity-100">
                        <div
                            class="my-auto w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                            <template v-if="modal === 'create'">
                                <div
                                    class="flex items-center justify-between border-b border-slate-100 px-6 py-5 dark:border-slate-800">
                                    <div>
                                        <h3 class="text-base font-bold text-slate-800 dark:text-white">
                                            Tambah Periode Akademik
                                        </h3>
                                        <p class="mt-1 text-xs text-slate-400">
                                            Lengkapi informasi tahun ajaran dan semester.
                                        </p>
                                    </div>

                                    <button type="button" @click="closeModal"
                                        class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-white">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" d="m6 6 12 12M18 6 6 18" />
                                        </svg>
                                    </button>
                                </div>

                                <form @submit.prevent="saveTerm" class="space-y-5 p-6">
                                    <div>
                                        <label for="year_name"
                                            class="mb-2 block text-xs font-bold text-slate-600 dark:text-slate-300">
                                            Tahun Ajaran
                                        </label>
                                        <input id="year_name" v-model="termForm.year_name" type="text"
                                            placeholder="Contoh: 2026/2027"
                                            class="w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm transition focus:border-blue-500 focus:bg-white focus:ring-blue-500 dark:border-slate-700 dark:bg-slate-800 dark:focus:bg-slate-900" />
                                        <InputError :message="termForm.errors.year_name" />
                                    </div>

                                    <div>
                                        <label for="semester"
                                            class="mb-2 block text-xs font-bold text-slate-600 dark:text-slate-300">
                                            Semester
                                        </label>
                                        <select id="semester" v-model="termForm.semester"
                                            class="w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm transition focus:border-blue-500 focus:bg-white focus:ring-blue-500 dark:border-slate-700 dark:bg-slate-800">
                                            <option :value="1">Semester 1</option>
                                            <option :value="2">Semester 2</option>
                                        </select>
                                        <InputError :message="termForm.errors.semester" />
                                    </div>

                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <div>
                                            <label for="starts_on"
                                                class="mb-2 block text-xs font-bold text-slate-600 dark:text-slate-300">
                                                Tanggal Mulai
                                            </label>
                                            <input id="starts_on" v-model="termForm.starts_on" type="date"
                                                class="w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm transition focus:border-blue-500 focus:bg-white focus:ring-blue-500 dark:border-slate-700 dark:bg-slate-800" />
                                            <InputError :message="termForm.errors.starts_on" />
                                        </div>

                                        <div>
                                            <label for="ends_on"
                                                class="mb-2 block text-xs font-bold text-slate-600 dark:text-slate-300">
                                                Tanggal Selesai
                                            </label>
                                            <input id="ends_on" v-model="termForm.ends_on" type="date"
                                                class="w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm transition focus:border-blue-500 focus:bg-white focus:ring-blue-500 dark:border-slate-700 dark:bg-slate-800" />
                                            <InputError :message="termForm.errors.ends_on" />
                                        </div>
                                    </div>

                                    <InputError :message="statusError" />

                                    <div
                                        class="flex justify-end gap-3 border-t border-slate-100 pt-5 dark:border-slate-800">
                                        <button type="button" @click="closeModal"
                                            class="rounded-xl border border-slate-200 px-5 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                                            Batal
                                        </button>

                                        <button type="submit" :disabled="termForm.processing"
                                            class="rounded-xl bg-blue-600 px-5 py-2.5 text-xs font-bold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                                            {{ termForm . processing ? 'Menyimpan...' : 'Simpan Periode' }}
                                        </button>
                                    </div>
                                </form>
                            </template>

                            <template v-else>
                                <div class="p-6">
                                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl"
                                        :class="modal === 'activate'
                                            ?
                                            'bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400' :
                                            'bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400'">
                                        <svg v-if="modal === 'activate'" class="h-7 w-7" fill="none"
                                            stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" />
                                        </svg>
                                        <svg v-else class="h-7 w-7" fill="none" stroke="currentColor"
                                            stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" d="M6 6l12 12M18 6 6 18" />
                                        </svg>
                                    </div>

                                    <div class="mt-4 text-center">
                                        <h3 class="text-base font-bold text-slate-800 dark:text-white">
                                            {{ modal === 'activate' ? 'Aktifkan Semester?' : 'Tutup Semester?' }}
                                        </h3>

                                        <p class="mt-2 text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                                            {{ modal === 'activate'
                                                ? 'Apakah kamu yakin ingin mengaktifkan periode akademik ini?'
                                                : 'Apakah kamu yakin ingin menutup periode akademik ini?' }}
                                        </p>

                                        <div v-if="selectedTerm"
                                            class="mt-4 rounded-xl bg-slate-50 p-4 text-left dark:bg-slate-800">
                                            <p class="text-xs font-semibold text-slate-400">
                                                Periode yang dipilih
                                            </p>
                                            <p class="mt-1 text-sm font-bold text-slate-800 dark:text-white">
                                                Tahun Ajaran {{ selectedTerm . year_name }}
                                            </p>
                                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                                Semester {{ selectedTerm . semester }}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="mt-6 flex justify-center gap-3">
                                        <button type="button" @click="closeModal" :disabled="actionProcessing"
                                            class="rounded-xl border border-slate-200 px-5 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 disabled:opacity-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                                            Batal
                                        </button>

                                        <button type="button" @click="confirmAction" :disabled="actionProcessing"
                                            class="rounded-xl px-5 py-2.5 text-xs font-bold text-white transition disabled:cursor-not-allowed disabled:opacity-50"
                                            :class="modal === 'activate'
                                                ?
                                                'bg-blue-600 hover:bg-blue-700' :
                                                'bg-red-600 hover:bg-red-700'">
                                            {{ (actionProcessing ? 'Memproses...' : modal === 'activate') ? 'Ya, Aktifkan' : 'Ya, Tutup Semester' }}
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </Transition>
                </div>
            </Transition>
        </Teleport>
    </AcademicPage>
</template>
