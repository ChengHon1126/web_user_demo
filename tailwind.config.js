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
        './resources/**/*.{blade.php,js}'
    ],

    safelist: [
        { pattern: /btn-(xs|sm|md|lg)/ },
        { pattern: /btn-(primary|secondary|accent|error)/ },
        { pattern: /alert-(info|success|warning|error)/ },
        { pattern: /badge-(info|success|warning|error)/ },
        /* {
            pattern: /col-span-(1|2|3|4|5|6|7|8|9|10|11|12|13|14|15|16|17|18|19|20|21|22|23|24|25|26|27|28|29|30|31)/,           
            variants: ['md'],
        },
        {
            pattern: /grid-cols-(1|2|3|4|5|6|7|8|9|10|11|12|13|14|15|16|17|18|19|20|21|22|23|24|25|26|27|28|29|30|31)/,            
            variants: ['md'],
        }, */
        // col-span 基礎類別
        'col-span-1', 'col-span-2', 'col-span-3', 'col-span-4', 'col-span-5', 'col-span-6',
        'col-span-7', 'col-span-8', 'col-span-9', 'col-span-10', 'col-span-11', 'col-span-12',
        'col-span-13', 'col-span-14', 'col-span-15', 'col-span-16', 'col-span-17', 'col-span-18',
        'col-span-19', 'col-span-20', 'col-span-21', 'col-span-22', 'col-span-23', 'col-span-24',
        'col-span-25', 'col-span-26', 'col-span-27', 'col-span-28', 'col-span-29', 'col-span-30', 'col-span-31',
        
        // md: 響應式 col-span
        'md:col-span-1', 'md:col-span-2', 'md:col-span-3', 'md:col-span-4', 'md:col-span-5', 'md:col-span-6',
        'md:col-span-7', 'md:col-span-8', 'md:col-span-9', 'md:col-span-10', 'md:col-span-11', 'md:col-span-12',
        'md:col-span-13', 'md:col-span-14', 'md:col-span-15', 'md:col-span-16', 'md:col-span-17', 'md:col-span-18',
        'md:col-span-19', 'md:col-span-20', 'md:col-span-21', 'md:col-span-22', 'md:col-span-23', 'md:col-span-24',
        'md:col-span-25', 'md:col-span-26', 'md:col-span-27', 'md:col-span-28', 'md:col-span-29', 'md:col-span-30', 'md:col-span-31',
        
        // grid-cols 基礎類別
        'grid-cols-1', 'grid-cols-2', 'grid-cols-3', 'grid-cols-4', 'grid-cols-5', 'grid-cols-6',
        'grid-cols-7', 'grid-cols-8', 'grid-cols-9', 'grid-cols-10', 'grid-cols-11', 'grid-cols-12',
        'grid-cols-13', 'grid-cols-14', 'grid-cols-15', 'grid-cols-16', 'grid-cols-17', 'grid-cols-18',
        'grid-cols-19', 'grid-cols-20', 'grid-cols-21', 'grid-cols-22', 'grid-cols-23', 'grid-cols-24',
        'grid-cols-25', 'grid-cols-26', 'grid-cols-27', 'grid-cols-28', 'grid-cols-29', 'grid-cols-30', 'grid-cols-31',
        
        // md: 響應式 grid-cols
        'md:grid-cols-1', 'md:grid-cols-2', 'md:grid-cols-3', 'md:grid-cols-4', 'md:grid-cols-5', 'md:grid-cols-6',
        'md:grid-cols-7', 'md:grid-cols-8', 'md:grid-cols-9', 'md:grid-cols-10', 'md:grid-cols-11', 'md:grid-cols-12',
        'md:grid-cols-13', 'md:grid-cols-14', 'md:grid-cols-15', 'md:grid-cols-16', 'md:grid-cols-17', 'md:grid-cols-18',
        'md:grid-cols-19', 'md:grid-cols-20', 'md:grid-cols-21', 'md:grid-cols-22', 'md:grid-cols-23', 'md:grid-cols-24',
        'md:grid-cols-25', 'md:grid-cols-26', 'md:grid-cols-27', 'md:grid-cols-28', 'md:grid-cols-29', 'md:grid-cols-30', 'md:grid-cols-31',
        
        // w-[*px] 寬度類別 (100px ~ 2000px, 間隔 100px)
        'w-[100px]', 'w-[200px]', 'w-[300px]', 'w-[400px]', 'w-[500px]', 'w-[600px]', 'w-[700px]', 'w-[800px]', 'w-[900px]', 'w-[1000px]',
        'w-[1100px]', 'w-[1200px]', 'w-[1300px]', 'w-[1400px]', 'w-[1500px]', 'w-[1600px]', 'w-[1700px]', 'w-[1800px]', 'w-[1900px]', 'w-[2000px]',
        
        // md: 響應式 w-[*px]
        /* 'md:w-[100px]', 'md:w-[200px]', 'md:w-[300px]', 'md:w-[400px]', 'md:w-[500px]', 'md:w-[600px]', 'md:w-[700px]', 'md:w-[800px]', 'md:w-[900px]', 'md:w-[1000px]',
        'md:w-[1100px]', 'md:w-[1200px]', 'md:w-[1300px]', 'md:w-[1400px]', 'md:w-[1500px]', 'md:w-[1600px]', 'md:w-[1700px]', 'md:w-[1800px]', 'md:w-[1900px]', 'md:w-[2000px]',
 */
        // md: 響應式 w-[*px]
        'md:w-[100px]', 'md:w-[150px]', 'md:w-[200px]', 'md:w-[250px]', 'md:w-[300px]', 'md:w-[350px]', 'md:w-[400px]', 'md:w-[450px]', 'md:w-[500px]', 'md:w-[550px]', 'md:w-[600px]',
        'md:w-[650px]', 'md:w-[700px]', 'md:w-[750px]', 'md:w-[800px]', 'md:w-[850px]', 'md:w-[900px]', 'md:w-[950px]', 'md:w-[1000px]', 'md:w-[1050px]', 'md:w-[1100px]', 'md:w-[1150px]',
        'md:w-[1200px]', 'md:w-[1250px]', 'md:w-[1300px]', 'md:w-[1350px]', 'md:w-[1400px]', 'md:w-[1450px]', 'md:w-[1500px]', 'md:w-[1550px]', 'md:w-[1600px]', 'md:w-[1650px]', 'md:w-[1700px]',
        'md:w-[1750px]', 'md:w-[1800px]', 'md:w-[1850px]', 'md:w-[1900px]', 'md:w-[1950px]', 'md:w-[2000px]',

    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
        },
    },
    
    darkMode: ['attribute', 'data-theme'], 

    plugins: [
        forms, 
        typography,
        require('daisyui'),
    ],
    /* daisyui: {
        themes: ['cupcake', 'dark', 'light'],
    }, */

    /* daisyui: {
        themes: [
        {
            masada: {
            'color-primary': '#858cb5',
            'color-secondary': '#10b981',
            'color-accent': '#f59e0b',
            'color-neutral': '#374151',
            'color-base-100': '#ffffff',
            'color-base-200': '#f9fafb',
            'color-base-300': '#e5e7eb',
            'color-info': '#0ea5e9',
            'color-success': '#22c55e',
            'color-warning': '#f97316',
            'color-error': '#ef4444',
            },
        },
        'light',
        'dark',
        ],
    }, */
    // DaisyUI 配置
    /* daisyui: {
        themes: ["masada", "light", "dark", "cupcake"], // 包含您的自訂主題
        base: true,
        styled: true,
        utils: true,
        rtl: false,
        prefix: "",
        logs: true,
    }, */
};
