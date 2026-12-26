{{-- Satu blok untuk semua tokoh: dipakai jenis acara yang tidak berpasangan
     (khitanan, aqiqah, wisuda, ulang tahun). --}}
<section id="{{ $ctx->anchor('profile') }}" class="uk-section uk-profile uk-profile--single">
    @foreach ($ctx->persons as $person)
        <article class="uk-profile__item uk-reveal">
            @if ($person->photo)
                <div class="uk-profile__photo uk-shape--{{ $o['photo_shape'] ?? 'circle' }}">
                    @include('invitation.partials.img', [
                        'media' => $person->photo, 'width' => 400,
                        'alt' => $person->full_name, 'class' => 'uk-profile__img',
                    ])
                </div>
            @endif

            <h2 class="uk-profile__nickname">{{ $person->displayName() }}</h2>

            @if ($person->child_order)
                <p class="uk-profile__meta">{{ $person->child_order }}</p>
            @endif

            @if (($o['show_parents'] ?? true) && $person->hasParents())
                <p class="uk-profile__parents">
                    Putra/Putri dari {{ $person->father_name }}
                    @if ($person->father_name && $person->mother_name) &amp; @endif
                    {{ $person->mother_name }}
                </p>
            @endif
        </article>
    @endforeach
</section>
