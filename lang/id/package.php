<?php

declare(strict_types=1);

/*
 * Nama fitur paket yang dibaca pelanggan. Kunci jsonb-nya teknis
 * (`qr_checkin`), jadi harus diterjemahkan sebelum tampil di etalase.
 */
return [
    'features' => [
        'video' => 'Video di undangan',
        'qr_checkin' => 'QR check-in tamu',
        'custom_music' => 'Lagu pilihan sendiri',
        'custom_domain' => 'Domain sendiri',
        'guest_tracking' => 'Pelacakan tamu',
        'remove_watermark' => 'Tanpa label UndanganKu',
    ],
];
