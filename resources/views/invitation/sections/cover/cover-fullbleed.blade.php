@php
    $date = app(\App\Services\Invitation\InvitationDate::class);
    $primary = $ctx->primaryEvent;
@endphp
<section id="{{ $ctx->anchor('cover') }}" class="uk-cover uk-cover--fullbleed uk-overlay--{{ $o['overlay_gradient'] ?? 'bottom' }}"
         style="--uk-overlay-opacity: {{ (float) ($o['overlay_opacity'] ?? 0.3) }}">

    <div class="uk-cover__media">
        @include('invitation.partials.img', [
            'media' => $ctx->cover, 'width' => 800, 'priority' => true,
            'alt' => $ctx->coupleLabel(), 'class' => 'uk-cover__img',
        ])
    </div>

    <div class="uk-cover__body uk-align--{{ $o['text_align'] ?? 'left' }}">
        <h1 class="uk-cover__names uk-cover__names--inline">{{ $ctx->coupleLabel($o['separator'] ?? '&') }}</h1>

        @if ($primary)
            <p class="uk-cover__date">{{ $date->format($primary->startsAtLocal(), $o['date_format'] ?? 'numeric') }}</p>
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
    </div>
</section>
