@php
    $date = app(\App\Services\Invitation\InvitationDate::class);
    $primary = $ctx->primaryEvent;
    $opacity = (float) ($o['overlay_opacity'] ?? 0.35);
@endphp
<section id="{{ $ctx->anchor('cover') }}" class="uk-cover uk-cover--arch uk-overlay--{{ $o['overlay_gradient'] ?? 'bottom' }}"
         style="--uk-overlay-opacity: {{ $opacity }}">

    <div class="uk-cover__media">
        @include('invitation.partials.img', [
            'media' => $ctx->cover, 'width' => 800, 'priority' => true,
            'alt' => $ctx->coupleLabel(), 'class' => 'uk-cover__img',
        ])
    </div>

    <div class="uk-cover__body uk-align--{{ $o['text_align'] ?? 'center' }}">
        <p class="uk-cover__kicker">{{ $ctx->invitation->eventType->key === 'wedding' ? 'The Wedding Of' : $ctx->invitation->eventType->name }}</p>

        <h1 class="uk-cover__names">
            @foreach ($ctx->nicknames() as $i => $name)
                <span class="uk-cover__name">{{ $name }}</span>
                @if (! $loop->last)<span class="uk-cover__amp">&amp;</span>@endif
            @endforeach
        </h1>

        @if ($primary)
            <p class="uk-cover__date">{{ $date->format($primary->startsAtLocal(), $o['date_format'] ?? 'long') }}</p>
        @endif

        <div class="uk-cover__guest">
            <p class="uk-cover__salutation">{{ $o['salutation_label'] ?? __('invitation.salutation') }}</p>
            <p class="uk-cover__guest-name">{{ $ctx->guestName() }}</p>
            @if ($ctx->disclaimer())
                <p class="uk-cover__disclaimer">{{ $ctx->disclaimer() }}</p>
            @endif
        </div>

        <button type="button" class="uk-btn uk-btn--primary uk-cover__open" data-uk-open>
            {{ $o['button_label'] ?? __('invitation.open_button') }}
        </button>

        @if ($o['show_scroll_hint'] ?? true)
            <p class="uk-cover__hint" aria-hidden="true">{{ __('invitation.scroll_hint') }}</p>
        @endif
    </div>
</section>
