@php $date = app(\App\Services\Invitation\InvitationDate::class); @endphp
<section id="{{ $ctx->anchor('events') }}" class="uk-section uk-events uk-events--timeline">
    <h2 class="uk-section__title uk-reveal">{{ __('invitation.events.title') }}</h2>

    <ol class="uk-timeline">
        @foreach ($ctx->events as $event)
            <li class="uk-timeline__item uk-reveal">
                <span class="uk-timeline__dot" aria-hidden="true"></span>

                <div class="uk-timeline__body">
                    <h3 class="uk-events__name">{{ $event->name }}</h3>
                    <p class="uk-events__time">{{ $date->timeRange($event, $o['time_format'] ?? '24h') }}</p>
                    <p class="uk-events__date">{{ $date->long($event->startsAtLocal()) }}</p>
                    <p class="uk-events__venue">{{ $event->venue_name }}</p>
                    @if ($event->address)<p class="uk-events__address">{{ $event->address }}</p>@endif

                    @if (($o['show_map'] ?? true) && $event->mapsUrl())
                        @include('invitation.partials.static-map')

                        <a class="uk-btn uk-btn--ghost" rel="noopener" target="_blank" href="{{ $event->mapsUrl() }}">
                            {{ __('invitation.events.open_maps') }}
                        </a>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
</section>
