<?php

declare(strict_types=1);

namespace App\Services\Invitation;

use App\Models\Invitation;
use App\Models\InvitationExtension;
use App\Models\PaymentRecord;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ExtendInvitation
{
    public function handle(
        Invitation $invitation,
        int $days,
        User $by,
        ?PaymentRecord $payment = null,
        ?string $note = null,
    ): InvitationExtension {
        return DB::transaction(function () use ($invitation, $days, $by, $payment, $note) {
            $sebelum = $invitation->expires_at;
            $sesudah = $this->basis($sebelum)->addDays($days);

            $invitation->forceFill(['expires_at' => $sesudah])->save();

            return InvitationExtension::create([
                'invitation_id' => $invitation->id,
                'payment_record_id' => $payment?->id,
                'days' => $days,
                'from_expires_at' => $sebelum,
                'to_expires_at' => $sesudah,
                'extended_by' => $by->id,
                'note' => $note,
            ]);
        });
    }

    /**
     * Dari kapan hari-hari baru dihitung.
     *
     * Dari masa aktif yang masih berjalan, supaya perpanjangan tidak
     * memotong sisa yang sudah dibayar. Tapi dari hari ini kalau sudah
     * telanjur mati: pelanggan yang terlambat sebulan lalu membayar 30
     * hari berhak atas 30 hari hidup, bukan atas masa aktif yang sudah
     * habis separuh sebelum ia menyadarinya.
     *
     * Tanpa aturan ini, menjumlahkan begitu saja ke expires_at lama
     * membuat perpanjangan yang dibayar penuh kadang tidak menghidupkan
     * undangannya sama sekali.
     */
    private function basis(?Carbon $expiresAt): Carbon
    {
        $sekarang = Carbon::now();

        if ($expiresAt === null || $expiresAt->isBefore($sekarang)) {
            return $sekarang;
        }

        return $expiresAt->copy();
    }
}
