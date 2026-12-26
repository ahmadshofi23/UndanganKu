@php
    $video = app(\App\Services\Invitation\VideoEmbed::class)->parse($ctx->setting('video_url'));
@endphp

@if ($video !== null)
    {{-- Pola facade: yang dimuat awalnya hanya satu gambar. Iframe baru
         disisipkan saat tamu menekan putar, sehingga skrip pemutar pihak
         ketiga tidak pernah dijalankan bagi tamu yang tidak menontonnya
         (dokumen 11). --}}
    <section id="{{ $ctx->anchor('video') }}" class="uk-section uk-video uk-video--facade">
        <h2 class="uk-section__title uk-reveal">{{ __('invitation.video.title') }}</h2>

        <div class="uk-video__frame uk-reveal" data-uk-video data-embed="{{ $video['embed'] }}">
            <button type="button" class="uk-video__play" data-uk-video-play>
                @if ($video['thumbnail'] !== null)
                    <img src="{{ $video['thumbnail'] }}" alt="" loading="lazy" decoding="async"
                         width="480" height="360">
                @endif
                <span class="uk-video__icon" aria-hidden="true">&#9654;</span>
                <span class="uk-video__label">{{ __('invitation.video.play') }}</span>
            </button>
        </div>
    </section>
@endif
