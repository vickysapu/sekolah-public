<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';

const props = defineProps({ roles: Array, catalog: Array, mine: Array });
const types = { staff: 'Data seluruh sekolah', teacher: 'Kelas yang diajar', student: 'Data sendiri (peserta didik)', parent: 'Data anak (wali)' };
const selectedId = ref(props.roles[0]?.id);
const role = computed(() => props.roles.find((r) => r.id === selectedId.value) ?? props.roles[0]);
const modal = ref(false);
const q = ref('');
const form = useForm({ name: '', permissions: [] });
const createForm = useForm({ name: '', base_type: 'staff' });

const load = () => {
    form.defaults({ name: role.value.name, permissions: [...role.value.permissions] });
    form.reset();
    form.clearErrors();
};
watch(() => role.value?.id, load, { immediate: true });

const dirty = computed(() => form.name !== role.value.name || [...form.permissions].sort().join() !== [...role.value.permissions].sort().join());
const can = (name) => !role.value.locked && (!props.mine || props.mine.includes(name));
const groups = computed(() => props.catalog
    .filter((p) => `${p.group} ${p.label} ${p.name}`.toLowerCase().includes(q.value.trim().toLowerCase()))
    .reduce((out, p) => ((out[p.group] ??= []).push(p), out), {}));

const select = (id) => {
    if (id === selectedId.value || (dirty.value && !window.confirm('Buang perubahan yang belum disimpan?'))) return;
    selectedId.value = id;
};
const save = () => form.put(route('school.roles.update', role.value.id), { preserveScroll: true, onSuccess: load });
const create = () => createForm.post(route('school.roles.store'), {
    preserveScroll: true,
    onSuccess: (page) => {
        selectedId.value = Math.max(...page.props.roles.map((r) => r.id));
        modal.value = false;
        createForm.reset();
    },
});
const remove = () => window.confirm(`Hapus role ${role.value.name}?`)
    && router.delete(route('school.roles.destroy', role.value.id), { preserveScroll: true });

const card = 'rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900';
const field = 'w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-blue-500 focus:ring-blue-500 dark:border-slate-700 dark:bg-slate-800';
const btn = 'rounded-xl bg-blue-600 px-5 py-2.5 text-xs font-bold text-white hover:bg-blue-700 disabled:opacity-50';
</script>

<template>
    <Head title="Role" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-bold text-slate-800 dark:text-white">Role</h2>
            <p class="mt-1 text-xs text-slate-400">Buat role sekolah dan pilih hak aksesnya.</p>
        </template>

        <div class="w-full space-y-6 px-4 py-6 sm:px-6 lg:px-9">
            <div v-if="usePage().props.flash?.status" role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-700">{{ usePage().props.flash.status }}</div>
            <InputError :message="usePage().props.errors?.role" />

            <div class="grid items-start gap-6 lg:grid-cols-[18rem_minmax(0,1fr)]">
                <aside :class="card" class="space-y-1 p-3">
                    <button type="button" :class="btn" class="mb-2 w-full" @click="modal = true">Tambah role</button>
                    <button v-for="r in roles" :key="r.id" type="button" :aria-current="r.id === role.id" @click="select(r.id)"
                        class="block w-full rounded-xl px-4 py-3 text-left text-sm"
                        :class="r.id === role.id ? 'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300' : 'hover:bg-slate-50 dark:hover:bg-slate-800'">
                        <span class="block font-bold">{{ r.name }}</span>
                        <span class="block text-xs text-slate-400">{{ r.locked ? 'Akses penuh, terkunci' : types[r.base_type] }}</span>
                    </button>
                </aside>

                <form @submit.prevent="save" :class="card">
                    <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 p-5 dark:border-slate-800">
                        <input v-model="form.name" :class="field" class="sm:!w-64" :disabled="role.locked" aria-label="Nama role" />
                        <input v-model="q" type="search" :class="field" class="sm:!w-64" placeholder="Cari permission..." aria-label="Cari permission" />
                        <button v-if="!role.is_system" type="button" class="ms-auto text-xs font-bold text-rose-600" @click="remove">Hapus role</button>
                    </div>

                    <div class="grid gap-4 p-5 md:grid-cols-2 xl:grid-cols-3">
                        <fieldset v-for="(items, group) in groups" :key="group" class="rounded-2xl border border-slate-200 p-4 dark:border-slate-700">
                            <legend class="px-1 text-sm font-bold">{{ group }}</legend>
                            <label v-for="p in items" :key="p.name" :title="p.name" class="flex items-center gap-3 py-1.5 text-sm" :class="can(p.name) ? 'cursor-pointer' : 'opacity-60'">
                                <input v-model="form.permissions" type="checkbox" :value="p.name" :disabled="!can(p.name)" class="rounded text-blue-600 focus:ring-blue-500" />
                                {{ p.label }}
                            </label>
                        </fieldset>
                    </div>
                    <p v-if="!Object.keys(groups).length" class="px-5 pb-8 text-center text-sm text-slate-400">Tidak ada permission yang cocok.</p>

                    <div v-if="!role.locked" class="sticky bottom-0 flex items-center justify-end gap-3 rounded-b-2xl border-t border-slate-100 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                        <InputError class="me-auto" :message="form.errors.permissions || form.errors.name" />
                        <button type="button" class="text-xs font-bold text-slate-500 disabled:opacity-40" :disabled="!dirty" @click="load">Batalkan</button>
                        <button :disabled="!dirty || form.processing" :class="btn">Simpan role</button>
                    </div>
                </form>
            </div>
        </div>

        <Teleport to="body">
            <div v-if="modal" class="fixed inset-0 z-[100] flex bg-slate-950/50 p-4 backdrop-blur-sm" @click.self="modal = false" @keydown.esc="modal = false">
                <form @submit.prevent="create" role="dialog" aria-modal="true" class="m-auto w-full max-w-md space-y-4 rounded-2xl bg-white p-6 text-slate-800 shadow-2xl dark:bg-slate-900 dark:text-slate-100">
                    <h3 class="font-bold">Tambah role</h3>
                    <input v-model="createForm.name" required :class="field" placeholder="Nama role, mis. Santri" aria-label="Nama role" />
                    <InputError :message="createForm.errors.name" />
                    <select v-model="createForm.base_type" :class="field" aria-label="Cakupan data">
                        <option v-for="(label, key) in types" :key="key" :value="key">{{ label }}</option>
                    </select>
                    <div class="flex justify-end gap-3">
                        <button type="button" class="px-4 text-xs font-bold text-slate-500" @click="modal = false">Batal</button>
                        <button :disabled="createForm.processing" :class="btn">Tambah role</button>
                    </div>
                </form>
            </div>
        </Teleport>
    </AuthenticatedLayout>
</template>
