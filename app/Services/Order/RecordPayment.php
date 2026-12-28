<?php

declare(strict_types=1);

namespace App\Services\Order;

use App\Models\Order;
use App\Models\PaymentRecord;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/**
 * Pencatatan pembayaran manual.
 *
 * Dipakai dua pemanggil — catatan bayar biasa dan perpanjangan masa
 * aktif — supaya aturan penyimpanan bukti transfer hanya ada di satu
 * tempat.
 */
class RecordPayment
{
    /**
     * @param  array{amount: int, method: string, paid_at: string, note?: string|null}  $data
     */
    public function handle(Order $order, array $data, User $by, ?UploadedFile $proof = null): PaymentRecord
    {
        /*
         * Bukti transfer memuat nama dan nomor rekening pelanggan, jadi
         * disimpan di disk privat — bukan storage/app/public yang bisa
         * dibuka siapa saja yang menebak pathnya.
         */
        $proofPath = $proof?->store("bukti/{$order->id}", 'local') ?: null;

        return $order->payments()->create([
            'amount' => $data['amount'],
            'method' => $data['method'],
            'paid_at' => $data['paid_at'],
            'proof_path' => $proofPath,
            'recorded_by' => $by->id,
            'note' => $data['note'] ?? null,
        ]);
    }
}
