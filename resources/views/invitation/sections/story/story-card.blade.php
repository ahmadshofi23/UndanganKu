<section id="{{ $ctx->anchor('story') }}" class="uk-section uk-story uk-story--card">
    <h2 class="uk-section__title uk-reveal">{{ __('invitation.story.title') }}</h2>

    <div class="uk-story__cards">
        @foreach ($ctx->stories as $story)
            <article class="uk-story__card uk-reveal">
                @if (($o['show_dates'] ?? true) && filled($story->date_label))
                    <p class="uk-story__date">{{ $story->date_label }}</p>
                @endif

                <h3 class="uk-story__heading">{{ $story->title }}</h3>

                @if (filled($story->body))
                    <p class="uk-story__body">{{ $story->body }}</p>
                @endif
            </article>
        @endforeach
    </div>
</section>
