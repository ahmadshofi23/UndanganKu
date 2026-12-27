@php
    /** @var \App\Services\Invitation\RenderContext $ctx */
    $guest = $ctx->guest?->guest;
    $meja = $guest?->table_number;
@endphp

{{--
    Section ini hanya lolos `requires` untuk tamu yang punya nomor meja,
    tapi partial tetap menjaga dirinya sendiri: ia juga dipanggil dari
    pratinjau builder, dan tema baru bisa memasangnya sebelum ada tamu.
--}}
@if (filled($meja))
    <section id="{{ $ctx->anchor('seating') }}" class="uk-section uk-seating">
        <div class="uk-seating__card uk-reveal">
            <p class="uk-seating__label">{{ $o['label'] ?? __('invitation.seating.label') }}</p>
            <p class="uk-seating__number">{{ $meja }}</p>

            <p class="uk-seating__name">{{ $guest->name }}</p>

            @if ($guest->quota > 1)
                <p class="uk-seating__meta">
                    {{ __('invitation.seating.quota', ['count' => $guest->quota]) }}
                </p>
            @endif
        </div>

        <p class="uk-seating__hint uk-reveal">{{ __('invitation.seating.hint') }}</p>
    </section>
@endif
