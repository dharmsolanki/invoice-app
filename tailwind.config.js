import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"IBM Plex Sans"', ...defaultTheme.fontFamily.sans],
                display: ['"Bricolage Grotesque"', ...defaultTheme.fontFamily.sans],
                mono: ['"IBM Plex Mono"', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                ink: '#1F2A44',
                paper: '#F6F7F9',
                rule: '#D9DFE8',
                primary: { DEFAULT: '#2F4FBF', dark: '#243E99' },
                paid: { DEFAULT: '#1F7A4D', soft: '#E6F2EB' },
                pending: { DEFAULT: '#B7791F', soft: '#F8EEDB' },
                overdue: { DEFAULT: '#B8322A', soft: '#F8E5E3' },
            },
        },
    },

    plugins: [forms],
};