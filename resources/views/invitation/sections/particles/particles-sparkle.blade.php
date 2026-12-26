@php
    /*
     * Jumlahnya dibatasi di PHP, bukan di CSS: dokumen 06 mematok maksimal 18
     * elemen, dan angka itu harus benar di HTML yang terkirim, bukan sekadar
     * di gaya yang bisa ditimpa tema.
     */
    $count = match ($o['density'] ?? 'low') {
        'high' => 18,
        'medium' => 12,
        default => 7,
    };
@endphp

{{-- Animasi CSS murni, tanpa canvas dan tanpa requestAnimationFrame. Mati
     sendiri saat prefers-reduced-motion aktif atau layar di bawah 360 px —
     keduanya diatur di invitation.css, bukan di skrip. --}}
<div class="uk-particles uk-particles--sparkle" aria-hidden="true" data-density="{{ $o['density'] ?? 'low' }}">
    @for ($i = 0; $i < $count; $i++)
        <span class="uk-particles__bit" style="--i: {{ $i }}"></span>
    @endfor
</div>
