import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css',
                'resources/js/app.js',
                'resources/css/karyawan_admin_pusat.css',
                'resources/css/absensi_admin_pusat.css',
            'resources/css/penjualan-pusat.css',
            'resources/css/masukan-cabang.css',
            ],
            refresh: true,
        }),
    ],
});
