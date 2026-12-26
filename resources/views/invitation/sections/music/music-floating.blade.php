{{-- preload="none" dan tanpa src: sumber dipasang setelah tombol
     "Buka Undangan" ditekan (dokumen 10 §3). --}}
<div class="uk-music uk-music--{{ $o['position'] ?? 'bottom-right' }}" data-uk-music
     data-src="{{ $ctx->music?->url() }}" @if ($o['loop'] ?? true) data-loop="1" @endif>

    <button type="button" class="uk-music__btn" data-uk-music-toggle
            aria-label="{{ __('invitation.music.play') }}"
            aria-pressed="false"
            data-play-label="{{ __('invitation.music.play') }}"
            data-pause-label="{{ __('invitation.music.pause') }}">
        <svg class="uk-music__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
             stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>
        </svg>
    </button>

    <audio preload="none" @if ($o['loop'] ?? true) loop @endif data-uk-music-el></audio>
</div>
