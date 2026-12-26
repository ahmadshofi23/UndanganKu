@php $primary = $ctx->primaryEvent; @endphp
<section id="{{ $ctx->anchor('countdown') }}" class="uk-section uk-countdown uk-countdown--inline"
         data-uk-countdown
         data-start="{{ $primary->starts_at->toIso8601String() }}"
         data-end="{{ $primary->effectiveEnd()->toIso8601String() }}">

    <div class="uk-reveal">
        <p class="uk-countdown__inline" data-state="upcoming">
            @foreach (['days', 'hours', 'minutes', 'seconds'] as $unit)
                <span class="uk-countdown__pair">
                    <span class="uk-countdown__value" data-unit="{{ $unit }}">--</span><span
                        class="uk-countdown__label">{{ __("invitation.countdown.$unit") }}</span>
                </span>
            @endforeach
        </p>

        <p class="uk-countdown__message" data-state="ongoing" hidden>{{ __('invitation.countdown.ongoing') }}</p>
        <p class="uk-countdown__message" data-state="finished" hidden>{{ __('invitation.countdown.finished') }}</p>

        @if ($o['show_calendar_button'] ?? true)
            <a class="uk-btn uk-btn--ghost uk-countdown__cal" rel="noopener" target="_blank"
               href="{{ route('invitation.calendar', ['slug' => $ctx->invitation->slug, 'event' => $primary->id]) }}">
                {{ __('invitation.countdown.add_to_calendar') }}
            </a>
        @endif
    </div>
</section>
