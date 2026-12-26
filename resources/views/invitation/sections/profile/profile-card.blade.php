<section id="{{ $ctx->anchor('profile') }}" class="uk-section uk-profile uk-profile--card">
    <div class="uk-profile__list">
        @foreach ($ctx->persons as $person)
            <article class="uk-card uk-profile__item uk-reveal">
                @if ($person->photo)
                    <div class="uk-profile__photo uk-shape--{{ $o['photo_shape'] ?? 'circle' }}">
                        @include('invitation.partials.img', [
                            'media' => $person->photo, 'width' => 400,
                            'alt' => $person->full_name, 'class' => 'uk-profile__img',
                        ])
                    </div>
                @endif

                <h2 class="uk-profile__nickname">{{ $person->nickname }}</h2>
                <p class="uk-profile__fullname">{{ $person->displayName() }}</p>
                @if ($person->child_order)<p class="uk-profile__meta">{{ $person->child_order }}</p>@endif

                @if (($o['show_parents'] ?? true) && $person->hasParents())
                    <p class="uk-profile__parents">
                        {{ $person->father_name }}
                        @if ($person->father_name && $person->mother_name)<span class="uk-amp">&amp;</span>@endif
                        {{ $person->mother_name }}
                    </p>
                @endif

                @if (($o['show_instagram'] ?? true) && $person->instagram)
                    <a class="uk-profile__ig" rel="noopener nofollow" target="_blank"
                       href="https://instagram.com/{{ ltrim($person->instagram, '@') }}">&#64;{{ ltrim($person->instagram, '@') }}</a>
                @endif
            </article>
        @endforeach
    </div>
</section>
