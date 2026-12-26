@php
    $items = collect((array) $ctx->setting('protocol', []))
        ->map(fn ($item) => is_string($item) ? trim($item) : null)
        ->filter()
        ->values();
@endphp

{{-- Ikonnya dekoratif dan ditandai aria-hidden; teksnya yang membawa makna,
     karena satu simbol jarang dibaca sama oleh semua orang. --}}
<section id="{{ $ctx->anchor('protocol') }}" class="uk-section uk-protocol uk-protocol--icons">
    <h2 class="uk-section__title uk-reveal">{{ __('invitation.protocol.title') }}</h2>

    <ul class="uk-protocol__list uk-reveal">
        @foreach ($items as $item)
            <li class="uk-protocol__item">
                <span class="uk-protocol__icon" aria-hidden="true">&#10003;</span>
                <span>{{ $item }}</span>
            </li>
        @endforeach
    </ul>
</section>
