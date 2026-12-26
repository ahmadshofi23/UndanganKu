@php
    $stream = (array) $ctx->setting('livestream', []);
    $url = $stream['url'] ?? null;
    $platform = $stream['platform'] ?? null;
    $startsAt = filled($stream['starts_at'] ?? null)
        ? \Illuminate\Support\Carbon::parse($stream['starts_at'])
        : null;
@endphp

{{-- Tidak menyematkan pemutar, hanya membuka aplikasi platformnya
     (dokumen 06). Pemutar tersemat menarik beberapa ratus kilobyte skrip
     pihak ketiga ke undangan yang anggarannya ketat. --}}
<section id="{{ $ctx->anchor('livestream') }}" class="uk-section uk-livestream">
    <h2 class="uk-section__title uk-reveal">{{ __('invitation.livestream.title') }}</h2>

    @if (($o['show_schedule'] ?? true) && $startsAt !== null)
        <p class="uk-livestream__schedule uk-reveal">
            {{ $startsAt->translatedFormat('l, j F Y · H.i') }}
        </p>
    @endif

    <a class="uk-btn uk-btn--primary uk-livestream__btn" href="{{ $url }}"
       target="_blank" rel="noopener nofollow">
        {{ __('invitation.livestream.watch') }}
        @if (($o['platform_label'] ?? true) && filled($platform))
            <span class="uk-livestream__platform">{{ $platform }}</span>
        @endif
    </a>
</section>
