
/** @type {import('tailwindcss').Config}*/

const defaultTheme = require('tailwindcss/defaultTheme')
const { topMenuColours } = require('./src/lib/helpers/TopMenuData.js');

const config = {
  content: ["./src/**/*.{html,js,svelte,ts}"],
  future: {
    hoverOnlyWhenSupported: true
  },
  safelist: [
    /* Required because tailwind wont compile classes built from concatenated strings */
    {
        pattern: /bg-top-menu-color-./,
        variants: ['hover'],
    },
    {
        pattern: /text-./,
    }
  ],
  theme: {
    extend: {
      colors: {
        'top-menu-color': topMenuColours
      },
      screens: {
        '2xs': '400px',
        'xs': '475px',
        ...defaultTheme.screens,
      },
    },
  },

  plugins: [],
};

module.exports = config;
