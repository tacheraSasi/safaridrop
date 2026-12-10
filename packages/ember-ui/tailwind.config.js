/** @type {import('tailwindcss').Config} */
module.exports = {
    darkMode: ['class', '[data-theme="dark"]'],
    content: [
        './app/**/*.{hbs,js}',
        './addon/**/*.{hbs,js}',
        './addon/**/*.css',
        // The addon also configures its host application, so resolve installed
        // packages from the build cwd, matching the local app/addon paths above.
        ...require('./lib/tailwind-content')(),
    ],
    safelist: [
        {
            pattern: /(py|px|mx|my|gap)-[1-9][0-9]?/,
        },
        // Custom field groups build their grid from data (`lg:grid-cols-{{grid_size}}`,
        // `col-span-{{colSpan}}`), which the content scanner cannot see.
        {
            pattern: /grid-cols-[1-3]/,
            variants: ['lg'],
        },
        {
            pattern: /col-span-[1-3]/,
        },
    ],
    theme: {
        extend: {
            gridTemplateColumns: {
                span: ['span 1', 'span 2', 'span 3', 'span 4', 'span 5', 'span 6', 'span 7', 'span 8', 'span 9', 'span 10', 'span 11', 'span 12'],
            },
            ringColor: {
                DEFAULT: 'transparent',
            },
            colors: {
                // SafariDrop brand: upstream "sky" blue ramp remapped to signal red #D61F26.
                // Kept under the name `sky` because ember-ui/console templates reference sky-* classes.
                sky: {
                    50: '#FDECEC',
                    100: '#FAE4E5',
                    200: '#F2B7BA',
                    300: '#E88488',
                    400: '#DF5056',
                    500: '#D61F26',
                    600: '#B61A20',
                    700: '#96161B',
                    800: '#761115',
                    900: '#510C0E',
                },
                // SafariDrop brand: Tailwind's default `blue` palette (used across templates)
                // remapped to the same signal-red ramp, so blue-* classes render brand red.
                blue: {
                    50: '#FDECEC',
                    100: '#FAE4E5',
                    200: '#F2B7BA',
                    300: '#E88488',
                    400: '#DF5056',
                    500: '#D61F26',
                    600: '#B61A20',
                    700: '#96161B',
                    800: '#761115',
                    900: '#510C0E',
                    950: '#38090B',
                },
                // SafariDrop brand: blue-grays shifted to jet-black neutrals (#141414 family).
                nightsky: {
                    100: '#333333',
                    200: '#262626',
                    300: '#1A1A1A',
                    400: '#0A0A0A',
                },
                night: {
                    801: '#2B2B2B',
                    802: '#272727',
                    803: '#232323',
                    804: '#202020',
                    805: '#1C1C1C',
                    901: '#171717',
                    902: '#141414',
                    903: '#111111',
                    904: '#0E0E0E',
                    905: '#0B0B0B',
                },
                midnight: {
                    100: '#555555',
                    200: '#484848',
                    300: '#3b3b3b',
                    400: '#2e2e2e',
                    500: '#222222',
                    600: '#151515',
                    700: '#080808',
                },
                moregray: {
                    750: '#2C2C2C',
                    850: '#222222',
                },
            },
            boxShadow: {
                xs: '0 0 0 1px rgba(0,0,0, 0.05)',
                'light-xs': '0 0 0 1px rgba(212,220,236, 0.05)',
                'light-sm': '0 1px 2px 0 rgba(212,220,236, 0.05)',
                light: '0 1px 3px 0 rgba(212,220,236, 0.1), 0 1px 2px 0 rgba(212,220,236, 0.06)',
                'light-md': '0 4px 6px -1px rgba(212,220,236, 0.1), 0 2px 4px -1px rgba(212,220,236, 0.06)',
                'light-lg': '0 10px 15px -3px rgba(212,220,236, 0.1), 0 4px 6px -2px rgba(212,220,236, 0.05)',
                'light-xl': '0 20px 25px -5px rgba(212,220,236, 0.1), 0 10px 10px -5px rgba(212,220,236, 0.04)',
                'light-2xl': '0 25px 50px -12px rgba(212,220,236, 0.25)',
                'light-3xl': '0 35px 60px -15px rgba(212,220,236, 0.3)',
                pop: '0 0 2.25rem #d4dcec',
                'pop-less': '0 0 1rem #d4dcec',
                'pop-lesser': '0 0 .5rem #d4dcec',
                'pop-least': '0 0 .25rem #d4dcec',
                'dark-overlay': '-5px 10px 13px 3px rgba(0,0,0,0.3)',
                'dark-overlay-gray': '-5px 10px 13px 3px rgba(26, 32, 44, .5)',
                'overlay-inner': 'inset 0 1px 5px 0 rgba(0, 0, 0, 0.3)',
                'next-nav': 'rgba(0 0 0 / 35%) 0px 7px 32px',
            },
            width: {
                70: '18rem',
                74: '22rem',
                78: '26rem',
                82: '28rem',
                86: '30rem',
            },
            spacing: {
                70: '18rem',
                74: '22rem',
                78: '26rem',
                82: '28rem',
                86: '30rem',
            },
        },
    },
    variants: {
        boxShadow: ['responsive', 'hover', 'focus', 'group-focus', 'dark'],
        backgroundColor: ['responsive', 'hover', 'focus', 'dark', 'dark-hover', 'dark-group-hover', 'dark-even', 'dark-odd'],
        borderColor: ['responsive', 'hover', 'focus', 'dark', 'dark-disabled', 'dark-focus', 'dark-focus-within'],
        border: ['hover', 'focus', 'dark', 'dark-disabled', 'dark-focus'],
        textColor: ['responsive', 'hover', 'focus', 'dark', 'dark-hover', 'dark-active', 'dark-placeholder'],
        maxWidth: ['responsive', 'hover', 'focus'],
    },
    plugins: [require('@tailwindcss/forms')],
};
