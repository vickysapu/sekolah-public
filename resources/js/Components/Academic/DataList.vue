<script setup>
defineProps({
    list: { type: Object, required: true },
    title: String,
    description: String,
    addLabel: String,
    searchPlaceholder: String,
    unit: String,
    canAdd: { type: Boolean, default: true }
});
defineEmits(['add']);

const field = 'rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-900 dark:text-white';
const pageButton = 'h-9 min-w-9 rounded-lg border px-3 text-xs font-semibold transition disabled:cursor-not-allowed disabled:opacity-40';
const idle = 'border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700';
</script>

<template>
    <section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-700 sm:px-6">
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white">{{ title }}</h3>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ description }}</p>
            </div>
            <button v-if="canAdd" type="button" class="rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-semibold text-white hover:bg-blue-700" @click="$emit('add')">
                + {{ addLabel }}
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-700 sm:px-6">
            <input v-model="list.search" type="search" :placeholder="searchPlaceholder" :class="field" class="min-w-0 flex-1" />
            <label class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                Tampilkan
                <select v-model.number="list.perPage" :class="field" class="pr-8">
                    <option v-for="n in [10, 25, 50, 100]" :key="n" :value="n">{{ n }}</option>
                </select>
            </label>
        </div>

        <div v-if="list.items.length" class="divide-y divide-gray-100 dark:divide-gray-700">
            <div v-for="item in list.items" :key="item.id" class="flex items-start gap-3 px-5 py-4 hover:bg-gray-50/70 dark:hover:bg-gray-700/30 sm:px-6">
                <slot :item="item" />
            </div>
        </div>
        <p v-else class="px-6 py-14 text-center text-sm text-gray-500 dark:text-gray-400">
            {{ list.search ? `Tidak ada ${unit} yang cocok. Coba kata kunci lain.` : (canAdd ? `Belum ada ${unit}. Klik "${addLabel}" untuk memulai.` : `Belum ada ${unit}.`) }}
        </p>

        <div v-if="list.total" class="flex flex-col gap-3 border-t border-gray-100 px-5 py-4 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <p class="text-xs text-gray-500 dark:text-gray-400">
                Menampilkan {{ list.start }}–{{ list.end }} dari {{ list.total }} {{ unit }}
            </p>
            <div class="flex flex-wrap items-center gap-1">
                <button type="button" :class="[pageButton, idle]" :disabled="list.page === 1" @click="list.page--">Sebelumnya</button>
                <button
                    v-for="n in list.totalPages"
                    :key="n"
                    type="button"
                    :class="[pageButton, list.page === n ? 'border-blue-600 bg-blue-600 text-white' : idle]"
                    @click="list.page = n"
                >
                    {{ n }}
                </button>
                <button type="button" :class="[pageButton, idle]" :disabled="list.page === list.totalPages" @click="list.page++">Berikutnya</button>
            </div>
        </div>
    </section>
</template>