import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        "./node_modules/flowbite/**/*.js",
    ],
    safelist: [
        'w-64',
        'rounded-l-lg',
        'rounded-r-lg',
        'bg-gray-200',
        'grid-cols-4',
        'grid-cols-7',
        'h-6',
        'leading-6',
        'h-9',
        'leading-9',
        'shadow-lg',
        'bg-opacity-50',
        'dark:bg-opacity-80',
        'bg-red-500',
        /* Required because tailwind wont compile classes built from concatenated strings */
        {
            pattern: /bg-top-menu-color-./,
            variants: ['hover'],
        },
    ],
    theme: {
        extend: {
            colors: {
                primary: { "50": "#fef2f2", "100": "#ffe1e1", "200": "#ffc9c9", "300": "#fea3a3", "400": "#fb6e6e", "500": "#f34040", "600": "#e02424", "700": "#bc1919", "800": "#9c1818", "900": "#811b1b", "950": "#460909" },
                'top-menu-color': { 'default':'#99f6e4', 'topmost': '#e0f2ff', 'describe-garden': '#ffd580', 'life-saved': '#cae9be', 'find': '#d5cdf3', 'jump-to-address': '#cae9be', 'jump-to-your-location': '#fca5a5', 'boundary': '#ffa080', 'patches':'#FADADD',}
            },
            fontFamily: {
                'sans': ['Inter', 'ui-sans-serif', 'system-ui', '-apple-system', 'system-ui', 'Segoe UI', 'Roboto', 'Helvetica Neue', 'Arial', 'Noto Sans', 'sans-serif', 'Apple Color Emoji', 'Segoe UI Emoji', 'Segoe UI Symbol', 'Noto Color Emoji'],
                'body': ['Inter', 'ui-sans-serif', 'system-ui', '-apple-system', 'system-ui', 'Segoe UI', 'Roboto', 'Helvetica Neue', 'Arial', 'Noto Sans', 'sans-serif', 'Apple Color Emoji', 'Segoe UI Emoji', 'Segoe UI Symbol', 'Noto Color Emoji'],
                'mono': ['ui-monospace', 'SFMono-Regular', 'Menlo', 'Monaco', 'Consolas', 'Liberation Mono', 'Courier New', 'monospace']
            },
            transitionProperty: {
                'width': 'width'
            },
            textDecoration: ['active'],
            minWidth: {
                'kanban': '28rem'
            },
        },
    },

    plugins: [
        forms,
        require('flowbite/plugin'),
    ],
};
