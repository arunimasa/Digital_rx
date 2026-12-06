import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/*
 * Digital Rx design tokens
 *  brand  = chamber green (Bangladesh-flag bottle green, used for actions and navigation)
 *  gray   = green-tinted neutrals (mist background, ink text)
 *  red    = seal red, reserved for allergies and danger
 *  amber  = turmeric, for drafts and duplicate warnings
 * indigo / emerald are mapped to brand so older utility classes follow the theme.
 */
const brand = {
    50: '#EEF6F2', 100: '#D5EBE1', 200: '#ABD6C4', 300: '#78BBA0', 400: '#44987A',
    500: '#1F7A5F', 600: '#0E5A47', 700: '#0B4A3B', 800: '#0A3B30', 900: '#082E26', 950: '#041A15',
};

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
                sans: ['"Anek Bangla Variable"', 'Nirmala UI', 'Vrinda', 'Noto Sans Bengali', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand,
                indigo: brand,
                emerald: brand,
                gray: {
                    50: '#F5F8F7', 100: '#EEF4F1', 200: '#DDE6E2', 300: '#C6D3CE', 400: '#93A6A0',
                    500: '#677B75', 600: '#4C5E59', 700: '#364743', 800: '#233531', 900: '#13302A', 950: '#0B1F1A',
                },
                red: {
                    50: '#FDF2F1', 100: '#FBE1DE', 200: '#F5C2BC', 300: '#EC968C', 400: '#DE6356',
                    500: '#CF4637', 600: '#C2362B', 700: '#A12B22', 800: '#842520', 900: '#6E221E',
                },
            },
            borderRadius: { panel: '10px' },
        },
    },

    plugins: [forms],
};
