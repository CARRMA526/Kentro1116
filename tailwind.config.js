import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './vendor/laravel/jetstream/**/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                primary: {
                  50:  '#ecf8f2',
                  100: '#d7f0e4',
                  200: '#aee1c9',
                  300: '#7fd2ac',
                  400: '#4fc48f',
                  500: '#1fb673',
                  600: '#0e8f56',
                  700: '#0a6b41',
                  800: '#06502f',
                  900: '#044c2c', // tu verde corporativo
                },
                accent: { 500: '#05b316' }, // otro verde que usas
              },
              boxShadow: {
                soft: '0 8px 24px rgba(0,0,0,.08)',
              }
        },
    },

    plugins: [forms, typography],
};
