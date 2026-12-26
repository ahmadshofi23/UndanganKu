<?php

declare(strict_types=1);

return [
    /*
     * Halaman kita hidup di resources/js/app/Pages, bukan di lokasi bawaan
     * resources/js/pages. Tanpa ini assertInertia() tidak bisa memverifikasi
     * bahwa komponennya benar-benar ada — dan verifikasi itulah yang
     * menangkap salah ketik nama komponen sebelum sampai ke pengguna.
     */
    'pages' => [
        'paths' => [
            resource_path('js/app/Pages'),
        ],

        'extensions' => ['vue'],
    ],

    'testing' => [
        'ensure_pages_exist' => true,
    ],
];
