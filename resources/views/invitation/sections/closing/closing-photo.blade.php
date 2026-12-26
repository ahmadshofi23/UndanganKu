<section id="{{ $ctx->anchor('closing') }}" class="uk-section uk-closing uk-closing--photo">
    @if ($ctx->cover)
        <div class="uk-closing__media" aria-hidden="true">
            @include('invitation.partials.img', [
                'media' => $ctx->cover, 'width' => 800, 'alt' => '', 'class' => 'uk-closing__img',
            ])
        </div>
    @endif

    <div class="uk-closing__content uk-reveal">
        <p class="uk-closing__text">{{ $o['text'] ?? __('invitation.closing.text') }}</p>
        <p class="uk-closing__signature">{{ __('invitation.closing.signature') }}</p>
        <p class="uk-closing__names">{{ $ctx->coupleLabel() }}</p>
    </div>
</section>
