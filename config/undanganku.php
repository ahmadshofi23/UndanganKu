<?php

declare(strict_types=1);

return [
    /*
    |---------------------------------------------------------------------
    | Kontak & pemesanan
    |---------------------------------------------------------------------
    */
    'whatsapp_admin' => env('WHATSAPP_ADMIN', ''),

    /*
    |---------------------------------------------------------------------
    | Undangan
    |---------------------------------------------------------------------
    */
    'default_duration_days' => (int) env('INVITATION_DEFAULT_DURATION_DAYS', 365),
    'slug_reservation_hours' => (int) env('SLUG_RESERVATION_HOURS', 48),

    /*
    |---------------------------------------------------------------------
    | Magic link (dokumen 12 §1)
    |---------------------------------------------------------------------
    */
    'magic_link_ttl_days' => (int) env('MAGIC_LINK_TTL_DAYS', 30),
    'review_link_ttl_days' => (int) env('REVIEW_LINK_TTL_DAYS', 14),

    /*
    |---------------------------------------------------------------------
    | Media (dokumen 11 §2)
    |---------------------------------------------------------------------
    */
    'media_disk' => env('MEDIA_DISK', 'public'),
    'image_variants' => [400, 800, 1200],
    'image_quality' => 82,
    'og_image_size' => [1200, 630],
    'max_image_bytes' => 10 * 1024 * 1024,
    'max_audio_bytes' => 8 * 1024 * 1024,

    'static_maps_key' => env('STATIC_MAPS_KEY'),

    /*
    |---------------------------------------------------------------------
    | Slug terlarang (dokumen 04 §8)
    |---------------------------------------------------------------------
    */
    'reserved_slugs' => [
        'admin', 'api', 'tema', 'themes', 'paket', 'packages', 'pesan', 'order',
        'cek-pesanan', 'isi', 'review', 'scan', 'demo', 'login', 'logout',
        'register', 'password', 'email', 'storage', 'assets', 'build', 'images',
        'img', 'css', 'js', 'favicon.ico', 'robots.txt', 'sitemap.xml',
        'well-known', 'uk', 'undanganku', 'blog', 'kontak', 'tentang',
        'privasi', 'syarat',
    ],

    /*
    |---------------------------------------------------------------------
    | Retensi (dokumen 12 §10)
    |---------------------------------------------------------------------
    */
    'retention' => [
        'visits_days' => 90,
        'soft_deleted_days' => 30,
        'cold_storage_days' => 180,
    ],
];
