@php
    $items = collect((array) $ctx->setting('protocol', []))
        ->map(fn ($item) => is_string($item) ? trim($item) : null)
        ->filter()
        ->values();
@endphp

<section id="{{ $ctx->anchor('protocol') }}" class="uk-section uk-protocol">
    <h2 class="uk-section__title uk-reveal">{{ __('invitation.protocol.title') }}</h2>

    <ul class="uk-protocol__list uk-reveal">
        @foreach ($items as $item)
            <li class="uk-protocol__item">{{ $item }}</li>
        @endforeach
    </ul>
</section>
