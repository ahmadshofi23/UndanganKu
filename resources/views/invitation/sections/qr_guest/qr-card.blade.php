@php
    /** @var \App\Services\Invitation\RenderContext $ctx */
    $guest = $ctx->guest?->guest;

    /*
     * Section ini hanya lolos `requires` untuk tamu terdaftar, tapi
     * partial tetap menjaga dirinya sendiri: dipanggil dari pratinjau
     * builder tanpa tamu, tanpa penjagaan ini ia akan melempar.
     */
    $qr = $guest === null
        ? null
        : app(\App\Services\Guest\GuestQr::class)->svg($guest);
@endphp

@if ($qr)
    <section id="{{ $ctx->anchor('qr_guest') }}" class="uk-section uk-qr">
        <h2 class="uk-section__title uk-reveal">{{ __('invitation.qr_guest.title') }}</h2>

        <div class="uk-qr__card uk-reveal">
            {{--
                Plat putih dengan modul hampir hitam, bukan warna tema.
                QR sage di atas krem punya kontras yang cantik dan tidak
                terbaca pemindai — dan kegagalannya baru ketahuan di pintu
                masuk, saat antrean sudah mengular.
            --}}
            <div class="uk-qr__code">{!! $qr !!}</div>

            <p class="uk-qr__name">{{ $guest->name }}</p>

            @if ($guest->quota > 1)
                <p class="uk-qr__meta">
                    {{ __('invitation.qr_guest.quota', ['count' => $guest->quota]) }}
                </p>
            @endif
        </div>

        @if ($o['show_instruction'] ?? true)
            <p class="uk-qr__instruction uk-reveal">
                {{ __('invitation.qr_guest.instruction') }}
            </p>
        @endif
    </section>
@endif
