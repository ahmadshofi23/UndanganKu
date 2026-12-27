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

        Tautan personal untuk tiap tamu kami siapkan dan kirimkan terpisah.

        Masa aktif sampai :expires_at. Terima kasih sudah mempercayakan undangannya kepada kami.
        TEKS,

    ],

    /*
     * Versi email dari pesan yang sama.
     *
     * Ditulis terpisah, bukan memakai ulang teks WhatsApp: teks WhatsApp
     * disusun untuk ruang chat — baris pendek, emoji, tautan telanjang.
     * Dipindah apa adanya ke email, tautannya jadi baris mentah dan
     * nadanya terbaca seperti pesan yang salah kamar.
     */
    'customer_email' => [

        'paid' => [
            'subject' => 'Pembayaran diterima — lengkapi data undangan :code',
            'heading' => 'Pembayaran Anda sudah kami terima',
            'body' => <<<'TEKS'
            Terima kasih :client_name, pembayaran untuk pesanan :code sudah kami terima.

            Langkah berikutnya tinggal melengkapi data undangan. Datanya tersimpan otomatis, jadi boleh diisi bertahap — tidak harus selesai sekali duduk.

            Tautan ini berlaku sampai :expires_at.
            TEKS,
            'action' => 'Isi Data Undangan',
        ],

        'intake_reminder' => [
            'subject' => 'Pengingat: data undangan :code belum lengkap',
            'heading' => 'Data undangannya masih menunggu',
            'body' => <<<'TEKS'
            Halo :client_name, mengingatkan pesanan :code.

            Baru terisi :completed dari :total langkah. Yang belum: :missing_steps.

            Acara :couple tinggal :days_to_event hari lagi, jadi makin cepat datanya masuk makin lega waktu pengerjaannya. Tautan berlaku sampai :expires_at.
            TEKS,
            'action' => 'Lanjutkan Isi Data',
        ],

        'review_ready' => [
            'subject' => 'Undangan :couple siap Anda cek',
            'heading' => 'Undangan Anda sudah selesai disusun',
            'body' => <<<'TEKS'
            Halo :client_name, undangan :couple sudah selesai kami susun.

            Silakan dicek. Kalau ada yang perlu diperbaiki, tekan tombol "Minta Revisi" di bagian yang bersangkutan — lebih mudah daripada dijelaskan lewat chat, dan tidak ada yang terlewat.

            Jatah revisi paket :package: :revisions_left dari :revisions_quota.
            TEKS,
            'action' => 'Lihat Undangan',
        ],

        'published' => [
            'subject' => 'Undangan :couple sudah aktif',
            'heading' => 'Undangan Anda sudah aktif',
            'body' => <<<'TEKS'
            Undangan :couple sudah bisa dibagikan.

            Tautan personal untuk tiap tamu kami siapkan dan kirimkan terpisah.

            Masa aktif sampai :expires_at. Terima kasih sudah mempercayakan undangannya kepada kami.
            TEKS,
            'action' => 'Buka Undangan',
        ],

        'event_recap' => [
            'subject' => 'Rekap acara :couple',
            'heading' => 'Rekap acara :couple',
            'intro' => <<<'TEKS'
            Selamat :client_name, acara :couple sudah berlangsung kemarin. Berikut rangkuman dari undangan digitalnya.
            TEKS,
            'action' => 'Buka Halaman Undangan',
        ],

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
        'event_recap_sent' => [
            'subject' => 'Rekap acara :couple sudah dikirim ke customer',
            'heading' => 'Rekap H+1 terkirim',
        ],

        'intake_stalled' => [
            'subject' => 'Pesanan :code belum ada datanya sejak :days hari lalu',
            'heading' => 'Pesanan tertahan',
        ],
    ],

    'footer' => 'Email ini dikirim otomatis oleh sistem UndanganKu. Kode pesanan :code.',

];
