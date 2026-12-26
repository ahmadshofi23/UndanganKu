<section id="{{ $ctx->anchor('profile') }}" class="uk-section uk-profile uk-profile--stacked">
    @foreach ($ctx->persons as $person)
        <article class="uk-profile__item uk-reveal">
            @if ($person->photo)
                <div class="uk-profile__photo uk-shape--{{ $o['photo_shape'] ?? 'rounded' }}">
                    @include('invitation.partials.img', [
                        'media' => $person->photo, 'width' => 400,
                        'alt' => $person->full_name, 'class' => 'uk-profile__img',
                    ])
                </div>
            @endif

            <h2 class="uk-profile__nickname">{{ $person->nickname }}</h2>
            <p class="uk-profile__fullname">{{ $person->displayName() }}</p>

            @if (($o['show_parents'] ?? true) && $person->hasParents())
                <p class="uk-profile__parents">
                    Putra/Putri dari {{ $person->father_name }}
                    @if ($person->father_name && $person->mother_name) &amp; @endif
                    {{ $person->mother_name }}
                </p>
            @endif

            @if (($o['show_instagram'] ?? false) && $person->instagram)
                <a class="uk-profile__ig" rel="noopener nofollow" target="_blank"
                   href="https://instagram.com/{{ ltrim($person->instagram, '@') }}">&#64;{{ ltrim($person->instagram, '@') }}</a>
            @endif
        </article>
    @endforeach
</section>
