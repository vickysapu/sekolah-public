<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';

const props = defineProps({ roles: Array, catalog: Array, newPermissions: Array, mine: Array });

const types = { staff: 'Staf (data seluruh sekolah)', teacher: 'Guru (kelas yang diajar)', student: 'Murid (data sendiri)', parent: 'Orang tua (data anak)' };
const selectedId = ref(props.roles[0]?.id);
const role = computed(() => props.roles.find((r) => r.id === selectedId.value) ?? props.roles[0]);
const search = ref('');

const form = useForm({ name: '', permissions: [] });
const createForm = useForm({ name: '', base_type: 'staff' });

const load = () => {
    form.defaults({ name: role.value.name, permissions: [...role.value.permissions] });
    form.reset();
    form.clearErrors();
};
watch(() => role.value?.id, load, { immediate: true });

const dirty = computed(() => form.name !== role.value.name
    || [...form.permissions].sort().join() !== [...role.value.permissions].sort().join());

const canGrant = (name) => !role.value.locked && role.value.grantable.includes(name)
    && (!props.mine || props.mine.includes(name));

const groups = computed(() => {
    const q = search.value.trim().toLowerCase();
    const out = {};
    for (const p of props.catalog) {
        if (!role.value.grantable.includes(p.name)) continue;
        if (q && !`${p.group} ${p.label} ${p.name}`.toLowerCase().includes(q)) continue;
        (out[p.group] ??= []).push(p);
    }
    return out;
});

const allOn = (items) => items.every((p) => form.permissions.includes(p.name));
const toggleGroup = (items) => {
    const names = items.filter((p) => canGrant(p.name)).map((p) => p.name);
    form.permissions = allOn(items)
        ? form.permissions.filter((n) => !names.includes(n))
        : [...new Set([...form.permissions, ...names])];
};

const select = (id) => {
    if (id === selectedId.value || (dirty.value && !window.confirm('Buang perubahan yang belum disimpan?'))) return;
    selectedId.value = id;
};
const save = () => form.put(route('school.roles.update', role.value.id), { preserveScroll: true, onSuccess: load });
const create = () => createForm.post(route('school.roles.store'), {
    preserveScroll: true,
    onSuccess: (page) => {
        selectedId.value = Math.max(...page.props.roles.map((r) => r.id));
        createForm.reset();
    },
});
const remove = () => {
    if (window.confirm(`Hapus role ${role.value.name}?`)) router.delete(route('school.roles.destroy', role.value.id), { preserveScroll: true });
};

const field = 'w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100';
const panel = 'rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800';
</script>

<template>
    <Head title="Role & permission" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">Role & permission</h2>
        </template>

        <div class="mx-auto max-w-6xl px-4 py-6 text-slate-800 dark:text-slate-200">
            <p v-if="usePage().props.flash?.status" role="status" class="mb-4 text-sm font-medium text-emerald-700 dark:text-emerald-400">{{ usePage().props.flash.status }}</p>
            <p v-if="newPermissions.length" role="status" class="mb-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900">
                {{ newPermissions.length }} permission baru tercatat: {{ newPermissions.join(', ') }}. Belum ada role tambahan yang menerimanya.
            </p>
            <InputError class="mb-4" :message="usePage().props.errors?.role" />

            <div class="grid items-start gap-6 lg:grid-cols-[17rem_minmax(0,1fr)]">
                <aside class="space-y-4">
                    <ul :class="panel" class="divide-y divide-slate-100 overflow-hidden dark:divide-slate-700">
                        <li v-for="r in roles" :key="r.id">
                            <button type="button" @click="select(r.id)" :aria-current="r.id === role.id"
                                class="block w-full border-l-4 px-4 py-3 text-left"
                                :class="r.id === role.id ? 'border-indigo-600 bg-indigo-50 dark:bg-slate-700' : 'border-transparent hover:bg-slate-50 dark:hover:bg-slate-700/50'">
                                <span class="block font-semibold">{{ r.name }}</span>
                                <span class="block text-xs text-slate-500 dark:text-slate-400">{{ r.locked ? 'Akses penuh, terkunci' : types[r.base_type] }}</span>
                            </button>
                        </li>
                    </ul>

                    <form @submit.prevent="create" :class="panel" class="space-y-2 p-4">
                        <h3 class="text-sm font-semibold">Role baru</h3>
                        <input v-model="createForm.name" :class="field" placeholder="Kepala Sekolah" aria-label="Nama role baru" />
                        <InputError :message="createForm.errors.name" />
                        <select v-model="createForm.base_type" :class="field" aria-label="Cakupan data">
                            <option v-for="(label, key) in types" :key="key" :value="key">{{ label }}</option>
                        </select>
                        <button :disabled="createForm.processing || !createForm.name" class="w-full rounded-lg bg-indigo-600 py-2 text-sm font-semibold text-white disabled:opacity-50">Buat role</button>
                    </form>
                </aside>

                <form @submit.prevent="save" :class="panel">
                    <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 p-4 dark:border-slate-700">
                        <input v-model="form.name" :class="field" class="!w-64 font-semibold" :disabled="role.locked" aria-label="Nama role" />
                        <input v-model="search" type="search" :class="field" class="!w-56" placeholder="Cari permission" aria-label="Cari permission" />
                        <button v-if="!role.is_system" type="button" @click="remove" class="ms-auto text-sm font-semibold text-red-600">Hapus role</button>
                    </div>

                    <fieldset v-for="(items, group) in groups" :key="group" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-[12rem_1fr] dark:border-slate-700">
                        <legend class="sr-only">{{ group }}</legend>
                        <div>
                            <p class="font-semibold">{{ group }}</p>
                            <button v-if="!role.locked" type="button" @click="toggleGroup(items)" class="text-xs text-indigo-600 underline dark:text-indigo-400">
                                {{ allOn(items) ? 'Kosongkan' : 'Pilih semua' }}
                            </button>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <label v-for="p in items" :key="p.name" :title="p.name"
                                class="flex items-center gap-2 rounded-lg border px-3 py-2 text-sm"
                                :class="[form.permissions.includes(p.name) ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-950' : 'border-slate-200 dark:border-slate-600', canGrant(p.name) ? 'cursor-pointer' : 'opacity-60']">
                                <input type="checkbox" :value="p.name" v-model="form.permissions" :disabled="!canGrant(p.name)" class="rounded text-indigo-600 focus:ring-indigo-500" />
                                {{ p.label }}
                                <span v-if="p.sensitive" class="text-xs font-semibold text-amber-700 dark:text-amber-400">sensitif</span>
                            </label>
                        </div>
                    </fieldset>
                    <p v-if="!Object.keys(groups).length" class="p-6 text-sm text-slate-500">Tidak ada permission yang cocok.</p>

                    <div v-if="!role.locked" class="sticky bottom-0 flex items-center justify-end gap-3 rounded-b-xl bg-white p-4 dark:bg-slate-800">
                        <InputError class="me-auto" :message="form.errors.permissions || form.errors.name" />
                        <span v-if="dirty" class="text-sm text-amber-700 dark:text-amber-400">Belum disimpan</span>
                        <button type="button" @click="load" :disabled="!dirty" class="text-sm font-semibold disabled:opacity-40">Batalkan</button>
                        <button :disabled="!dirty || form.processing" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white disabled:opacity-50">Simpan role</button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
