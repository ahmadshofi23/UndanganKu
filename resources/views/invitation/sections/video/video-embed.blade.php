@php
    $video = app(\App\Services\Invitation\VideoEmbed::class)->parse($ctx->setting('video_url'));
@endphp

@if ($video !== null)
    <section id="{{ $ctx->anchor('video') }}" class="uk-section uk-video">
        <h2 class="uk-section__title uk-reveal">{{ __('invitation.video.title') }}</h2>

        {{-- loading="lazy" wajib: iframe video adalah satu-satunya aset terberat
             di halaman, dan tamu sering tidak pernah menggulir sampai ke sini. --}}
        <div class="uk-video__frame uk-reveal">
            <iframe src="{{ $video['embed'] }}"
                    title="{{ __('invitation.video.title') }}"
                    loading="lazy"
                    referrerpolicy="strict-origin-when-cross-origin"
                    allow="accelerometer; encrypted-media; gyroscope; picture-in-picture"
                    allowfullscreen></iframe>
        </div>
    </section>
@endif
