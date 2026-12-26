<section id="{{ $ctx->anchor('story') }}" class="uk-section uk-story uk-story--timeline"
         data-line="{{ $o['line_style'] ?? 'dashed' }}">

    <h2 class="uk-section__title uk-reveal">{{ __('invitation.story.title') }}</h2>

    <ol class="uk-story__list">
        @foreach ($ctx->stories as $story)
            <li class="uk-story__item uk-reveal">
                <span class="uk-story__dot" aria-hidden="true"></span>

                @if (($o['show_dates'] ?? true) && filled($story->date_label))
                    <p class="uk-story__date">{{ $story->date_label }}</p>
                @endif

                <h3 class="uk-story__heading">{{ $story->title }}</h3>

                @if (filled($story->body))
                    <p class="uk-story__body">{{ $story->body }}</p>
                @endif
            </li>
        @endforeach
    </ol>
</section>
