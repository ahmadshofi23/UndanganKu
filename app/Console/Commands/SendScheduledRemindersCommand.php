<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Mail\AdminOrderNotification;
use App\Models\Order;
use App\Models\OrderReminder;
use App\Services\Notification\CustomerMessages;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

/**
 * Pengingat terjadwal untuk pesanan yang tertahan (dokumen 13 §1).
 *
 * Dijalankan harian. Setiap jenis pengingat hanya dikirim sekali per
 * pesanan, dicatat di `order_reminders` — tanpa itu perintah ini akan
 * mengirim pesan yang sama setiap hari.
 *
 * Setelah H+14 sistem berhenti dan menyerahkannya ke admin: pesanan yang
 * diam dua minggu tidak akan dihidupkan oleh pengingat otomatis kelima,
 * dan terus mengirim hanya membuat customer memblokir nomornya.
 */
class SendScheduledRemindersCommand extends Command
{
    protected $signature = 'undanganku:kirim-pengingat {--dry-run : Tampilkan saja, jangan kirim}';

    protected $description = 'Kirim pengingat untuk pesanan yang datanya belum masuk';

    /** Hari setelah masuk waiting_data → jenis pengingat. */
    private const STALLED_STEPS = [
        3 => 'intake_h3',
        7 => 'intake_h7',
        14 => 'intake_h14',
    ];

    public function handle(CustomerMessages $messages): int
    {
        $admin = config('undanganku.admin_email');
        $dry = (bool) $this->option('dry-run');
        $sent = 0;
        $sent += $this->stalledIntake($admin, $dry, $messages);
        $sent += $this->upcomingEvents($admin, $dry);
        $sent += $this->expiringInvitations($admin, $dry);

        $this->info($dry ? 'Selesai (dry-run, tidak ada yang dikirim).' : "Selesai. {$sent} pengingat dikirim.");

        return self::SUCCESS;
    }

    /** Pesanan yang datanya belum masuk. */
    private function stalledIntake(mixed $admin, bool $dry, CustomerMessages $messages): int
    {
        $sent = 0;

        foreach ($this->stalled() as $order) {
            $days = $this->daysWaiting($order);

            if ($days === null) {
                continue;
            }

            // Ambil tonggak terbesar yang sudah terlewati, bukan yang persis
            // sama: perintah yang tidak berjalan sehari tidak boleh membuat
            // sebuah pengingat terlewat selamanya.
            $kind = null;
            $step = 0;

            foreach (self::STALLED_STEPS as $threshold => $candidate) {
                if ($days >= $threshold) {
                    $kind = $candidate;
                    $step = $threshold;
                }
            }

            if ($kind === null || $this->alreadySent($order, $kind)) {
                continue;
            }

            $this->line("{$order->code}: {$days} hari menunggu data → {$kind}");

            if ($dry) {
                continue;
            }

            if (is_string($admin) && $admin !== '') {
                Mail::to($admin)->send(new AdminOrderNotification(
                    $order,
                    'intake_stalled',
                    ['days' => (string) $days],
                    $this->body($order, $step, $messages),
                ));
            }

            OrderReminder::query()->create([
                'order_id' => $order->id,
                'kind' => $kind,
                'sent_at' => now(),
            ]);

            $sent++;
        }

        return $sent;
    }

    /**
     * Acara yang tinggal tujuh hari lagi.
     *
     * Dikirim sekali saja: pengingat kedua tentang acara yang sama hanya
     * jadi kebisingan di minggu tersibuk customer.
     */
    private function upcomingEvents(mixed $admin, bool $dry): int
    {
        $orders = Order::query()
            ->with(['client', 'package', 'invitation.persons', 'reminders'])
            ->where('status', OrderStatus::Published)
            ->whereBetween('event_date', [now()->toDateString(), now()->addDays(7)->toDateString()])
            ->get();

        return $this->notifyOnce($orders, 'event_soon', $admin, $dry, fn (Order $order) => [
            'Acara tinggal '.max(0, (int) $order->daysToEvent()).' hari lagi. '
                .'Rekap kehadiran bisa dilihat di dashboard tamu.',
            [],
        ]);
    }

    /** Undangan yang masa aktifnya habis dalam tujuh hari. */
    private function expiringInvitations(mixed $admin, bool $dry): int
    {
        $orders = Order::query()
            ->with(['client', 'package', 'invitation.persons', 'reminders'])
            ->where('status', OrderStatus::Published)
            ->whereHas('invitation', fn (Builder $query) => $query
                ->whereNotNull('expires_at')
                ->whereBetween('expires_at', [now(), now()->addDays(7)]))
            ->get();

        return $this->notifyOnce($orders, 'expiring_soon', $admin, $dry, fn (Order $order) => [
            'Masa aktif undangan hampir habis. Tawarkan perpanjangan sebelum '
                .'tautannya berhenti bisa dibuka tamu.',
            ['expires_at' => $order->invitation?->expires_at?->translatedFormat('j F Y') ?? '-'],
        ]);
    }

    /**
     * Kirim satu jenis pengingat untuk tiap pesanan, sekali saja.
     *
     * @param  Collection<int, Order>  $orders
     * @param  callable(Order): array{0: string, 1: array<string, string>}  $compose
     */
    private function notifyOnce(
        Collection $orders,
        string $kind,
        mixed $admin,
        bool $dry,
        callable $compose,
    ): int {
        $sent = 0;

        foreach ($orders as $order) {
            if ($this->alreadySent($order, $kind)) {
                continue;
            }

            [$body, $extra] = $compose($order);

            $this->line("{$order->code}: {$kind}");

            if ($dry) {
                continue;
            }

            if (is_string($admin) && $admin !== '') {
                Mail::to($admin)->send(new AdminOrderNotification($order, $kind, $extra, $body));
            }

            OrderReminder::query()->create([
                'order_id' => $order->id,
                'kind' => $kind,
                'sent_at' => now(),
            ]);

            $sent++;
        }

        return $sent;
    }

    /** @return Collection<int, Order> */
    private function stalled(): Collection
    {
        return Order::query()
            ->with(['client', 'package', 'invitation.persons', 'reminders'])
            ->where('status', OrderStatus::WaitingData)
            ->whereHas('invitation')
            ->get();
    }

    /** Berapa hari sejak pesanan masuk waiting_data. */
    private function daysWaiting(Order $order): ?int
    {
        $since = $order->events()
            ->where('to_status', OrderStatus::WaitingData)
            ->latest('created_at')
            ->value('created_at');

        return $since === null
            ? null
            : (int) $since->startOfDay()->diffInDays(now()->startOfDay(), absolute: false);
    }

    private function alreadySent(Order $order, string $kind): bool
    {
        return $order->reminders->contains('kind', $kind);
    }

    private function body(Order $order, int $step, CustomerMessages $messages): string
    {
        $text = $step >= 14
            ? 'Pesanan ini sudah dua minggu menunggu data dan belum ada perkembangan. '
                .'Sistem berhenti mengirim pengingat; silakan hubungi customer langsung.'
            : 'Data undangan belum masuk. Pesan pengingat untuk customer sudah siap di dashboard.';

        $reminder = $messages->build($order, 'intake_reminder');

        return $reminder === null
            ? $text
            : $text."\n\nTeks pengingat yang bisa dikirim:\n\n".$reminder['text'];
    }
}
