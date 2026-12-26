@php
    $max = (int) ($o['max_visible'] ?? 9);
    $items = $ctx->gallery;
    $visible = $items->take($max);
    $rest = $items->slice($max);
@endphp
<section id="{{ $ctx->anchor('gallery') }}" class="uk-section uk-gallery" data-uk-gallery>
    <h2 class="uk-section__title uk-reveal">{{ __('invitation.gallery.title') }}</h2>

    <div class="uk-gallery__grid uk-cols--{{ $o['columns'] ?? 2 }} uk-aspect--{{ $o['aspect'] ?? 'portrait' }}">
        @foreach ($items as $index => $media)
            <button type="button"
                    class="uk-gallery__item {{ $index >= $max ? 'is-hidden' : '' }}"
                    @if ($o['lightbox'] ?? true) data-uk-lightbox="{{ $index }}" @else disabled @endif
                    aria-label="{{ __('invitation.gallery.photo_alt', ['number' => $index + 1, 'total' => $items->count()]) }}">
                @include('invitation.partials.img', [
                    'media' => $media, 'width' => 400,
                    'sizes' => '(max-width:480px) 50vw, 240px',
                    'alt' => $media->caption ?? __('invitation.gallery.photo_alt', ['number' => $index + 1, 'total' => $items->count()]),
                    'class' => 'uk-gallery__img',
                ])
            </button>
        @endforeach
    </div>

    @if ($rest->isNotEmpty())
        <button type="button" class="uk-btn uk-btn--ghost uk-gallery__more" data-uk-gallery-more>
            {{ __('invitation.gallery.show_all') }} ({{ $items->count() }})
        </button>
    @endif

    @if ($o['lightbox'] ?? true)
        <dialog class="uk-lightbox" data-uk-lightbox-dialog aria-label="{{ __('invitation.gallery.title') }}">
            <button type="button" class="uk-lightbox__close" data-uk-lightbox-close aria-label="Tutup">&times;</button>
            <button type="button" class="uk-lightbox__nav uk-lightbox__nav--prev" data-uk-lightbox-prev aria-label="Sebelumnya">&#8249;</button>
            <img class="uk-lightbox__img" alt="">
            <button type="button" class="uk-lightbox__nav uk-lightbox__nav--next" data-uk-lightbox-next aria-label="Berikutnya">&#8250;</button>
        </dialog>
    @endif
</section>
