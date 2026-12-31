import { computed, reactive, ref, watch } from 'vue';

export function useSearchPagination(getItems, keys) {
    const search = ref('');
    const page = ref(1);
    const perPage = ref(10);

    const filtered = computed(() => {
        const keyword = search.value.trim().toLowerCase();
        if (!keyword) return getItems();

        return getItems().filter(item =>
            keys.some(key => String(item[key] ?? '').toLowerCase().includes(keyword))
        );
    });

    const totalPages = computed(() => Math.max(1, Math.ceil(filtered.value.length / perPage.value)));
    const items = computed(() => filtered.value.slice((page.value - 1) * perPage.value, page.value * perPage.value));
    const total = computed(() => filtered.value.length);
    const start = computed(() => (total.value ? (page.value - 1) * perPage.value + 1 : 0));
    const end = computed(() => Math.min(page.value * perPage.value, total.value));

    watch([search, perPage], () => (page.value = 1));
    watch(totalPages, max => {
        if (page.value > max) page.value = max;
    });

    return reactive({ search, page, perPage, items, total, totalPages, start, end });
}