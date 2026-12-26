<section id="{{ $ctx->anchor('closing') }}" class="uk-section uk-closing uk-closing--simple">
    <div class="uk-reveal">
        <p class="uk-closing__text">{{ $o['text'] ?? __('invitation.closing.text') }}</p>
        <p class="uk-closing__signature">{{ __('invitation.closing.signature') }}</p>
        <p class="uk-closing__names uk-closing__names--plain">{{ $ctx->coupleLabel() }}</p>
    </div>
</section>
