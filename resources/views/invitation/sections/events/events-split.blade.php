@php $date = app(\App\Services\Invitation\InvitationDate::class); @endphp
<section id="{{ $ctx->anchor('events') }}" class="uk-section uk-events uk-events--split">
    <h2 class="uk-section__title uk-reveal">{{ __('invitation.events.title') }}</h2>

    @foreach ($ctx->events as $event)
        <article class="uk-events__item uk-reveal">
            <h3 class="uk-events__name">{{ $event->name }}</h3>

            <dl class="uk-events__rows">
                <div class="uk-events__row">
                    <dt>Tanggal</dt>
                    <dd>{{ $date->long($event->startsAtLocal()) }}</dd>
                </div>
                <div class="uk-events__row">
                    <dt>Waktu</dt>
                    <dd>{{ $date->timeRange($event, $o['time_format'] ?? '24h') }}</dd>
                </div>
                <div class="uk-events__row">
                    <dt>Tempat</dt>
                    <dd>
                        {{ $event->venue_name }}
                        @if ($event->address)<br><span class="uk-events__address">{{ $event->address }}</span>@endif
                    </dd>
                </div>
            </dl>

            @if (($o['show_map'] ?? true) && $event->mapsUrl())
                @include('invitation.partials.static-map')

                <a class="uk-btn uk-btn--ghost" rel="noopener" target="_blank" href="{{ $event->mapsUrl() }}">
                    {{ __('invitation.events.open_maps') }}
                </a>
            @endif
        </article>
    @endforeach
</section>
