<?php

declare(strict_types=1);

namespace App\Services\Invitation;

use App\Models\InvitationDomain;
use App\Services\Dns\DnsLookup;

class VerifyDomain
{
    public function __construct(private readonly DnsLookup $dns) {}

    /**
     * Mencari token di record TXT domainnya.
     *
     * Dicek ulang tiap kali dipanggil, juga untuk domain yang sudah
     * terverifikasi — tapi kegagalan tidak pernah mencabut verifikasi
     * yang sudah ada. Resolver bisa sesaat tidak menjawab, dan
     * mematikan undangan pelanggan karena satu kueri DNS meleset jauh
     * lebih merugikan daripada membiarkan domain yang recordnya sudah
     * dihapus tetap hidup sampai ada yang memeriksanya.
     */
    public function handle(InvitationDomain $domain): bool
    {
        $cocok = in_array(
            $domain->verification_token,
            array_map(trim(...), $this->dns->txt($domain->txtName())),
            strict: true,
        );

        $domain->forceFill([
            'last_checked_at' => now(),
            ...($cocok ? ['verified_at' => $domain->verified_at ?? now()] : []),
        ])->save();

        return $cocok;
    }
}
