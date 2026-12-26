@php
    $names = collect((array) $ctx->setting('turut_mengundang', []))
        ->map(fn ($name) => is_string($name) ? trim($name) : null)
        ->filter()
        ->values();
@endphp

<section id="{{ $ctx->anchor('turut_mengundang') }}"
         class="uk-section uk-turut uk-turut--columns"
         data-columns="{{ $o['columns'] ?? 2 }}">

    <h2 class="uk-section__title uk-reveal">
        {{ $o['title'] ?? __('invitation.turut.title') }}
    </h2>

    <ul class="uk-turut__list uk-reveal">
        @foreach ($names as $name)
            <li class="uk-turut__item">{{ $name }}</li>
        @endforeach
    </ul>
</section>
