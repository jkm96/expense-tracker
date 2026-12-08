import defaultTheme from 'tailwindcss/defaultTheme';
import colors from 'tailwindcss/colors';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './resources/**/*.vue',
        './app/Utils/Helpers/**/*.php',
        './app/View/**/*.php',
        './app/Utils/Enums/**/*.php',
        './app/Models/**/*.php',
    ],
    safelist: [
        // Category colours are built dynamically (see app/Utils/Helpers/CategoryHelper.php)
        {pattern: /text-(red|green|gray|orange|yellow|blue|purple)-\d{3}/},
        {pattern: /bg-(red|green|blue|orange|gray|yellow|purple)-\d{3}/},
        {pattern: /border-(red|green|orange|gray|yellow|blue)-\d{3}/},
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand: colors.emerald,
            },
        },
    },
    plugins: [
        // 'class' strategy: only elements opting in via form-input/form-select/... are restyled
        forms({strategy: 'class'}),
    ],
};
