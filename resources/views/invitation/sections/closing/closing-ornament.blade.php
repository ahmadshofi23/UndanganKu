<section id="{{ $ctx->anchor('closing') }}" class="uk-section uk-closing">
    <div class="uk-reveal">
        <div class="uk-closing__ornament" aria-hidden="true"></div>
        <p class="uk-closing__text">{{ $o['text'] ?? __('invitation.closing.text') }}</p>
        <p class="uk-closing__signature">{{ __('invitation.closing.signature') }}</p>
        <p class="uk-closing__names">{{ $ctx->coupleLabel() }}</p>
    </div>
</section>
