@php
    $text = $ctx->setting('opening_text');
    $source = $ctx->setting('opening_source');
@endphp
@if ($text)
    <section id="{{ $ctx->anchor('opening') }}" class="uk-section uk-opening uk-opening--plain">
        <div class="uk-reveal">
            <p class="uk-opening__text">{{ $text }}</p>
            @if ($source && ($o['show_source'] ?? true))
                <p class="uk-opening__source">{{ $source }}</p>
            @endif
        </div>
    </section>
@endif
