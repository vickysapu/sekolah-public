<script setup>
    import {
        computed,
        onMounted,
        ref,
        watch
    } from 'vue';
    import {
        router,
        useForm,
        usePage
    } from '@inertiajs/vue3';
    import AcademicPage from '@/Components/AcademicPage.vue';
    import InputError from '@/Components/InputError.vue';

    const props = defineProps({
        events: {
            type: Array,
            default: () => [],
        },
    });

    const page = usePage();

    const eventTypeLabel = {
        holiday: 'Hari Libur',
        exam: 'Ujian',
        activity: 'Kegiatan',
        academic: 'Akademik',
    };

    const eventForm = useForm({
        year_name: '',
        title: '',
        type: 'holiday',
        starts_on: '',
        ends_on: '',
        description: '',
    });

    const modal = ref(null);
    const selectedDay = ref(null);
    const eventToDelete = ref(null);

    const eventSearch = ref('');
    const eventPage = ref(1);
    const eventPerPage = ref(8);

    const currentDate = new Date();
    const calendarDate = ref(
        new Date(currentDate.getFullYear(), currentDate.getMonth(), 1)
    );

    const holidays = ref([]);
    const holidayCache = ref({});
    const holidayLoading = ref(false);
    const holidayError = ref('');

    const monthNames = [
        'Januari', 'Februari', 'Maret', 'April',
        'Mei', 'Juni', 'Juli', 'Agustus',
        'September', 'Oktober', 'November', 'Desember',
    ];

    const dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

    const selectedMonth = computed(() => calendarDate.value.getMonth());
    const selectedYear = computed(() => calendarDate.value.getFullYear());

    const monthTitle = computed(() =>
        `${monthNames[selectedMonth.value]} ${selectedYear.value}`
    );

    const fieldClass =
        'w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-800 transition placeholder:text-gray-400 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-blue-500 dark:focus:ring-blue-900/30';

    const buttonClass =
        'inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50';

    const dateKey = (date) => {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');

        return `${year}-${month}-${day}`;
    };

    const formatDate = (date) => {
        if (!date) return '-';

        return new Date(`${date}T00:00:00`).toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        });
    };

    const formatShortDate = (date) => {
        if (!date) return '-';

        return new Date(`${date}T00:00:00`).toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'short',
        });
    };

    const formatMonthDate = (date) => {
        if (!date) return '-';

        return new Date(`${date}T00:00:00`).toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'long',
        });
    };

    const eventTypeClass = (type) => ({
        holiday: 'bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-300',
        exam: 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300',
        activity: 'bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300',
        academic: 'bg-violet-50 text-violet-700 dark:bg-violet-900/30 dark:text-violet-300',
    } [type] || 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300');

    const holidayTypeClass = (type) =>
        type === 'leave' ?
        'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300' :
        'bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-300';

    const holidayTypeLabel = (type) =>
        type === 'leave' ? 'Cuti Bersama' : 'Libur Nasional';

    const loadHolidays = async (years) => {
        const uniqueYears = [...new Set(years)]
            .filter(year => year >= 2023 && year <= 2030);

        const missingYears = uniqueYears.filter(
            year => !Object.prototype.hasOwnProperty.call(holidayCache.value, year)
        );

        if (!missingYears.length) {
            holidays.value = Object.values(holidayCache.value).flat();
            return;
        }

        holidayLoading.value = true;
        holidayError.value = '';

        try {
            const results = await Promise.all(
                missingYears.map(async (year) => {
                    const response = await fetch(
                        `https://tanggalmerah.upset.dev/api/holidays?year=${year}`
                    );

                    if (!response.ok) {
                        throw new Error(`Gagal mengambil kalender tahun ${year}.`);
                    }

                    const result = await response.json();

                    if (!result.success || !Array.isArray(result.data)) {
                        throw new Error('Format data kalender tidak sesuai.');
                    }

                    return {
                        year,
                        data: result.data
                    };
                })
            );

            const updatedCache = {
                ...holidayCache.value
            };

            results.forEach(({
                year,
                data
            }) => {
                updatedCache[year] = data;
            });

            holidayCache.value = updatedCache;
            holidays.value = Object.values(updatedCache).flat();
        } catch (error) {
            holidayError.value =
                'Kalender hari libur tidak dapat dimuat. Silakan coba kembali.';
        } finally {
            holidayLoading.value = false;
        }
    };

    const retryHolidays = () => {
        const years = [selectedYear.value];

        if (selectedMonth.value === 11) {
            years.push(selectedYear.value + 1);
        }

        const updatedCache = {
            ...holidayCache.value
        };

        years.forEach(year => {
            delete updatedCache[year];
        });

        holidayCache.value = updatedCache;
        loadHolidays(years);
    };

    const visibleHolidays = computed(() =>
        holidays.value
        .filter(item => {
            if (!item.date) return false;

            const [year, month] = item.date.split('-').map(Number);

            return year === selectedYear.value &&
                month === selectedMonth.value + 1;
        })
        .sort((a, b) => a.date.localeCompare(b.date))
    );

    const monthStart = computed(() =>
        dateKey(new Date(selectedYear.value, selectedMonth.value, 1))
    );

    const monthEnd = computed(() =>
        dateKey(new Date(selectedYear.value, selectedMonth.value + 1, 0))
    );

    const monthEvents = computed(() => {
        const localEvents = props.events
            .filter(event =>
                event.starts_on <= monthEnd.value &&
                event.ends_on >= monthStart.value
            )
            .map(event => ({
                id: `event-${event.id}`,
                originalId: event.id,
                title: event.title,
                date: event.starts_on,
                starts_on: event.starts_on,
                ends_on: event.ends_on,
                description: event.description,
                type: event.type,
                year_name: event.year_name,
                source: 'event',
                locked: event.locked,
            }));

        const publicHolidays = visibleHolidays.value.map((holiday, index) => ({
            id: `holiday-${holiday.date}-${index}`,
            title: holiday.name,
            date: holiday.date,
            type: holiday.type,
            source: 'holiday',
            description: '',
            starts_on: holiday.date,
            ends_on: holiday.date,
        }));

        return [...localEvents, ...publicHolidays].sort((a, b) => {
            const dateComparison = a.date.localeCompare(b.date);

            if (dateComparison !== 0) return dateComparison;

            return a.title.localeCompare(b.title);
        });
    });

    const totalMonthEvents = computed(() => monthEvents.value.length);

    const calendarDays = computed(() => {
        const firstDay = new Date(
            selectedYear.value,
            selectedMonth.value,
            1
        );

        const startDate = new Date(
            selectedYear.value,
            selectedMonth.value,
            1 - firstDay.getDay()
        );

        return Array.from({
            length: 42
        }, (_, index) => {
            const date = new Date(startDate);
            date.setDate(startDate.getDate() + index);

            const key = dateKey(date);

            const localEvents = props.events.filter(event =>
                event.starts_on <= key && event.ends_on >= key
            );

            const publicHolidays = holidays.value.filter(
                item => item.date === key
            );

            return {
                key,
                date,
                day: date.getDate(),
                isCurrentMonth: date.getMonth() === selectedMonth.value,
                isToday: key === dateKey(currentDate),
                isWeekend: date.getDay() === 0 || date.getDay() === 6,
                events: localEvents,
                holidays: publicHolidays,
                total: localEvents.length + publicHolidays.length,
            };
        });
    });

    const selectedDayEvents = computed(() => {
        if (!selectedDay.value) return [];

        const key = selectedDay.value.key;

        const localEvents = props.events
            .filter(event =>
                event.starts_on <= key && event.ends_on >= key
            )
            .map(event => ({
                ...event,
                source: 'event',
            }));

        const publicHolidays = holidays.value
            .filter(item => item.date === key)
            .map((holiday, index) => ({
                id: `holiday-${holiday.date}-${index}`,
                title: holiday.name,
                date: holiday.date,
                type: holiday.type,
                description: '',
                source: 'holiday',
            }));

        return [...localEvents, ...publicHolidays];
    });

    const filteredMonthEvents = computed(() => {
        const keyword = eventSearch.value.trim().toLowerCase();

        if (!keyword) return monthEvents.value;

        return monthEvents.value.filter(event => [
            event.title,
            event.description,
            eventTypeLabel[event.type],
            event.source === 'holiday' ? holidayTypeLabel(event.type) : '',
        ].some(value => String(value ?? '').toLowerCase().includes(keyword)));
    });

    const eventTotalPages = computed(() =>
        Math.max(
            1,
            Math.ceil(filteredMonthEvents.value.length / eventPerPage.value)
        )
    );

    const paginatedMonthEvents = computed(() => {
        const start = (eventPage.value - 1) * eventPerPage.value;

        return filteredMonthEvents.value.slice(
            start,
            start + eventPerPage.value
        );
    });

    const eventStart = computed(() =>
        filteredMonthEvents.value.length ?
        (eventPage.value - 1) * eventPerPage.value + 1 :
        0
    );

    const eventEnd = computed(() =>
        Math.min(
            eventPage.value * eventPerPage.value,
            filteredMonthEvents.value.length
        )
    );

    const eventPages = computed(() =>
        Array.from({
                length: eventTotalPages.value
            },
            (_, index) => index + 1
        )
    );

    watch(eventSearch, () => {
        eventPage.value = 1;
    });

    watch(eventTotalPages, total => {
        if (eventPage.value > total) {
            eventPage.value = total;
        }
    });

    watch(
        () => eventForm.year_name,
        value => {
            const years = (value.match(/\d{4}/g) || []).map(Number);

            if (years.length) {
                loadHolidays(years);
            }
        }
    );

    const changeMonth = (amount) => {
        calendarDate.value = new Date(
            selectedYear.value,
            selectedMonth.value + amount,
            1
        );

        eventPage.value = 1;
        eventSearch.value = '';

        const years = [selectedYear.value];

        if (selectedMonth.value === 11) {
            years.push(selectedYear.value + 1);
        }

        loadHolidays(years);
    };

    const goToday = () => {
        calendarDate.value = new Date(
            currentDate.getFullYear(),
            currentDate.getMonth(),
            1
        );

        eventPage.value = 1;
        eventSearch.value = '';

        loadHolidays([currentDate.getFullYear()]);
    };

    const openCreateModal = () => {
        eventForm.reset();
        eventForm.clearErrors();
        eventForm.type = 'holiday';
        modal.value = 'create';
    };

    const closeModal = () => {
        if (eventForm.processing) return;

        modal.value = null;
        selectedDay.value = null;
        eventToDelete.value = null;
    };

    const saveEvent = () => {
        eventForm.post(route('school.academic.events.store'), {
            preserveScroll: true,
            onSuccess: () => {
                eventForm.reset();
                eventForm.clearErrors();
                modal.value = null;
            },
        });
    };

    const openDayDetail = (day) => {
        selectedDay.value = day;
        modal.value = 'detail';
    };

    const openDeleteModal = (event) => {
        if (event.locked || event.source !== 'event') return;

        eventToDelete.value = event;
        modal.value = 'delete';
    };

    const deleteEvent = () => {
        if (!eventToDelete.value) return;

        router.delete(
            route('school.academic.events.destroy', eventToDelete.value.id), {
                preserveScroll: true,
                onSuccess: () => {
                    modal.value = null;
                    eventToDelete.value = null;
                },
            }
        );
    };

    const closeDeleteModal = () => {
        if (modal.value === 'delete') {
            modal.value = null;
            eventToDelete.value = null;
        }
    };

    const isEventOnDay = (day) =>
        day.events.length > 0 || day.holidays.length > 0;

    onMounted(() => {
        loadHolidays([
            currentDate.getFullYear(),
            currentDate.getFullYear() + 1,
        ]);
    });
</script>

<template>
    <AcademicPage title="Kalender Akademik">
        <div class="space-y-6">
            <section class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_370px]">

                <div
                    class="min-w-0 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div
                        class="flex flex-wrap items-center justify-between gap-4 border-b border-gray-100 px-5 py-5 dark:border-gray-700 sm:px-6">
                        <button type="button" @click="openCreateModal"
                            class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-blue-700 shadow-sm transition hover:bg-blue-50">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                            </svg>
                            Tambah Agenda
                        </button>
                        <div>
                            <h3 class="font-bold text-gray-900 dark:text-white">
                                Kalender Bulanan
                            </h3>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Pilih tanggal untuk melihat detail agenda.
                            </p>
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="button" @click="goToday"
                                class="rounded-xl border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700">
                                Hari Ini
                            </button>

                            <button type="button" @click="changeMonth(-1)" aria-label="Bulan sebelumnya"
                                class="flex h-9 w-9 items-center justify-center rounded-xl border border-gray-200 text-gray-600 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="m15 18-6-6 6-6" />
                                </svg>
                            </button>

                            <div
                                class="min-w-28 text-center text-sm font-bold text-gray-900 dark:text-white sm:min-w-36">
                                {{ monthTitle }}
                            </div>

                            <button type="button" @click="changeMonth(1)" aria-label="Bulan berikutnya"
                                class="flex h-9 w-9 items-center justify-center rounded-xl border border-gray-200 text-gray-600 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="m9 18 6-6-6-6" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div
                        class="flex flex-wrap gap-x-4 gap-y-2 border-b border-gray-100 px-4 py-3 dark:border-gray-700 sm:px-6">
                        <span class="inline-flex items-center gap-2 text-[11px] text-gray-500 dark:text-gray-400">
                            <span class="h-2.5 w-2.5 rounded-full bg-blue-500"></span>
                            Agenda sekolah
                        </span>
                        <span class="inline-flex items-center gap-2 text-[11px] text-gray-500 dark:text-gray-400">
                            <span class="h-2.5 w-2.5 rounded-full bg-red-500"></span>
                            Libur nasional
                        </span>
                        <span class="inline-flex items-center gap-2 text-[11px] text-gray-500 dark:text-gray-400">
                            <span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>
                            Cuti bersama
                        </span>
                        <span class="inline-flex items-center gap-2 text-[11px] text-gray-500 dark:text-gray-400">
                            <span class="h-2.5 w-2.5 rounded-full ring-2 ring-blue-500"></span>
                            Hari ini
                        </span>
                    </div>

                    <div class="grid grid-cols-7 border-b border-gray-100 dark:border-gray-700">
                        <div v-for="day in dayNames" :key="day"
                            class="py-3 text-center text-[10px] font-bold text-gray-500 dark:text-gray-400 sm:text-xs">
                            {{ day }}
                        </div>
                    </div>

                    <div class="grid grid-cols-7">
                        <button v-for="day in calendarDays" :key="day.key" type="button"
                            @click="openDayDetail(day)"
                            class="group relative min-h-20 border-b border-r border-gray-100 p-1 text-left transition hover:bg-blue-50/70 focus:z-10 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-blue-500 dark:border-gray-700 dark:hover:bg-blue-900/20 sm:min-h-28 sm:p-2"
                            :class="{
                                'bg-gray-50/70 dark:bg-gray-900/30': !day.isCurrentMonth,
                                'bg-blue-50/40 dark:bg-blue-900/10': day.isToday,
                            }">
                            <div class="mb-1 flex justify-center sm:justify-start">
                                <span
                                    class="flex h-7 w-7 items-center justify-center rounded-full text-xs font-semibold transition"
                                    :class="{
                                        'text-gray-300 dark:text-gray-600': !day.isCurrentMonth,
                                        'text-gray-700 dark:text-gray-200': day.isCurrentMonth && !day.isToday && !day
                                            .holidays.length,
                                        'bg-blue-600 text-white': day.isToday,
                                        'text-red-600 dark:text-red-400': day.holidays.length && !day.isToday,
                                    }">
                                    {{ day . day }}
                                </span>
                            </div>

                            <div class="space-y-1">
                                <div v-for="holiday in day.holidays.slice(0, 1)" :key="holiday.date + holiday.name"
                                    class="truncate rounded px-1 py-1 text-[8px] font-semibold sm:text-[10px]"
                                    :class="holiday.type === 'leave' ?
                                        'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' :
                                        'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300'"
                                    :title="holiday.name">
                                    {{ holiday . name }}
                                </div>

                                <div v-for="event in day.events.slice(0, 2)" :key="event.id"
                                    class="truncate rounded px-1 py-1 text-[8px] font-semibold sm:text-[10px]"
                                    :class="eventTypeClass(event.type)" :title="event.title">
                                    {{ event . title }}
                                </div>

                                <p v-if="day.total > 3" class="px-1 text-[9px] font-bold text-gray-400">
                                    +{{ day . total - 3 }} lainnya
                                </p>
                            </div>

                            <span v-if="isEventOnDay(day)"
                                class="absolute bottom-1 right-1 h-1.5 w-1.5 rounded-full bg-blue-500 sm:hidden"></span>
                        </button>
                    </div>

                    <div v-if="holidayLoading"
                        class="flex items-center justify-center gap-2 border-t border-gray-100 px-5 py-4 text-xs text-gray-500 dark:border-gray-700 dark:text-gray-400">
                        <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                stroke-width="4" />
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                        </svg>
                        Memuat kalender hari libur...
                    </div>

                    <div v-if="holidayError"
                        class="flex flex-wrap items-center justify-between gap-3 border-t border-red-100 bg-red-50 px-5 py-3 dark:border-red-900/40 dark:bg-red-900/10">
                        <p class="text-xs text-red-700 dark:text-red-300">
                            {{ holidayError }}
                        </p>
                        <button type="button" @click="retryHolidays"
                            class="text-xs font-bold text-red-700 underline dark:text-red-300">
                            Coba lagi
                        </button>
                    </div>
                </div>

                <aside
                    class="min-w-0 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 xl:sticky xl:top-6">
                    <div class="border-b border-gray-100 px-5 py-5 dark:border-gray-700">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <h3 class="font-bold text-gray-900 dark:text-white">
                                    Daftar Agenda
                                </h3>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    {{ monthTitle }}
                                </p>
                            </div>

                            <span
                                class="rounded-full bg-blue-50 px-3 py-1.5 text-xs font-bold text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                                {{ totalMonthEvents }}
                            </span>
                        </div>
                    </div>

                    <div class="border-b border-gray-100 p-4 dark:border-gray-700">
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <circle cx="11" cy="11" r="7" stroke-width="1.8" />
                                <path stroke-linecap="round" stroke-width="1.8" d="m16 16 4 4" />
                            </svg>

                            <input v-model="eventSearch" type="search" placeholder="Cari agenda..."
                                :class="fieldClass" class="!py-2.5 !pl-10" />
                        </div>
                    </div>

                    <div v-if="paginatedMonthEvents.length" class="divide-y divide-gray-100 dark:divide-gray-700">
                        <div v-for="event in paginatedMonthEvents" :key="event.id"
                            class="flex gap-3 px-4 py-4 transition hover:bg-gray-50/70 dark:hover:bg-gray-700/20">
                            <div
                                class="flex w-12 shrink-0 flex-col items-center justify-center rounded-xl bg-gray-50 px-1 py-2 dark:bg-gray-700/60">
                                <span class="text-lg font-bold leading-none text-gray-800 dark:text-white">
                                    {{ new Date(`${event . date}T00:00:00`) . getDate() }}
                                </span>
                                <span class="mt-1 text-[9px] font-semibold uppercase text-gray-400">
                                    {{ monthNames[new Date(`${event . date}T00:00:00`) . getMonth()] . slice(0, 3) }}
                                </span>
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="rounded-full px-2 py-1 text-[9px] font-semibold"
                                        :class="event.source === 'holiday' ?
                                            holidayTypeClass(event.type) :
                                            eventTypeClass(event.type)">
                                        {{ event . source === 'holiday' ? holidayTypeLabel(event . type) : eventTypeLabel[event . type] ?? event . type }}
                                    </span>
                                </div>

                                <button type="button"
                                    @click="openDayDetail({
                                        key: event.date,
                                        date: new Date(`${event.date}T00:00:00`),
                                        day: new Date(`${event.date}T00:00:00`).getDate(),
                                        isCurrentMonth: true,
                                        isToday: event.date === dateKey(currentDate),
                                        events: [],
                                        holidays: [],
                                    })"
                                    class="mt-1 block w-full text-left text-sm font-bold leading-snug text-gray-800 hover:text-blue-600 dark:text-gray-100 dark:hover:text-blue-400">
                                    {{ event . title }}
                                </button>

                                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                                    {{ event . source === 'event' && event . starts_on !== event . ends_on
                                        ? `${formatDate(event . starts_on)} – ${formatDate(event . ends_on)}`
                                        : formatDate(event . date) }}
                                </p>

                                <p v-if="event.description"
                                    class="mt-1 line-clamp-2 text-[11px] leading-relaxed text-gray-400">
                                    {{ event . description }}
                                </p>

                                <div v-if="event.source === 'event' && !event.locked" class="mt-2">
                                    <button type="button" @click="openDeleteModal(event)"
                                        class="text-[11px] font-semibold text-red-600 transition hover:text-red-700 dark:text-red-400">
                                        Hapus agenda
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-else class="px-5 py-12 text-center">
                        <div
                            class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-gray-100 text-gray-400 dark:bg-gray-700">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                    d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v14H4V6a1 1 0 011-1z" />
                            </svg>
                        </div>

                        <h4 class="mt-3 text-sm font-bold text-gray-800 dark:text-gray-200">
                            {{ eventSearch ? 'Agenda tidak ditemukan' : 'Belum ada agenda' }}
                        </h4>

                        <p class="mt-1 text-xs leading-relaxed text-gray-500 dark:text-gray-400">
                            {{ eventSearch ? 'Coba gunakan kata kunci pencarian lain.' : 'Belum ada agenda atau hari libur pada bulan ini.' }}
                        </p>

                        <button v-if="!eventSearch" type="button" @click="openCreateModal"
                            class="mt-4 text-xs font-bold text-blue-600 hover:text-blue-700 dark:text-blue-400">
                            + Tambah Agenda
                        </button>
                    </div>

                    <div v-if="filteredMonthEvents.length"
                        class="border-t border-gray-100 px-4 py-4 dark:border-gray-700">
                        <p class="mb-3 text-center text-[11px] text-gray-500 dark:text-gray-400">
                            Menampilkan {{ eventStart }}–{{ eventEnd }} dari {{ filteredMonthEvents . length }}
                            agenda
                        </p>

                        <div class="flex flex-wrap items-center justify-center gap-1">
                            <button type="button" @click="eventPage--" :disabled="eventPage === 1"
                                class="rounded-lg border border-gray-200 px-2.5 py-2 text-[10px] font-semibold text-gray-600 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700">
                                Sebelumnya
                            </button>

                            <button v-for="pageNumber in eventPages" :key="pageNumber" type="button"
                                @click="eventPage = pageNumber"
                                class="h-8 min-w-8 rounded-lg px-2 text-[10px] font-semibold transition"
                                :class="eventPage === pageNumber ?
                                    'bg-blue-600 text-white' :
                                    'border border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700'">
                                {{ pageNumber }}
                            </button>

                            <button type="button" @click="eventPage++" :disabled="eventPage === eventTotalPages"
                                class="rounded-lg border border-gray-200 px-2.5 py-2 text-[10px] font-semibold text-gray-600 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700">
                                Berikutnya
                            </button>
                        </div>
                    </div>

                    <div class="border-t border-gray-100 px-4 py-3 dark:border-gray-700">
                        <p class="text-center text-[10px] leading-relaxed text-gray-400">
                            Data hari libur nasional dan cuti bersama bersumber dari
                            <a href="https://tanggalmerah.upset.dev" target="_blank" rel="noopener noreferrer"
                                class="font-semibold text-blue-600 hover:underline dark:text-blue-400">
                                Tanggal Merah API
                            </a>
                        </p>
                    </div>
                </aside>
            </section>
        </div>

        <Teleport to="body">
            <Transition enter-active-class="duration-200 ease-out" enter-from-class="opacity-0"
                enter-to-class="opacity-100" leave-active-class="duration-150 ease-in" leave-from-class="opacity-100"
                leave-to-class="opacity-0">
                <div v-if="modal"
                    class="fixed inset-0 z-[9999] flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4 backdrop-blur-sm"
                    @click.self="closeModal" @keydown.esc.window="closeModal">
                    <div v-if="modal === 'create'"
                        class="my-auto w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-800">
                        <div
                            class="flex items-center justify-between border-b border-gray-100 px-6 py-5 dark:border-gray-700">
                            <div>
                                <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                    Tambah Agenda Sekolah
                                </h3>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    Masukkan informasi agenda yang akan didaftarkan.
                                </p>
                            </div>

                            <button type="button" @click="closeModal" :disabled="eventForm.processing"
                                class="rounded-lg p-2 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 disabled:opacity-50 dark:hover:bg-gray-700 dark:hover:text-white">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" d="m6 6 12 12M18 6 6 18" />
                                </svg>
                            </button>
                        </div>

                        <form @submit.prevent="saveEvent" class="max-h-[80vh] space-y-5 overflow-y-auto p-6">
                            <div class="grid gap-5 sm:grid-cols-2">
                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                                        Tahun Ajaran
                                    </label>
                                    <input v-model="eventForm.year_name" type="text"
                                        placeholder="Contoh: 2026/2027" :class="fieldClass" required />
                                    <InputError :message="eventForm.errors.year_name" class="mt-1" />
                                </div>

                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                                        Jenis Agenda
                                    </label>
                                    <select v-model="eventForm.type" :class="fieldClass">
                                        <option v-for="(label, key) in eventTypeLabel" :key="key"
                                            :value="key">
                                            {{ label }}
                                        </option>
                                    </select>
                                    <InputError :message="eventForm.errors.type" class="mt-1" />
                                </div>

                                <div class="sm:col-span-2">
                                    <label class="mb-2 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                                        Judul Agenda
                                    </label>
                                    <input v-model="eventForm.title" type="text"
                                        placeholder="Contoh: Ujian Tengah Semester" :class="fieldClass" required />
                                    <InputError :message="eventForm.errors.title" class="mt-1" />
                                </div>

                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                                        Tanggal Mulai
                                    </label>
                                    <input v-model="eventForm.starts_on" type="date" :class="fieldClass"
                                        required />
                                    <InputError :message="eventForm.errors.starts_on" class="mt-1" />
                                </div>

                                <div>
                                    <label class="mb-2 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                                        Tanggal Selesai
                                    </label>
                                    <input v-model="eventForm.ends_on" type="date"
                                        :min="eventForm.starts_on || undefined" :class="fieldClass" required />
                                    <InputError :message="eventForm.errors.ends_on" class="mt-1" />
                                </div>

                                <div class="sm:col-span-2">
                                    <label class="mb-2 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                                        Deskripsi / Catatan
                                    </label>
                                    <textarea v-model="eventForm.description" rows="4"
                                        placeholder="Tambahkan informasi atau catatan agenda (opsional)..." :class="fieldClass"></textarea>
                                    <InputError :message="eventForm.errors.description" class="mt-1" />
                                </div>
                            </div>

                            <div v-if="page.props.errors?.event"
                                class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 dark:bg-red-900/20 dark:text-red-300">
                                {{ page . props . errors . event }}
                            </div>

                            <div
                                class="flex flex-col-reverse gap-3 border-t border-gray-100 pt-5 dark:border-gray-700 sm:flex-row sm:justify-end">
                                <button type="button" @click="closeModal" :disabled="eventForm.processing"
                                    class="rounded-xl border border-gray-200 px-5 py-3 text-sm font-semibold text-gray-600 transition hover:bg-gray-50 disabled:opacity-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                                    Batal
                                </button>

                                <button type="submit" :disabled="eventForm.processing" :class="buttonClass">
                                    <svg v-if="eventForm.processing" class="h-4 w-4 animate-spin" fill="none"
                                        viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10"
                                            stroke="currentColor" stroke-width="4" />
                                        <path class="opacity-75" fill="currentColor"
                                            d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                                    </svg>
                                    {{ eventForm . processing ? 'Menyimpan...' : 'Simpan Agenda' }}
                                </button>
                            </div>
                        </form>
                    </div>

                    <div v-else-if="modal === 'detail' && selectedDay"
                        class="my-auto w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-800">
                        <div
                            class="flex items-center justify-between border-b border-gray-100 px-6 py-5 dark:border-gray-700">
                            <div>
                                <p
                                    class="text-xs font-semibold uppercase tracking-wider text-blue-600 dark:text-blue-400">
                                    Detail Kalender
                                </p>
                                <h3 class="mt-1 text-lg font-bold text-gray-900 dark:text-white">
                                    {{ formatDate(selectedDay . key) }}
                                </h3>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    {{ selectedDayEvents . length }} agenda pada tanggal ini
                                </p>
                            </div>

                            <button type="button" @click="closeModal"
                                class="rounded-lg p-2 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-gray-700 dark:hover:text-white">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" d="m6 6 12 12M18 6 6 18" />
                                </svg>
                            </button>
                        </div>

                        <div class="max-h-[65vh] space-y-3 overflow-y-auto p-6">
                            <div v-if="selectedDayEvents.length" v-for="event in selectedDayEvents"
                                :key="`${event.source}-${event.id}`"
                                class="rounded-xl border border-gray-100 p-4 dark:border-gray-700">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full px-2.5 py-1 text-[10px] font-semibold"
                                        :class="event.source === 'holiday' ?
                                            holidayTypeClass(event.type) :
                                            eventTypeClass(event.type)">
                                        {{ event . source === 'holiday' ? holidayTypeLabel(event . type) : eventTypeLabel[event . type] ?? event . type }}
                                    </span>

                                    <span v-if="event.source === 'holiday'"
                                        class="text-[10px] font-medium text-gray-400">
                                        Kalender nasional
                                    </span>
                                </div>

                                <h4 class="mt-3 text-sm font-bold text-gray-900 dark:text-white">
                                    {{ event . title }}
                                </h4>

                                <p v-if="event.source === 'event'"
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    {{ formatDate(event . starts_on) }}
                                    <span v-if="event.ends_on !== event.starts_on">
                                        sampai {{ formatDate(event . ends_on) }}
                                    </span>
                                </p>

                                <p v-if="event.year_name" class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    Tahun ajaran {{ event . year_name }}
                                </p>

                                <p v-if="event.description"
                                    class="mt-3 whitespace-pre-line text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                                    {{ event . description }}
                                </p>
                            </div>

                            <div v-else class="py-8 text-center">
                                <div
                                    class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-gray-100 text-gray-400 dark:bg-gray-700">
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                            d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v14H4V6a1 1 0 011-1z" />
                                    </svg>
                                </div>
                                <h4 class="mt-3 text-sm font-bold text-gray-800 dark:text-white">
                                    Tidak ada agenda
                                </h4>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    Belum ada agenda atau hari libur pada tanggal ini.
                                </p>
                            </div>
                        </div>

                        <div class="border-t border-gray-100 px-6 py-4 dark:border-gray-700">
                            <button type="button" @click="closeModal"
                                class="w-full rounded-xl border border-gray-200 px-5 py-3 text-sm font-semibold text-gray-600 transition hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                                Tutup
                            </button>
                        </div>
                    </div>

                    <div v-else-if="modal === 'delete' && eventToDelete"
                        class="my-auto w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-800">
                        <div class="p-6 text-center">
                            <div
                                class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-red-50 text-red-600 dark:bg-red-900/30 dark:text-red-400">
                                <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                        d="M12 9v4m0 4h.01M10.3 3.86 2.82 17a2 2 0 001.74 3h14.88a2 2 0 001.74-3L13.7 3.86a2 2 0 00-3.48 0z" />
                                </svg>
                            </div>

                            <h3 class="mt-4 text-lg font-bold text-gray-900 dark:text-white">
                                Hapus Agenda?
                            </h3>

                            <p class="mt-2 text-sm leading-relaxed text-gray-500 dark:text-gray-400">
                                Apakah Anda yakin ingin menghapus agenda
                                <span class="font-bold text-gray-800 dark:text-gray-200">
                                    "{{ eventToDelete . title }}"
                                </span>?
                                Tindakan ini tidak dapat dibatalkan.
                            </p>
                        </div>

                        <div
                            class="flex flex-col-reverse gap-3 border-t border-gray-100 px-6 py-4 dark:border-gray-700 sm:flex-row sm:justify-end">
                            <button type="button" @click="closeDeleteModal"
                                class="rounded-xl border border-gray-200 px-5 py-3 text-sm font-semibold text-gray-600 transition hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                                Batal
                            </button>

                            <button type="button" @click="deleteEvent"
                                class="rounded-xl bg-red-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-red-700">
                                Ya, Hapus Agenda
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </AcademicPage>
</template>
