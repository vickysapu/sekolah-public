export const types = {
    multiple_choice: { label: 'Pilihan ganda', icon: '◉', tone: 'bg-blue-50 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300' },
    true_false: { label: 'Benar / Salah', icon: '✓', tone: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' },
    short_answer: { label: 'Isian singkat', icon: '▭', tone: 'bg-amber-50 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300' },
    essay: { label: 'Esai', icon: '¶', tone: 'bg-violet-50 text-violet-700 dark:bg-violet-900/40 dark:text-violet-300' },
};
export const levels = {
    easy: { label: 'Mudah', bars: 1, color: 'bg-emerald-500' },
    medium: { label: 'Sedang', bars: 2, color: 'bg-amber-500' },
    hard: { label: 'Sulit', bars: 3, color: 'bg-rose-500' },
};
export const field = 'w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-900 dark:text-white';
export const primary = 'rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50';
export const secondary = 'rounded-xl border border-gray-200 px-5 py-2.5 text-sm font-semibold text-gray-600 dark:border-gray-600 dark:text-gray-300';