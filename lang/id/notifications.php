<?php

declare(strict_types=1);

/*
 * Teks notifikasi, dipisah dari kode supaya perubahan kata tidak butuh
 * perubahan kode (dokumen 13).
 *
 * Aturan penulisan ada di dokumen 13 §6: sapa dengan nama, satu pesan satu
 * tujuan, selalu sebut kode pesanan, sebut tenggat dalam hari, maksimal dua
 * emoji, dan jangan menjanjikan hal yang tidak dilakukan sistem.
 */

return [

    'whatsapp' => [

        'paid' => <<<'TEKS'
        Terima kasih :client_name, pembayaran untuk pesanan :code sudah kami terima. ✅

        Langkah berikutnya, silakan isi data undangan di tautan ini:
        :intake_url

        Tautan berlaku sampai :expires_at. Data tersimpan otomatis, jadi boleh diisi bertahap.

        Kalau ada yang perlu ditanyakan, balas pesan ini saja.
        TEKS,

        'intake_reminder' => <<<'TEKS'
        Halo :client_name, mengingatkan pesanan :code.

        Data undangan masih menunggu untuk dilengkapi:
        :intake_url

        Baru terisi :completed dari :total langkah. Yang belum: :missing_steps.

        Acara :couple tinggal :days_to_event hari lagi, jadi makin cepat datanya masuk makin lega waktu pengerjaannya.
        TEKS,

        'review_ready' => <<<'TEKS'
        Halo :client_name, undangan :couple sudah selesai kami susun. 🎉

        Silakan dicek di sini:
        :review_url

        Kalau ada yang perlu diperbaiki, tekan tombol "Minta Revisi" di bagian yang bersangkutan — lebih mudah daripada dijelaskan lewat chat.

        Jatah revisi paket :package: :revisions_left dari :revisions_quota.
        TEKS,

        'published' => <<<'TEKS'
        Undangan :couple sudah aktif. 🎊

        Link undangan:
        :invitation_url

        Untuk membagikan ke tamu dengan nama masing-masing, gunakan halaman ini:
        :guest_share_url

        Masa aktif sampai :expires_at. Terima kasih sudah mempercayakan undangannya kepada kami.
        TEKS,

    ],

    'labels' => [
        'paid' => 'Konfirmasi pembayaran & tautan isi data',
        'intake_reminder' => 'Pengingat isi data',
        'review_ready' => 'Undangan siap dicek',
        'published' => 'Undangan sudah terbit',
    ],

    'email' => [
        'new_order' => [
            'subject' => '[UndanganKu] Pesanan baru :code — :couple',
            'heading' => 'Pesanan baru masuk',
        ],
        'data_received' => [
            'subject' => 'Data undangan :couple sudah masuk',
            'heading' => 'Data dari customer sudah lengkap',
        ],
        'revision_requested' => [
            'subject' => 'Ada :count catatan revisi untuk :code',
            'heading' => 'Customer minta revisi',
        ],
        'approved' => [
            'subject' => 'Undangan :code disetujui customer',
            'heading' => 'Siap diterbitkan',
        ],
        'event_soon' => [
            'subject' => '7 hari menuju acara :couple — rekap kehadiran',
            'heading' => 'Acara tinggal seminggu lagi',
        ],
        'expiring_soon' => [
            'subject' => 'Masa aktif undangan :code berakhir :expires_at',
            'heading' => 'Masa aktif hampir habis',
        ],
        'intake_stalled' => [
            'subject' => 'Pesanan :code belum ada datanya sejak :days hari lalu',
            'heading' => 'Pesanan tertahan',
        ],
    ],

    'footer' => 'Email ini dikirim otomatis oleh sistem UndanganKu. Kode pesanan :code.',

];
