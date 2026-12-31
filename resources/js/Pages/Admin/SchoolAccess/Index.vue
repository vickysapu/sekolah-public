<script setup>
import { computed, watch } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';

const props = defineProps({ schools: Array, permissions: Array, selected: Object, history: Array });
const form = useForm({ permissions: [] });
watch(() => props.selected, (s) => { form.permissions = [...(s?.permissions ?? [])]; form.clearErrors(); }, { immediate: true });

const groups = computed(() => props.permissions.reduce((out, p) => ((out[p.group] ??= []).push(p), out), {}));
const pick = (e) => router.get(route('admin.school-access.index'), { school: e.target.value });
const toggle = (items, on) => {
    const names = items.map((p) => p.name);
    form.permissions = form.permissions.filter((n) => !names.includes(n)).concat(on ? names : []);
};
const save = () => form.put(route('admin.school-access.update', props.selected.id), { preserveScroll: true });
const card = 'rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900';
</script>

<template>
    <Head title="Izin Sekolah" />
    <AuthenticatedLayout>
        <div class="mx-auto max-w-5xl space-y-4 px-4 py-6 text-sm">
            <h1 class="text-xl font-bold">Izin sekolah</h1>
            <p v-if="usePage().props.flash?.status" role="status" class="text-emerald-600">{{ usePage().props.flash.status }}</p>
            <select :value="selected?.id ?? ''" aria-label="Sekolah" class="w-full rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800" @change="pick">
                <option value="" disabled>Pilih sekolah</option>
                <option v-for="s in schools" :key="s.id" :value="s.id">{{ s.name }} ({{ s.total }} izin, {{ s.status }})</option>
            </select>

            <form v-if="selected" class="space-y-4" @submit.prevent="save">
                <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <fieldset v-for="(items, group) in groups" :key="group" :class="card">
                        <legend class="px-1 font-bold">{{ group }}</legend>
                        <div class="mb-2 flex gap-3 text-xs text-blue-600">
                            <button type="button" @click="toggle(items, true)">Pilih semua</button>
                            <button type="button" @click="toggle(items, false)">Kosongkan</button>
                        </div>
                        <label v-for="p in items" :key="p.name" :title="p.name" class="flex items-center gap-2 py-1">
                            <input v-model="form.permissions" type="checkbox" :value="p.name" class="rounded text-blue-600" /> {{ p.label }}
                        </label>
                    </fieldset>
                </div>
                <InputError :message="Object.values(form.errors)[0]" />
                <button :disabled="form.processing" class="rounded-xl bg-blue-600 px-5 py-2.5 font-bold text-white disabled:opacity-50">Simpan izin</button>
            </form>

            <section v-if="selected" :class="card">
                <h2 class="font-bold">Riwayat perubahan</h2>
                <p v-for="h in history" :key="h.id" class="border-t border-slate-100 py-2 dark:border-slate-800">
                    {{ h.created_at }} · {{ h.actor ?? '-' }} · {{ h.action === 'granted' ? 'memberikan' : 'mencabut' }} {{ h.permission }}
                </p>
                <p v-if="!history.length" class="py-2 text-slate-500">Belum ada perubahan.</p>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
