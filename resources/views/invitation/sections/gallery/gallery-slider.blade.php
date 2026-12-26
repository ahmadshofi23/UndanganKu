{{-- Slider memakai scroll-snap CSS, bukan pustaka carousel: nol KB JavaScript
     tambahan (dokumen 11 §3). --}}
<section id="{{ $ctx->anchor('gallery') }}" class="uk-section uk-gallery uk-gallery--slider" data-uk-gallery>
    <h2 class="uk-section__title uk-reveal">{{ __('invitation.gallery.title') }}</h2>

    <div class="uk-slider" tabindex="0" role="region" aria-label="{{ __('invitation.gallery.title') }}">
        @foreach ($ctx->gallery as $index => $media)
            <button type="button" class="uk-slider__item uk-gallery__item"
                    @if ($o['lightbox'] ?? true) data-uk-lightbox="{{ $index }}" @else disabled @endif
                    aria-label="{{ __('invitation.gallery.photo_alt', ['number' => $index + 1, 'total' => $ctx->gallery->count()]) }}">
                @include('invitation.partials.img', [
                    'media' => $media, 'width' => 800,
                    'sizes' => '(max-width:480px) 78vw, 360px',
                    'alt' => $media->caption ?? __('invitation.gallery.photo_alt', ['number' => $index + 1, 'total' => $ctx->gallery->count()]),
                    'class' => 'uk-gallery__img',
                ])
            </button>
        @endforeach
    </div>

    @if ($o['lightbox'] ?? true)
        <dialog class="uk-lightbox" data-uk-lightbox-dialog aria-label="{{ __('invitation.gallery.title') }}">
            <button type="button" class="uk-lightbox__close" data-uk-lightbox-close aria-label="Tutup">&times;</button>
            <button type="button" class="uk-lightbox__nav uk-lightbox__nav--prev" data-uk-lightbox-prev aria-label="Sebelumnya">&#8249;</button>
            <img class="uk-lightbox__img" alt="">
            <button type="button" class="uk-lightbox__nav uk-lightbox__nav--next" data-uk-lightbox-next aria-label="Berikutnya">&#8250;</button>
        </dialog>
    @endif
</section>
