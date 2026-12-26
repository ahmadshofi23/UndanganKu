@php
    $stream = (array) $ctx->setting('livestream', []);
    $url = $stream['url'] ?? null;
    $platform = $stream['platform'] ?? null;
    $note = $stream['note'] ?? null;
    $startsAt = filled($stream['starts_at'] ?? null)
        ? \Illuminate\Support\Carbon::parse($stream['starts_at'])
        : null;
@endphp

<section id="{{ $ctx->anchor('livestream') }}" class="uk-section uk-livestream uk-livestream--card">
    <h2 class="uk-section__title uk-reveal">{{ __('invitation.livestream.title') }}</h2>

    <div class="uk-livestream__card uk-reveal">
        <p class="uk-livestream__lead">{{ __('invitation.livestream.lead') }}</p>

        @if (($o['show_schedule'] ?? true) && $startsAt !== null)
            <p class="uk-livestream__schedule">{{ $startsAt->translatedFormat('l, j F Y · H.i') }}</p>
        @endif

        @if (filled($note))
            <p class="uk-livestream__note">{{ $note }}</p>
        @endif

        <a class="uk-btn uk-btn--primary uk-livestream__btn" href="{{ $url }}"
           target="_blank" rel="noopener nofollow">
            {{ __('invitation.livestream.watch') }}
            @if (($o['platform_label'] ?? true) && filled($platform))
                <span class="uk-livestream__platform">{{ $platform }}</span>
            @endif
        </a>
    </div>
</section>
