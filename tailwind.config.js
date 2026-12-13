import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Poppins', ...defaultTheme.fontFamily.sans],
                num: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Palet 60-30-10 (dokumen bagian 6.1)
                brand: {
                    navy: '#1A435A',
                    steel: '#4987A4',
                    mist: '#D3EBF9',
                    canvas: '#F8FAFC',
                    ink: '#1E293B',
                    body: '#334155',
                    line: '#E2E8F0',
                },
            },
        },
    },

    plugins: [forms],
};