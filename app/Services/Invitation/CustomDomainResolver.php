<?php

declare(strict_types=1);

namespace App\Services\Invitation;

use App\Models\InvitationDomain;
use Illuminate\Support\Facades\Cache;

/**
 * Mencari undangan dari header Host.
 *
 * Dipanggil di setiap permintaan, termasuk yang datang ke host
 * aplikasi sendiri, jadi jalur umumnya harus murah.
 */
class CustomDomainResolver
{
    /** Cukup pendek supaya pencabutan domain tidak menggantung lama. */
    private const TTL_SECONDS = 300;

    /** Mengembalikan slug undangan, atau null bila host ini bukan domain kustom. */
    public function slugFor(string $host): ?string
    {
        $host = HostNormalizer::normalize($host);

        /*
         * Jalur umum, dan satu-satunya yang penting kecepatannya: host
         * aplikasi sendiri tidak pernah boleh jadi domain kustom, jadi
         * tidak perlu menyentuh cache apalagi basis data.
         */
        if ($host === null || HostNormalizer::reserved($host)) {
            return null;
        }

        return Cache::remember(
            self::key($host),
            self::TTL_SECONDS,
            fn () => InvitationDomain::query()
                ->where('host', $host)
                ->whereNotNull('verified_at')
                ->with('invitation')
                ->first()
                ?->invitation->slug,
        );
    }

    /** Dipanggil setiap kali domain diverifikasi, diubah atau dihapus. */
    public function forget(string $host): void
    {
        $bersih = HostNormalizer::normalize($host);

        if ($bersih !== null) {
            Cache::forget(self::key($bersih));
        }
    }

    private static function key(string $host): string
    {
        return 'domain:'.$host;
    }
}
