<?php

declare(strict_types=1);

namespace App\Enums;

enum IntakeStep: string
{
    case Persons = 'persons';
    case Events = 'events';
    case Gallery = 'gallery';
    case Story = 'story';
    case Gift = 'gift';
    case Music = 'music';
    case Guests = 'guests';
    case Settings = 'settings';

    public function label(): string
    {
        return match ($this) {
            self::Persons => 'Mempelai',
            self::Events => 'Acara',
            self::Gallery => 'Foto',
            self::Story => 'Perjalanan Cinta',
            self::Gift => 'Hadiah',
            self::Music => 'Musik',
            self::Guests => 'Daftar Tamu',
            self::Settings => 'Pengaturan',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Persons => 'Nama dan data kedua mempelai beserta orang tua.',
            self::Events => 'Kapan dan di mana acaranya berlangsung.',
            self::Gallery => 'Foto sampul dan galeri.',
            self::Story => 'Cerita perjalanan Anda berdua, kalau ingin ditampilkan.',
            self::Gift => 'Rekening atau alamat untuk tamu yang ingin mengirim hadiah.',
            self::Music => 'Lagu latar undangan.',
            self::Guests => 'Daftar tamu, bisa ditempel sekaligus.',
            self::Settings => 'Pilihan tampilan dan fitur undangan.',
        };
    }

    /**
     * Langkah yang boleh dilewati (dokumen 08 §3).
     *
     * Bukan sekadar kenyamanan: memaksa cerita cinta atau nomor rekening
     * membuat customer berhenti di tengah jalan dan menyetor datanya lewat
     * WhatsApp lagi — yang justru ingin dihapus oleh portal ini.
     */
    public function isOptional(): bool
    {
        return in_array($this, [self::Story, self::Gift, self::Guests, self::Music], strict: true);
    }

    /** @return array<int, self> */
    public static function ordered(): array
    {
        return self::cases();
    }
}
