import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand: {
                    50: '#effaf8', 100: '#d3f3ee', 200: '#a8e6dd', 300: '#71d2c7', 400: '#3cb8ac',
                    500: '#1f9a90', 600: '#167d76', 700: '#14645f', 800: '#134f4c', 900: '#12403e',
                },
            },
        },
    },

    darkMode: 'class',

    plugins: [forms],
};