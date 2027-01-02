import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    server: {
        hmr: {
            host: 'localhost'
        },
        host: '0.0.0.0',
        watch: {
            ignored: ['**/storage/framework/views/**', '**/vendor/**']
        },
        
    },
    plugins: [
        laravel({
            input: ['resources/assets/css/tailwind.css',
                'resources/assets/css/verseCardCreator.css',
                'resources/assets/css/pericope.css',
                'resources/assets/css/greekReading.css',
                'resources/assets/css/home.css',
                'resources/assets/less/app.less',
                'resources/assets/js/app.js',
                'resources/assets/js/editor-media-move.js',
                'resources/assets/js/commentary-status-polling.js',
                'resources/assets/js/verseCardCreator.js',
                'resources/assets/js/pages/home.js',
                'resources/assets/js/pages/translation.js',
                'resources/assets/js/pages/verses.js',
                'resources/assets/js/pages/print.js',
                'resources/assets/js/pages/search.js',
                'resources/assets/js/pages/greekWord.js',
                'resources/assets/js/pages/greekReading.js',
                'resources/assets/js/pages/hebrewText.js',
                'resources/assets/js/pages/hebrewReading.js',
                'resources/assets/js/pages/kaldi1626.js',
                'resources/assets/js/pages/pericope.js',
                'resources/assets/js/pages/pictureList.js',
            ],
            assets: ['resources/assets/img/home/*.webp', 'resources/assets/img/kaldi1626/*.webp', 'resources/assets/img/hebrew/*.webp', 'resources/assets/img/greek/*.webp'],
            refresh: true,
        }),
    ],
});