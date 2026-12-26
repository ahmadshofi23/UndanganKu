<section id="{{ $ctx->anchor('instagram_filter') }}" class="uk-section uk-igfilter">
    <h2 class="uk-section__title uk-reveal">{{ __('invitation.igfilter.title') }}</h2>
    <p class="uk-igfilter__lead uk-reveal">{{ __('invitation.igfilter.lead') }}</p>

    <a class="uk-btn uk-btn--ghost uk-igfilter__btn"
       href="{{ $ctx->setting('instagram_filter_url') }}"
       target="_blank" rel="noopener nofollow">
        {{ $o['label'] ?? __('invitation.igfilter.cta') }}
    </a>
</section>
