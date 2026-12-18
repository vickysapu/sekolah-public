import { ref } from 'vue';

const theme = ref('light');

export function useTheme() {
    const apply = (value) => {
        theme.value = value;
        document.documentElement.classList.toggle('dark', value === 'dark');
        try { localStorage.setItem('theme', value); } catch (e) {}
    };

    const init = () => {
        let saved = null;
        try { saved = localStorage.getItem('theme'); } catch (e) {}
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        apply(saved ?? (prefersDark ? 'dark' : 'light'));
    };

    const toggle = () => apply(theme.value === 'dark' ? 'light' : 'dark');

    return { theme, init, toggle };
}