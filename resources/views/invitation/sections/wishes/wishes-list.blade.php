<section id="{{ $ctx->anchor('wishes') }}" class="uk-section uk-wishes" data-uk-wishes
         data-endpoint="{{ route('invitation.wishes', ['slug' => $ctx->invitation->slug]) }}">

    <h2 class="uk-section__title uk-reveal">{{ __('invitation.wishes.title') }}</h2>

    @if ($o['show_count'] ?? true)
        <p class="uk-wishes__count" data-uk-wishes-count>
            {{ __('invitation.wishes.count', ['count' => $ctx->invitation->wishes_count]) }}
        </p>
    @endif

    {{--
        tabindex dan role hanya saat daerahnya benar-benar menggulir: kalau
        max_height 'none' tidak ada yang tersembunyi, dan tab stop tambahan
        justru menghalangi.
    --}}
    @php($menggulir = ($o['max_height'] ?? 480) !== 'none')
    <div class="uk-wishes__scroll"
         @if ($menggulir)
             style="max-height: {{ (int) ($o['max_height'] ?? 480) }}px"
             tabindex="0" role="region" aria-label="{{ __('invitation.wishes.region') }}"
         @endif>
        <ul class="uk-wishes__list" data-uk-wishes-list>
            @forelse ($ctx->wishes as $wish)
                <li class="uk-wishes__item">
                    <div class="uk-wishes__head">
                        <span class="uk-wishes__name">{{ $wish->name }}</span>
                        @if (($o['show_attendance'] ?? true) && $wish->attendance)
                            <span class="uk-badge uk-badge--{{ $wish->attendance->value }}">{{ $wish->attendance->label() }}</span>
                        @endif
                    </div>
                    <p class="uk-wishes__message">{{ $wish->message }}</p>
                    <time class="uk-wishes__time" datetime="{{ $wish->created_at->toIso8601String() }}">
                        {{ $wish->created_at->diffForHumans() }}
                    </time>
                </li>
            @empty
                <li class="uk-wishes__empty" data-uk-wishes-empty>{{ __('invitation.wishes.empty') }}</li>
            @endforelse
        </ul>
    </div>

    @if ($ctx->invitation->wishes_count > $ctx->wishes->count())
        <button type="button" class="uk-btn uk-btn--ghost uk-wishes__more" data-uk-wishes-more>
            {{ __('invitation.wishes.load_more') }}
        </button>
    @endif
</section>
