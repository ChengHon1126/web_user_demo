import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import fg from 'fast-glob';
import { viteStaticCopy } from 'vite-plugin-static-copy';

const inputs = fg.sync([
  'resources/js/**/*.js',
  'resources/css/**/*.css',
]);

export default defineConfig({
    server: {
        hmr: false,
        watch: {
            usePolling: true,
        }
    },
    plugins: [
        laravel({
            input: inputs,
            refresh: true,
        }),
        vue(),
    ],
    build: {
        rollupOptions: {
            output: {
                entryFileNames: '[hash].js',
                chunkFileNames: '[hash].js',
                assetFileNames: assetInfo => {
                    /* if (/\.(woff2?|ttf|eot|otf)$/i.test(assetInfo.name)) {
                        return 'webfonts/[name][extname]';
                    } */
                    if (/\.(js|css)$/i.test(assetInfo.name)) {
                        return '[hash][extname]';
                    }                    
                    if (assetInfo.name.endsWith('.mjs')) {
                        return 'assets/[name]-[hash][extname]';
                    }
                    return '[name][extname]';
                }
            }
        },
    },
    define: {
        __VUE_OPTIONS_API__: true, // 開啟 Options API (如果有需要)
        __VUE_PROD_DEVTOOLS__: false, // 生產環境關掉 devtools
        __VUE_PROD_HYDRATION_MISMATCH_DETAILS__: false, // 預設 false
    },
    resolve: {
        alias: {
            'vue': 'vue/dist/vue.esm-bundler.js'
        }
    },
});
