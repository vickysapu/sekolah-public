<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { field, primary, card } from './ui';

const props = defineProps({ template: Object, options: Array });
const fields = ref(props.template.fields.map(f => ({ ...f })));
const active = ref(null);
const canvas = ref(null);
const current = computed(() => fields.value[active.value]);
const label = key => props.options.find(o => o.key === key)?.label ?? key;

const add = event => {
    if (!event.target.value) return;
    fields.value.push({ key: event.target.value, x: 10, y: 10, w: 40, size: 11, align: 'left' });
    active.value = fields.value.length - 1;
    event.target.value = '';
};
const drag = (event, i) => {
    active.value = i;
    const box = canvas.value.getBoundingClientRect();
    const f = fields.value[i];
    const start = { px: event.clientX, py: event.clientY, x: f.x, y: f.y };
    const clamp = v => Math.round(Math.min(100, Math.max(0, v)) * 10) / 10;
    const move = e => {
        f.x = clamp(start.x + (e.clientX - start.px) / box.width * 100);
        f.y = clamp(start.y + (e.clientY - start.py) / box.height * 100);
    };
    const stop = () => {
        window.removeEventListener('pointermove', move);
        window.removeEventListener('pointerup', stop);
    };
    window.addEventListener('pointermove', move);
    window.addEventListener('pointerup', stop);
};
const remove = () => { fields.value.splice(active.value, 1); active.value = null; };
const save = () => router.put(route('school.templates.update', props.template.id), { fields: fields.value }, { preserveScroll: true });
</script>

<template>
    <div :class="card" class="grid gap-4 lg:grid-cols-[1fr_260px]">
        <div ref="canvas" class="relative w-full max-w-2xl select-none overflow-hidden border border-gray-200 bg-white text-black" style="container-type: inline-size">
            <img :src="route('school.templates.image', template.id)" :alt="template.name" class="block w-full" draggable="false" />
            <div v-for="(f, i) in fields" :key="i" class="absolute cursor-move touch-none whitespace-nowrap outline-dashed outline-1" :class="active === i ? 'bg-blue-100/70 outline-blue-600' : 'outline-gray-400'"
                :style="{ left: f.x + '%', top: f.y + '%', width: f.w + '%', textAlign: f.align, fontSize: `calc(${f.size} / 595 * 100cqw)`, lineHeight: 1.2 }"
                @pointerdown.prevent="drag($event, i)">
                {{ f.key === 'table' ? 'Tabel nilai semua mapel' : `[${label(f.key)}]` }}
            </div>
        </div>
        <div class="space-y-3">
            <select :class="field" class="w-full" aria-label="Tambah data" @change="add">
                <option value="">+ Tambah data</option>
                <option v-for="o in options" :key="o.key" :value="o.key">{{ o.label }}</option>
            </select>
            <div v-if="current" class="space-y-2 text-xs">
                <p class="font-bold">{{ label(current.key) }}</p>
                <label class="block">Ukuran huruf<input v-model.number="current.size" type="number" min="5" max="48" :class="field" class="w-full" /></label>
                <label class="block">Lebar kotak (%)<input v-model.number="current.w" type="number" min="5" max="100" :class="field" class="w-full" /></label>
                <select v-model="current.align" :class="field" class="w-full" aria-label="Perataan"><option value="left">Rata kiri</option><option value="center">Tengah</option><option value="right">Rata kanan</option></select>
                <button type="button" class="font-semibold text-rose-600" @click="remove">Hapus data ini</button>
            </div>
            <button type="button" :class="primary" class="w-full" @click="save">Simpan template</button>
        </div>
    </div>
</template>
