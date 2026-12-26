<?php

declare(strict_types=1);

namespace App\Services\Guest;

use App\Models\Guest;
use App\Services\Invitation\InvitationDate;

/**
 * Mengisi template pesan WhatsApp per tamu.
 *
 * Tidak ada kirim massal di sini: `wa.me` membuka satu percakapan pada satu
 * waktu, dan tanpa WhatsApp Business API tidak ada cara mengirim serentak.
 * Menjanjikannya akan membuat admin mengira tamu sudah dihubungi padahal
 * belum (dokumen 09 §6).
 */
class GuestMessageBuilder
{
    public const PLACEHOLDERS = [
        '{nama}' => 'Nama tamu',
        '{link}' => 'Tautan undangan tamu',
        '{acara}' => 'Nama acara utama',
        '{tanggal}' => 'Tanggal acara',
        '{waktu}' => 'Waktu acara',
        '{tempat}' => 'Nama tempat',
        '{mempelai}' => 'Nama kedua mempelai',
    ];

    public const DEFAULT_TEMPLATE = <<<'TXT'
        Kepada Yth. Bapak/Ibu/Saudara/i
        *{nama}*

        Dengan hormat, kami mengundang Anda untuk hadir di acara {acara} kami.

        🗓 {tanggal}
        🕑 {waktu}
        📍 {tempat}

        Detail lengkap dan konfirmasi kehadiran ada di tautan berikut:
        {link}

        Merupakan suatu kehormatan bagi kami apabila Anda berkenan hadir.

        Terima kasih,
        {mempelai}
        TXT;

    public function __construct(
        private readonly InvitationDate $dates,
    ) {}

    public function render(string $template, Guest $guest): string
    {
        $invitation = $guest->invitation;
        $event = $invitation->events->firstWhere('is_primary', true)
            ?? $invitation->events->first();

        $replacements = [
            '{nama}' => $guest->name,
            '{link}' => $guest->invitationUrl(),
            '{acara}' => $event->name ?? $invitation->title,
            '{tanggal}' => $event !== null ? $this->dates->long($event->startsAtLocal()) : '',
            '{waktu}' => $event !== null ? $this->dates->timeRange($event) : '',
            '{tempat}' => $event->venue_name ?? '',
            '{mempelai}' => $invitation->persons->pluck('nickname')->filter()->implode(' & '),
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }

    public function whatsappLink(Guest $guest, string $message): ?string
    {
        // Tanpa nomor, tautan wa.me tidak bisa menyapa siapa pun — admin
        // harus menyalin pesannya saja.
        if (blank($guest->phone)) {
            return null;
        }

        return "https://wa.me/{$guest->phone}?text=".rawurlencode($message);
    }
}
