@php
    $date = app(\App\Services\Invitation\InvitationDate::class);
    $timeFormat = $o['time_format'] ?? '24h';
@endphp
<section id="{{ $ctx->anchor('events') }}" class="uk-section uk-events">
    <h2 class="uk-section__title uk-reveal">{{ __('invitation.events.title') }}</h2>

    <div class="uk-events__list">
        @foreach ($ctx->events as $event)
            <article class="uk-card uk-events__item uk-reveal">
                <h3 class="uk-events__name">{{ $event->name }}</h3>

                <p class="uk-events__date">{{ $date->long($event->startsAtLocal()) }}</p>
                <p class="uk-events__time">{{ $date->timeRange($event, $timeFormat) }}</p>

                <p class="uk-events__venue">{{ $event->venue_name }}</p>
                @if ($event->address)
                    <p class="uk-events__address">{{ $event->address }}</p>
                @endif
                @if ($event->note)
                    <p class="uk-events__note">{{ $event->note }}</p>
                @endif

                @if (($o['show_map'] ?? true) && $event->mapsUrl())
                    @include('invitation.partials.static-map')
                    <a class="uk-btn uk-btn--primary uk-events__maps-btn" rel="noopener" target="_blank"
                       href="{{ $event->mapsUrl() }}">
                        {{ __('invitation.events.open_maps') }}
                    </a>
                @endif

                @if ($o['show_add_to_cal'] ?? true)
                    <a class="uk-btn uk-btn--ghost" rel="noopener" target="_blank"
                       href="{{ route('invitation.calendar', ['slug' => $ctx->invitation->slug, 'event' => $event->id]) }}">
                        {{ __('invitation.countdown.add_to_calendar') }}
                    </a>
                @endif
            </article>
        @endforeach
    </div>
</section>
