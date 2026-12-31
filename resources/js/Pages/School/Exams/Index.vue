<script setup>
import { reactive, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import DataList from '@/Components/Academic/DataList.vue';
import { useSearchPagination } from '@/Composables/useSearchPagination';
import ExamBuilder from './ExamBuilder.vue';
import { field, primary } from './questionMeta';

const props = defineProps({ canManage: Boolean, isStudent: Boolean, questions: Array, classSubjects: Array, exams: Array });

const list = useSearchPagination(() => props.exams ?? [], ['title', 'classroom', 'subject']);
const building = ref(false);
const statusLabel = { draft: 'Draft', published: 'Terbit', closed: 'Ditutup' };

const essayForms = reactive({});
const essayForm = ans => (essayForms[ans.id] ??= useForm({ score: ans.score ?? '', feedback: '' }));
const grade = ans => essayForm(ans).post(route('school.exams.essay.grade', ans.id), { preserveScroll: true });
</script>

<template>
    <Head title="Ujian" />
    <AuthenticatedLayout>
        <div class="mx-auto max-w-[1600px] space-y-5 px-4 py-6 sm:px-6 lg:px-9">
            <p v-if="usePage().props.flash?.status" role="status" class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">{{ usePage().props.flash.status }}</p>

            <DataList :list="list" title="Daftar Ujian" description="Jadwal dan hasil ujian per kelas." add-label="Buat Ujian" search-placeholder="Cari judul, kelas, atau mapel..." unit="ujian" :can-add="canManage" @add="building = true">
                <template #default="{ item }">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-sm font-bold text-gray-800 dark:text-gray-100">{{ item.title }}</p>
                            <span class="rounded-full bg-blue-50 px-2 py-0.5 text-[11px] font-semibold text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">{{ statusLabel[item.status] }}</span>
                        </div>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ item.classroom }} · {{ item.subject }} · {{ item.duration_minutes }} menit</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ item.starts_at }} s/d {{ item.ends_at }}</p>

                        <details v-if="item.attempts.length" class="mt-3 text-xs text-gray-700 dark:text-gray-300">
                            <summary class="cursor-pointer font-semibold text-blue-600">{{ isStudent ? 'Hasil saya' : `${item.attempts.length} pengerjaan` }}</summary>
                            <div v-for="a in item.attempts" :key="a.id" class="mt-2 rounded-xl bg-gray-50 p-3 dark:bg-gray-700/50">
                                <p>{{ a.student_name || 'Percobaan Anda' }} — {{ a.status }}<span v-if="a.total_score !== null"> · Skor: {{ a.total_score }}</span></p>
                                <form v-for="ans in a.essay_answers" :key="ans.id" class="mt-2 space-y-2 border-t pt-2 dark:border-gray-600" @submit.prevent="grade(ans)">
                                    <p class="font-semibold">{{ ans.prompt }}</p>
                                    <p class="whitespace-pre-line">{{ ans.answer_text || '-' }}</p>
                                    <div class="flex gap-2">
                                        <input v-model.number="essayForm(ans).score" type="number" step="0.5" min="0" :max="ans.max_points" :placeholder="`Maks ${ans.max_points}`" class="w-28 rounded-xl border-gray-200 text-xs dark:bg-gray-900" />
                                        <input v-model="essayForm(ans).feedback" placeholder="Catatan..." :class="field" />
                                        <button :class="primary" :disabled="essayForm(ans).processing">Simpan</button>
                                    </div>
                                    <InputError :message="essayForm(ans).errors.score" />
                                </form>
                            </div>
                        </details>
                    </div>
                    <Link v-if="isStudent" :href="route('school.exams.start', item.id)" :class="primary">Buka ujian</Link>
                </template>
            </DataList>
        </div>

        <ExamBuilder v-if="building" :class-subjects="classSubjects" :questions="questions" @close="building = false" />
    </AuthenticatedLayout>
</template>