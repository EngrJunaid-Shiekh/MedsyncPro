import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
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
                    dark: {
                        main: '#020617',
                        surface: '#020617',
                        sidebar: '#020617',
                        card: '#020617',
                        bg: '#020617',
                        border: '#1F2937',
                        divider: '#1E293B',
                    }
                }
            }
        },
    },

    plugins: [forms],
};
