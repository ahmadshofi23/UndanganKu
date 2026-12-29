<?php

declare(strict_types=1);

namespace App\Services\Order;

use App\Enums\ActorType;
use App\Enums\OrderStatus;
use App\Events\OrderPlaced;
use App\Models\Client;
use App\Models\EventType;
use App\Models\Order;
use App\Models\Package;
use App\Models\PromoCode;
use App\Models\Theme;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Membuat pesanan dari form etalase.
 *
 * Belum ada pembayaran di web (keputusan produk): pesanan masuk berstatus
 * `inquiry` dan kelanjutannya terjadi di WhatsApp.
 */
class CreateOrder
{
    public function __construct(
        private readonly OrderCodeGenerator $codes,
    ) {}

    /** @param array<string, mixed> $data */
    public function handle(array $data): Order
    {
        return DB::transaction(function () use ($data): Order {
            $client = $this->resolveClient($data);
            $package = Package::where('slug', $data['package_slug'])->firstOrFail();
            $theme = isset($data['theme_slug'])
                ? Theme::where('slug', $data['theme_slug'])->first()
                : null;

            /*
             * Diklaim dulu, baru dipotong. Kuota promo tidak pernah
             * berkurang sebelum ini: used_count hanya dibaca isUsable()
             * dan tidak ada satu baris pun yang menaikkannya, jadi kode
             * berkuota satu bisa dipakai siapa saja berkali-kali.
             */
            $promo = $this->resolvePromo($data['promo_code'] ?? null);
            $promo = $promo !== null && $this->claimPromo($promo) ? $promo : null;
            $discount = $promo?->discountFor($package->price) ?? 0;

            $order = Order::create([
                'code' => $this->codes->generate(),
                'client_id' => $client->id,
                'package_id' => $package->id,
                'theme_id' => $theme?->id,

                /*
                 * Jenis acara dan nama panggilan disimpan terstruktur, bukan
                 * hanya sebagai teks di catatan: undangan mewajibkan jenis
                 * acara, dan admin tidak boleh menebaknya ulang.
                 */
                'event_type_id' => isset($data['event_type'])
                    ? EventType::where('key', $data['event_type'])->value('id')
                    : null,
                'party_a_nickname' => $data['party_a_nickname'] ?? null,
                'party_b_nickname' => $data['party_b_nickname'] ?? null,

                'promo_code_id' => $promo?->id,
                'requested_slug' => $data['requested_slug'] ?? null,

                /*
                 * Alamat dikunci sejak pesanan masuk supaya tidak diambil
                 * orang lain selama diskusi di WhatsApp berlangsung.
                 */
                'slug_reserved_until' => isset($data['requested_slug'])
                    ? now()->addHours((int) config('undanganku.slug_reservation_hours', 48))
                    : null,

                // Harga disalin, bukan dibaca ulang dari paket: kenaikan
                // harga nanti tidak boleh mengubah pesanan yang sudah masuk.
                'amount' => $package->price,
                'discount' => $discount,
                'total' => max(0, $package->price - $discount),

                'status' => OrderStatus::Inquiry,
                'event_date' => $data['event_date'] ?? null,
                'source' => 'web',
            ]);

            $event = $order->events()->create([
                'from_status' => null,
                'to_status' => OrderStatus::Inquiry,
                'actor_type' => ActorType::Client,
                'actor_id' => null,
                'note' => $this->inquiryNote($data),
            ]);

            /*
             * Dipicu setelah commit, bukan di sini: pendengarnya berjalan
             * di antrean, dan pekerja di proses lain belum bisa melihat
             * baris yang transaksinya belum selesai.
             */
            DB::afterCommit(fn () => OrderPlaced::dispatch($order, $event));

            return $order;
        });
    }

    /** @param array<string, mixed> $data */
    private function resolveClient(array $data): Client
    {
        $phone = (string) $data['phone'];

        // Dicari dulu, supaya pelanggan yang memesan untuk kedua kalinya
        // tidak jadi dua baris.
        $client = Client::where('phone', $phone)->first();

        if ($client === null) {
            return Client::create([
                'name' => $data['client_name'],
                'phone' => $phone,
                'email' => $data['email'] ?? null,
            ]);
        }

        // Email baru dilengkapi, tapi nama yang sudah ada tidak ditimpa:
        // admin mungkin sudah merapikannya.
        if (blank($client->email) && filled($data['email'] ?? null)) {
            $client->forceFill(['email' => $data['email']])->save();
        }

        return $client;
    }

    private function resolvePromo(?string $code): ?PromoCode
    {
        if (blank($code)) {
            return null;
        }

        $promo = PromoCode::query()
            ->whereRaw('upper(code) = ?', [mb_strtoupper($code)])
            ->first();

        return $promo?->isUsable() === true ? $promo : null;
    }

    /**
     * Mengambil satu jatah kuota, atau menolak kalau sudah habis.
     *
     * Satu pernyataan UPDATE bersyarat, bukan baca-lalu-tulis: dua
     * pemesan yang menekan tombol pada detik yang sama sama-sama lolos
     * isUsable(), dan increment biasa akan melewatkan keduanya pada
     * kode berkuota satu. Di sini yang kedua mendapat 0 baris
     * terpengaruh, lalu memesan tanpa potongan.
     */
    private function claimPromo(PromoCode $promo): bool
    {
        return PromoCode::query()
            ->whereKey($promo->id)
            ->where(fn (Builder $query) => $query
                ->whereNull('quota')
                ->orWhereColumn('used_count', '<', 'quota'))
            ->increment('used_count') === 1;
    }

    /**
     * Catatan pelanggan disimpan di jejak audit pesanan, bukan di
     * `admin_notes` — kolom itu milik admin dan tidak boleh ditulisi
     * teks bebas dari luar.
     *
     * @param  array<string, mixed>  $data
     */
    private function inquiryNote(array $data): string
    {
        $parts = array_filter([
            isset($data['party_a_nickname'], $data['party_b_nickname'])
                ? "Mempelai: {$data['party_a_nickname']} & {$data['party_b_nickname']}"
                : null,
            isset($data['event_type']) ? "Jenis acara: {$data['event_type']}" : null,
            filled($data['notes'] ?? null) ? "Catatan: {$data['notes']}" : null,
        ]);

        return $parts === [] ? 'Pesanan masuk dari web.' : implode("\n", $parts);
    }
}
