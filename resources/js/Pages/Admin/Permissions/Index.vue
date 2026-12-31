<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({ permissions: Array, routes: Array });
const modal = ref(false);
const editing = ref(null);
const q = ref('');
const form = useForm({ name: '', group: '', label: '', routes: [] });

const list = computed(() => props.permissions.filter((p) => `${p.group} ${p.label} ${p.name}`.toLowerCase().includes(q.value.trim().toLowerCase())));
const open = (p = null) => {
    editing.value = p;
    form.clearErrors();
    Object.assign(form, p ? { name: p.name, group: p.group, label: p.label, routes: [...p.routes] } : { name: '', group: '', label: '', routes: [] });
    modal.value = true;
};
const close = () => { if (!form.processing) modal.value = false; };
const save = () => {
    const opts = { preserveScroll: true, onSuccess: () => (modal.value = false) };
    editing.value ? form.put(route('admin.permissions.update', editing.value.id), opts) : form.post(route('admin.permissions.store'), opts);
};
const remove = (p) => window.confirm(`Hapus ${p.name}? Halaman yang diarahkan ke sini akan tertutup.`)
    && router.delete(route('admin.permissions.destroy', p.id), { preserveScroll: true });

const card = 'rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900';
const field = 'w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-blue-500 focus:ring-blue-500 dark:border-slate-700 dark:bg-slate-800';
const btn = 'rounded-xl bg-blue-600 px-5 py-2.5 text-xs font-bold text-white hover:bg-blue-700 disabled:opacity-50';
</script>

<template>
    <Head title="Permission" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-bold text-slate-800 dark:text-white">Permission</h2>
            <p class="mt-1 text-xs text-slate-400">Atur hak akses dan halaman yang dibukanya.</p>
        </template>

        <div class="w-full space-y-6 px-4 py-6 sm:px-6 lg:px-9">
            <div v-if="usePage().props.flash?.status" role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-700">{{ usePage().props.flash.status }}</div>

            <section :class="card">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-5 dark:border-slate-800">
                    <input v-model="q" type="search" aria-label="Cari permission" placeholder="Cari grup, label, atau kode..." :class="field" class="sm:!w-80" />
                    <button type="button" :class="btn" @click="open()">Tambah permission</button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[640px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs text-slate-500 dark:bg-slate-800">
                            <tr><th v-for="h in ['Grup', 'Label', 'Kode', 'Halaman', 'Aksi']" :key="h" class="px-5 py-3">{{ h }}</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr v-for="p in list" :key="p.id">
                                <td class="px-5 py-3 font-semibold">{{ p.group }}</td>
                                <td class="px-5 py-3">{{ p.label }}</td>
                                <td class="px-5 py-3 text-slate-500">{{ p.name }}</td>
                                <td class="px-5 py-3">{{ p.routes.length }}</td>
                                <td class="space-x-3 px-5 py-3 text-xs font-bold">
                                    <button type="button" class="text-blue-600" @click="open(p)">Ubah</button>
                                    <button v-if="!p.locked" type="button" class="text-rose-600" @click="remove(p)">Hapus</button>
                                </td>
                            </tr>
                            <tr v-if="!list.length"><td colspan="5" class="px-5 py-12 text-center text-slate-400">Tidak ada permission yang cocok.</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <Teleport to="body">
            <div v-if="modal" class="fixed inset-0 z-[100] flex overflow-y-auto bg-slate-950/50 p-4 backdrop-blur-sm" @click.self="close" @keydown.esc="close">
                <form @submit.prevent="save" role="dialog" aria-modal="true" class="m-auto w-full max-w-lg space-y-4 rounded-2xl bg-white p-6 text-sm text-slate-800 shadow-2xl dark:bg-slate-900 dark:text-slate-100">
                    <h3 class="font-bold">{{ editing ? 'Ubah permission' : 'Tambah permission' }}</h3>
                    <p v-for="(e, k) in form.errors" :key="k" role="alert" class="text-rose-600">{{ e }}</p>
                    <input v-model="form.name" v-focus :disabled="editing?.locked" aria-label="Kode" placeholder="Kode, mis. library.view" :class="field" />
                    <input v-model="form.group" aria-label="Grup" placeholder="Grup, mis. Perpustakaan" :class="field" />
                    <input v-model="form.label" aria-label="Label" placeholder="Label, mis. Membaca" :class="field" />
                    <fieldset :disabled="editing?.locked" class="max-h-56 overflow-y-auto rounded-xl border border-slate-200 p-3 dark:border-slate-700">
                        <legend class="text-xs font-bold">Halaman atau aksi yang dibuka</legend>
                        <label v-for="r in routes" :key="r" class="flex items-center gap-2 py-1"><input v-model="form.routes" type="checkbox" :value="r" class="rounded text-blue-600" /> {{ r }}</label>
                    </fieldset>
                    <div class="flex justify-end gap-3">
                        <button type="button" class="px-4 text-xs font-bold text-slate-500" @click="close">Batal</button>
                        <button :disabled="form.processing" :class="btn">Simpan permission</button>
                    </div>
                </form>
            </div>
        </Teleport>
    </AuthenticatedLayout>
</template>

<script>
export default { directives: { focus: { mounted: (el) => el.focus() } } };
</script>
