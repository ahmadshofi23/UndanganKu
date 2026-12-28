<?php

declare(strict_types=1);

namespace App\Services\Dns;

/**
 * Pembungkus tipis di atas dns_get_record.
 *
 * Ada supaya verifikasi domain bisa diuji tanpa menyentuh resolver
 * sungguhan: test mengikat FakeDnsLookup ke container.
 */
class DnsLookup
{
    /** @return list<string> */
    public function txt(string $name): array
    {
        $records = @dns_get_record($name, DNS_TXT);

        if ($records === false) {
            return [];
        }

        $nilai = [];

        foreach ($records as $record) {
            /*
             * "entries" dipakai, bukan "txt": TXT yang lebih panjang dari
             * 255 karakter dipecah DNS jadi beberapa potongan, dan PHP
             * menaruh potongan itu di entries sementara txt sudah
             * digabung. Token kita pendek, tapi record lain milik pemilik
             * domain belum tentu — dan yang rusak hanya akan terlihat
             * sebagai "verifikasi gagal" tanpa sebab.
             */
            foreach ($record['entries'] ?? [$record['txt'] ?? ''] as $entry) {
                if (is_string($entry) && $entry !== '') {
                    $nilai[] = $entry;
                }
            }
        }

        return $nilai;
    }
}
