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

    // Het ontwerp kent alleen een lichte weergave. Zonder deze regel zouden losse
    // onderdelen met `dark:` donker kleuren zodra het toestel op donker staat.
    darkMode: 'selector',

    theme: {
        extend: {
            fontFamily: {
                sans: ['Asap', ...defaultTheme.fontFamily.sans],
            },
            screens: {
                nav: '1280px',
            },
            maxWidth: {
                site: '1440px',
            },
            borderRadius: {
                DEFAULT: '3px',
                md: '4px',
                lg: '4px',
                xl: '4px',
                '2xl': '4px',
            },
            boxShadow: {
                sm: '0 0 #0000',
                DEFAULT: '0 0 0 1px #c9d5d7',
                md: '0 0 0 1px #c9d5d7',
                lg: '0 8px 24px rgb(29 43 47 / 0.12)',
            },
            colors: {
                // Petrol uit het logo
                primary: {
                    50: '#f6f8f8',
                    100: '#edf3f3',
                    200: '#d3e0e1',
                    300: '#a9c2c6',
                    400: '#5f8e98',
                    500: '#164E5A',
                    600: '#164E5A',
                    700: '#0d343d',
                    800: '#0d343d',
                    900: '#08252c',
                },
                // Neutrale tinten die bij de petrol passen
                gray: {
                    50: '#f6f8f8',
                    100: '#edf3f3',
                    200: '#dde6e7',
                    300: '#c9d5d7',
                    400: '#6f8287',
                    500: '#52636a',
                    600: '#45565c',
                    700: '#33444a',
                    800: '#26363b',
                    900: '#1d2b2f',
                },
            },
        },
    },

    plugins: [forms],
};
