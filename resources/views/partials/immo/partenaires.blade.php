{{--
    Bandeau « Nos partenaires » en bas des pages immobilier (layouts/immo).
    $partenaires : Support\Partenaires::pourLaPage() — partenaires de Admin › Publicités › Partenaires,
    sinon (repli) les annonceurs immobiliers qui ont un logo.
--}}
<section class="mt-20 border-t border-line py-10" aria-labelledby="titre-partenaires">
    <div class="container-page">
        <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-2">
            <div>
                <p class="eyebrow !text-roof-deep">{{ $partenaires['repli'] ? 'Ils publient sur Pratik Immobilier' : 'Ils nous accompagnent' }}</p>
                <h2 id="titre-partenaires" class="mt-1 text-xl font-extrabold tracking-[-0.02em] sm:text-2xl">Nos partenaires</h2>
            </div>
            @if ($partenaires['repli'])
                <a href="{{ route('immo.agences') }}" class="link text-sm font-medium">Tous les professionnels</a>
            @endif
        </div>

        <ul role="list" class="-mx-4 mt-6 flex snap-x scroll-px-4 gap-3 overflow-x-auto px-4 pb-2 sm:mx-0 sm:flex-wrap sm:justify-center sm:overflow-visible sm:px-0 sm:pb-0">
            @foreach ($partenaires['liste'] as $p)
                @php
                    $tuile = 'group grid h-[4.5rem] w-[7.5rem] place-items-center rounded-xl border border-line bg-white px-3 py-2.5 transition';
                    $logo = 'max-h-11 max-w-full object-contain opacity-75 grayscale-[70%] transition duration-300 group-hover:opacity-100 group-hover:grayscale-0 group-focus-visible:opacity-100 group-focus-visible:grayscale-0';
                @endphp
                <li class="shrink-0 snap-start">
                    @if ($p['url'])
                        <a href="{{ $p['url'] }}" title="{{ $p['nom'] }}" x-data="{ ko: false }"
                           class="{{ $tuile }} hover:border-ink/20 hover:shadow-[var(--shadow-lift)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-roof"
                           @if ($p['externe']) target="_blank" rel="noopener sponsored" @endif>
                            <img src="{{ $p['logo'] }}" alt="{{ $p['nom'] }}" loading="lazy" class="{{ $logo }}"
                                 x-show="!ko" x-on:error="ko = true" x-init="if ($el.complete && $el.naturalWidth === 0) ko = true">
                            <span x-show="ko" x-cloak class="line-clamp-2 text-center text-xs leading-tight font-semibold text-ink/70">{{ $p['nom'] }}</span>
                            @if ($p['externe'])<span class="sr-only">(nouvel onglet)</span>@endif
                        </a>
                    @else
                        <div title="{{ $p['nom'] }}" x-data="{ ko: false }" class="{{ $tuile }}">
                            <img src="{{ $p['logo'] }}" alt="{{ $p['nom'] }}" loading="lazy" class="{{ $logo }}"
                                 x-show="!ko" x-on:error="ko = true" x-init="if ($el.complete && $el.naturalWidth === 0) ko = true">
                            <span x-show="ko" x-cloak class="line-clamp-2 text-center text-xs leading-tight font-semibold text-ink/70">{{ $p['nom'] }}</span>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
</section>
