@php
    $items = collect($o['items'] ?? [])->filter(fn (string $key) => $ctx->hasSection($key))->take(5);
@endphp
@if ($items->isNotEmpty())
    <nav class="uk-bottomnav uk-bottomnav--pill" data-uk-bottomnav aria-label="Navigasi undangan">
        @foreach ($items as $key)
            <a class="uk-bottomnav__item" href="#{{ $ctx->anchor($key) }}" data-target="{{ $ctx->anchor($key) }}">
                <span>{{ __("invitation.nav.$key") }}</span>
            </a>
        @endforeach
    </nav>
@endif
