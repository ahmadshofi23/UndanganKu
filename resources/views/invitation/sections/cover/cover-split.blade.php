@php
    $date = app(\App\Services\Invitation\InvitationDate::class);
    $primary = $ctx->primaryEvent;
@endphp
<section id="{{ $ctx->anchor('cover') }}" class="uk-cover uk-cover--split uk-overlay--none">
    {{-- Foto mengisi separuh atas, teks separuh bawah: tidak ada overlay,
         jadi kontras teks tidak bergantung pada terang-gelapnya foto. --}}
    <div class="uk-cover__half-media">
        @include('invitation.partials.img', [
            'media' => $ctx->cover, 'width' => 800, 'priority' => true,
            'alt' => $ctx->coupleLabel(), 'class' => 'uk-cover__img',
        ])
    </div>

    <div class="uk-cover__half-body uk-cover__body">
        <p class="uk-cover__kicker">{{ $o['kicker'] ?? 'The Wedding Of' }}</p>
        <h1 class="uk-cover__names uk-cover__names--inline">{{ $ctx->coupleLabel() }}</h1>

        @if ($primary)
            <p class="uk-cover__date">{{ $date->format($primary->startsAtLocal(), $o['date_format'] ?? 'long') }}</p>
        @endif

        <div class="uk-cover__guest">
            <p class="uk-cover__salutation">{{ $o['salutation_label'] ?? __('invitation.salutation') }}</p>
            <p class="uk-cover__guest-name">{{ $ctx->guestName() }}</p>
            @if ($ctx->disclaimer())<p class="uk-cover__disclaimer">{{ $ctx->disclaimer() }}</p>@endif
        </div>

        <button type="button" class="uk-btn uk-btn--primary uk-cover__open" data-uk-open>
            {{ $o['button_label'] ?? __('invitation.open_button') }}
        </button>
    </div>
</section>
