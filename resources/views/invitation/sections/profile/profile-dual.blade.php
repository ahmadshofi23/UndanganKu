@php
    $order = $o['order'] ?? 'bride_first';
    $people = $ctx->persons;
    if ($order === 'groom_first') {
        $people = $people->sortByDesc(fn ($p) => $p->role->value === 'groom')->values();
    }
    $separator = match ($o['separator'] ?? 'ampersand') {
        'heart' => '♥', 'dot' => '•', 'none' => '', default => '&',
    };
@endphp
<section id="{{ $ctx->anchor('profile') }}" class="uk-section uk-profile">
    <div class="uk-profile__list">
        @foreach ($people as $person)
            <article class="uk-profile__item uk-reveal">
                @if (($o['photo_shape'] ?? 'arch') !== 'none' && $person->photo)
                    <div class="uk-profile__photo uk-shape--{{ $o['photo_shape'] ?? 'arch' }}">
                        @include('invitation.partials.img', [
                            'media' => $person->photo, 'width' => 400,
                            'alt' => $person->full_name, 'class' => 'uk-profile__img',
                        ])
                    </div>
                @endif

                <h2 class="uk-profile__nickname">{{ $person->nickname }}</h2>
                <p class="uk-profile__fullname">{{ $person->displayName() }}</p>

                @if ($person->child_order)
                    <p class="uk-profile__meta">{{ $person->child_order }}</p>
                @endif

                @if (($o['show_parents'] ?? true) && $person->hasParents())
                    <p class="uk-profile__parents">
                        {{ $person->father_name }}
                        @if ($person->father_name && $person->mother_name) <span class="uk-amp">&amp;</span> @endif
                        {{ $person->mother_name }}
                    </p>
                @endif

                @if (($o['show_instagram'] ?? true) && $person->instagram)
                    <a class="uk-profile__ig" rel="noopener nofollow" target="_blank"
                       href="https://instagram.com/{{ ltrim($person->instagram, '@') }}"
                       aria-label="{{ __('invitation.profile.instagram') }} {{ $person->nickname }}">
                        &#64;{{ ltrim($person->instagram, '@') }}
                    </a>
                @endif
            </article>

            @if (! $loop->last && $separator !== '')
                <div class="uk-profile__sep" aria-hidden="true">{{ $separator }}</div>
            @endif
        @endforeach
    </div>
</section>
