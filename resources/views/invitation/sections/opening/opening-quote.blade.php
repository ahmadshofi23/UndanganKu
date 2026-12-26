@php
    $text = $ctx->setting('opening_text');
    $source = $ctx->setting('opening_source');
@endphp
@if ($text)
    <section id="{{ $ctx->anchor('opening') }}" class="uk-section uk-opening uk-opening--quote">
        <blockquote class="uk-reveal">
            <p class="uk-opening__text is-italic">{{ $text }}</p>
            @if ($source)<cite class="uk-opening__source">{{ $source }}</cite>@endif
        </blockquote>
    </section>
@endif
