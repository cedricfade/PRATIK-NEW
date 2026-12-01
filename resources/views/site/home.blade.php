@extends('layouts.site')

@section('description', "Pratik, l'annuaire pratique de Côte d'Ivoire : ".number_format($chiffres['entreprises'], 0, ',', ' ')." entreprises, les pharmacies de garde de la semaine, la revue de presse du jour, les papiers administratifs et l'immobilier.")

@php
    $raccourcis = [
        ['Pharmacies', 'sante/pharmacies'],
        ['Hôtels', 'sorties/hotels'],
        ['Restaurants', 'loisirs/restaurants'],
        ['Cliniques & médecins', 'sante/medecine-generale'],
        ['Assurances', 'finances-assurances/assurances'],
        ['Notaires', 'activites-juridiques/notaires'],
        ['Garages', 'auto-moto/vente-de-voitures'],
        ['BTP', 'batiment-construction/batiment-construction'],
    ];
    $abidjan = $gardesParCommune->filter(fn ($c) => in_array((int) $c->ID, config('pratik.communes_abidjan'), true));
    $nombre = fn ($n) => number_format((int) $n, 0, ',', "\u{202F}");
    $chiffresAffiches = [
        [$nombre($chiffres['entreprises']), 'entreprises référencées'],
        [$nombre($chiffres['biens']), 'annonces immobilières'],
        [$nombre($chiffres['pharmacies']), 'pharmacies recensées'],
        [$chiffresHero['visiteurs'], $chiffresHero['visiteurs_libelle']],
    ];
@endphp

@section('content')
    {{-- 1. Hero : photo, titres et chiffres réglables dans Admin › Apparence --}}
    @if ($hero['affichage'] === 'banniere')
        <x-hero :hero="$hero">
            @include('site._recherche-accueil')
        </x-hero>
    @else
        @php
            $position = ['top' => 'object-top', 'center' => 'object-center', 'bottom' => 'object-bottom'][$hero['cadrage']];
            $v = $hero['voile'];
            $voile = sprintf('linear-gradient(180deg, rgba(20,31,37,%.2f) 0%%, rgba(20,31,37,%.2f) 55%%, rgba(20,31,37,%.2f) 100%%)', $v * 0.75, $v, min(0.95, $v + 0.25));
        @endphp
        <section class="relative isolate overflow-hidden bg-ink text-white">
            <picture>
                @if ($hero['image_mobile_url'])
                    <source media="(max-width: 767px)" srcset="{{ $hero['image_mobile_url'] }}">
                @endif
                <img src="{{ $hero['image_url'] }}" alt="" fetchpriority="high" class="absolute inset-0 -z-20 size-full object-cover {{ $position }}">
            </picture>
            <div class="absolute inset-0 -z-10" style="background: {{ $voile }}"></div>

            <div class="container-page pt-14 pb-10 sm:pt-20 lg:pt-24">
                <div class="mx-auto max-w-3xl text-center">
                    @if ($hero['surtitre'])
                        <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3.5 py-1.5 text-xs font-semibold text-white/90 ring-1 ring-white/20 backdrop-blur">
                            <span class="size-1.5 rounded-full bg-amber"></span> {{ $hero['surtitre'] }}
                        </p>
                    @endif
                    <h1 class="mt-5 text-[2.5rem] leading-[1.05] font-extrabold tracking-[-0.025em] !text-white sm:text-6xl">
                        {{ $hero['titre'] }}
                        @if ($hero['titre_accent'])
                            <span class="text-amber">{{ $hero['titre_accent'] }}</span>
                        @endif
                    </h1>
                    @if ($hero['texte'])
                        <p class="mx-auto mt-5 max-w-xl text-lg text-white/85">{{ $hero['texte'] }}</p>
                    @endif

                    <div class="mt-9">@include('site._recherche-accueil')</div>

                    <div class="mt-5 flex flex-wrap items-center justify-center gap-2 text-sm">
                        <span class="text-white/70">Souvent cherché :</span>
                        @foreach ($raccourcis as [$label, $chemin])
                            <a href="{{ url('/annuaire/'.$chemin) }}" class="rounded-full bg-white/10 px-3 py-1 font-medium text-white ring-1 ring-white/20 backdrop-blur hover:bg-white hover:text-ink">{{ $label }}</a>
                        @endforeach
                    </div>
                </div>

                @if ($chiffresHero['afficher'])
                    <dl class="mx-auto mt-14 grid max-w-4xl grid-cols-2 gap-y-6 border-t border-white/15 pt-8 text-center sm:grid-cols-4">
                        @foreach ($chiffresAffiches as [$valeur, $libelle])
                            <div>
                                <dt class="sr-only">{{ $libelle }}</dt>
                                <dd class="text-3xl font-extrabold tracking-tight text-amber">{{ $valeur }}</dd>
                                <dd class="mt-0.5 text-sm text-white/70">{{ $libelle }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </div>
        </section>
    @endif

    {{-- 2. L'annuaire par secteur --}}
    <section class="container-page pt-16 sm:pt-20">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">Annuaire Pratik</p>
                <h2 class="section-title mt-2">Trouvez un professionnel par secteur</h2>
            </div>
            <a href="{{ route('annuaire.index') }}" class="group inline-flex items-center gap-1.5 text-sm font-semibold text-ink">
                Tout l'annuaire <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-0.5" />
            </a>
        </div>
        <ul class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ($categories as $categorie)
                <li>
                    <a href="{{ route('annuaire.categorie', $categorie->LIEN) }}" class="group flex h-full flex-col gap-4 rounded-2xl border border-line bg-white p-4 transition hover:-translate-y-0.5 hover:border-ink/25 hover:shadow-[var(--shadow-lift)] sm:p-5">
                        <span class="grid size-11 place-items-center rounded-xl bg-amber-wash text-ink transition group-hover:bg-amber">
                            <x-icon :name="$categorie->icone" class="size-[22px]" />
                        </span>
                        <span>
                            <span class="block leading-snug font-bold text-ink">{{ $categorie->DESIGNATION }}</span>
                            <span class="mt-0.5 block text-[13px] text-muted">{{ number_format($categorie->total, 0, ',', ' ') }} entreprises</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- 3. Le quotidien : pharmacies de garde, presse, papiers, vols --}}
    <section class="container-page pt-16 sm:pt-20">
        <p class="eyebrow">Au quotidien</p>
        <h2 class="section-title mt-2">Les services utiles, au même endroit</h2>

        <div class="mt-8 grid grid-cols-1 gap-4 lg:grid-cols-3">
            {{-- Pharmacies de garde --}}
            <article class="relative flex flex-col overflow-hidden rounded-3xl bg-garde p-6 text-white sm:p-7 lg:row-span-2">
                <x-icon name="cross" class="pointer-events-none absolute -top-6 -right-6 size-40 text-white/[0.07]" />
                <p class="flex items-center gap-2 text-sm font-semibold text-white/85">
                    <span class="relative flex size-2"><span class="absolute inline-flex size-full animate-ping rounded-full bg-white/70"></span><span class="relative inline-flex size-2 rounded-full bg-white"></span></span>
                    {{ $periodeGarde ? 'Semaine '.$periodeGarde->libelle : 'Semaine en cours' }}
                </p>
                <h3 class="mt-3 text-2xl font-extrabold !text-white">Pharmacies de garde</h3>
                <p class="mt-1 text-sm text-white/80">La liste officielle, commune par commune.</p>

                @if ($abidjan->isNotEmpty())
                    <ul class="mt-5 grid grid-cols-2 gap-x-3 text-sm">
                        @foreach ($abidjan->take(12) as $c)
                            <li>
                                <a href="{{ url('/pharmacies-de-garde/'.$c->LIEN) }}" class="flex items-center justify-between border-b border-white/15 py-2 hover:text-amber">
                                    <span class="font-medium">{{ $c->DESIGNATION }}</span>
                                    <span class="rounded-full bg-white/15 px-1.5 text-xs">{{ $c->total }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-5 rounded-xl bg-white/10 p-4 text-sm text-white/85">La liste de la semaine sera publiée très bientôt.</p>
                @endif

                <div class="mt-6 flex flex-wrap gap-2 lg:mt-auto lg:pt-6">
                    <a href="{{ route('pharmacies.index') }}#autour-de-moi" class="btn bg-white text-garde hover:bg-white/90"><x-icon name="locate" class="size-4" /> Autour de moi</a>
                    <a href="{{ route('pharmacies.index') }}" class="btn text-white ring-1 ring-white/40 hover:bg-white/10">Toutes les villes</a>
                </div>
            </article>

            {{-- Revue de presse --}}
            <article class="min-w-0 rounded-3xl border border-line bg-paper p-6 sm:p-7 lg:col-span-2">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="text-xl font-extrabold">Revue de presse</h3>
                        <p class="mt-1 text-sm text-muted">
                            @if ($unes->isNotEmpty())
                                Les unes du {{ \Carbon\Carbon::parse($unes->first()->DATE_PARUTION)->locale('fr')->isoFormat('dddd D MMMM') }}
                            @else
                                Les unes des quotidiens ivoiriens, chaque matin.
                            @endif
                        </p>
                    </div>
                    <a href="{{ route('news.index') }}" class="btn-line btn-sm">Toute la presse <x-icon name="arrow-right" class="size-3.5" /></a>
                </div>
                @if ($unes->isNotEmpty())
                    <div class="-mx-6 mt-5 flex snap-x gap-3 overflow-x-auto px-6 pb-1 sm:-mx-7 sm:px-7">
                        @foreach ($unes as $une)
                            <a href="{{ $une->entreprise?->LIEN ? url('/news/'.$une->entreprise->LIEN) : route('news.index') }}" class="group w-28 shrink-0 snap-start sm:w-32">
                                <div class="aspect-[3/4] overflow-hidden rounded-lg border border-line bg-white shadow-sm">
                                    <img src="{{ $une->image_url }}" alt="Une de {{ $une->source?->DESIGNATION ?? $une->titre }}" loading="lazy" class="size-full object-cover object-top transition duration-300 group-hover:scale-[1.03]">
                                </div>
                                <p class="mt-2 truncate text-xs font-semibold text-ink/80">{{ $une->source?->DESIGNATION ?? $une->titre }}</p>
                            </a>
                        @endforeach
                    </div>
                @endif
            </article>

            {{-- Papiers et vols --}}
            @foreach ([
                ['file-text', 'Papiers administratifs', 'Passeport, CNI, actes d\'état civil : les pièces à fournir et les bons guichets.', route('papiers.index')],
                ['plane', 'Horaires des vols', 'Départs et arrivées du jour à l\'aéroport Félix Houphouët-Boigny.', route('vols.index')],
            ] as [$icone, $titre, $texte, $lien])
                <a href="{{ $lien }}" class="group flex gap-4 rounded-3xl border border-line bg-white p-6 transition hover:border-ink/25 hover:shadow-[var(--shadow-lift)] sm:p-7">
                    <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-ink text-amber"><x-icon :name="$icone" class="size-6" /></span>
                    <span>
                        <span class="flex items-center gap-1.5 text-lg font-extrabold text-ink">{{ $titre }} <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-1" /></span>
                        <span class="mt-1 block text-sm text-muted">{{ $texte }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- 4. Entreprises partenaires (TOP 12) --}}
    @if ($partenaires->isNotEmpty())
        <section class="container-page pt-16 sm:pt-20">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="eyebrow">Ils sont sur Pratik</p>
                    <h2 class="section-title mt-2">Nos entreprises partenaires</h2>
                </div>
                <a href="{{ route('souscription') }}" class="group inline-flex items-center gap-1.5 text-sm font-semibold text-ink">
                    Devenir partenaire <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-0.5" />
                </a>
            </div>
            <ul class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($partenaires as $entreprise)
                    <li>
                        <a href="{{ route('annuaire.fiche', $entreprise->LIEN) }}" class="group flex h-full flex-col rounded-2xl border border-line bg-white p-4 transition hover:-translate-y-0.5 hover:border-ink/25 hover:shadow-[var(--shadow-lift)] sm:p-5">
                            <div class="flex items-start justify-between gap-2">
                                <x-logo-tile :src="$entreprise->annuaire?->logo_url" :name="$entreprise->TITRE" size="size-12 sm:size-16" />
                                <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-amber px-2 py-0.5 text-[10px] font-extrabold tracking-wide whitespace-nowrap text-ink" title="Entreprise partenaire de Pratik"><x-icon name="crown" class="size-3" /> TOP 12</span>
                            </div>
                            <p class="mt-4 line-clamp-2 leading-snug font-bold text-ink">{{ $entreprise->TITRE }}</p>
                            @if ($entreprise->ACTIVITE)
                                <p class="mt-1 line-clamp-1 text-[13px] text-muted">{{ trim($entreprise->ACTIVITE, " ,") }}</p>
                            @endif
                            @if ($entreprise->commune)
                                <p class="mt-auto flex items-center gap-1 pt-3 text-xs font-medium text-ink/60"><x-icon name="map-pin" class="size-3.5" /> {{ $entreprise->commune->DESIGNATION }}</p>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- 5. Immobilier --}}
    @if ($biens->isNotEmpty())
        <section class="mt-16 bg-ink py-16 text-white sm:mt-20">
            <div class="container-page">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="eyebrow !text-roof">Pratik Immobilier</p>
                        <h2 class="section-title mt-2 !text-white">Les dernières annonces</h2>
                    </div>
                    <a href="{{ route('immo.home') }}" target="_blank" rel="noopener" class="btn-roof">Voir toutes les annonces <x-icon name="external" class="size-4" /></a>
                </div>
                <div class="mt-8 grid gap-5 text-ink sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($biens as $bien)
                        <x-bien-card :bien="$bien" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 6. Professionnels + application --}}
    <section class="container-page grid gap-4 pt-16 sm:pt-20 lg:grid-cols-5">
        <div class="relative overflow-hidden rounded-3xl bg-amber p-7 sm:p-10 lg:col-span-3">
            <x-icon name="search" class="pointer-events-none absolute -right-8 -bottom-10 size-56 text-ink/[0.06]" />
            <p class="text-xs font-bold tracking-[0.12em] text-ink/70 uppercase">Professionnels</p>
            <h2 class="mt-2 max-w-md text-3xl leading-tight font-extrabold tracking-[-0.03em]">Votre entreprise mérite d'être trouvée.</h2>
            <ul class="mt-5 space-y-2 text-[15px] font-medium text-ink/85">
                @foreach (['Une fiche complète : logo, photos, horaires et plan d\'accès', 'En tête de votre rubrique avec le TOP 12', 'Les statistiques de consultation de votre fiche'] as $atout)
                    <li class="flex items-start gap-2"><x-icon name="check-circle" class="mt-0.5 size-5 shrink-0" /> {{ $atout }}</li>
                @endforeach
            </ul>
            <div class="mt-7 flex flex-wrap gap-2">
                <a href="{{ route('souscription') }}" class="btn-ink px-5 py-3">Inscrire mon entreprise</a>
                <a href="{{ route('contact') }}" class="btn px-5 py-3 text-ink ring-1 ring-ink/25 hover:bg-ink/5">Parler à un conseiller</a>
            </div>
        </div>
        <div class="flex flex-col justify-between gap-8 rounded-3xl bg-ink p-7 text-white sm:p-10 lg:col-span-2">
            <div>
                <p class="text-xs font-bold tracking-[0.12em] text-amber uppercase">Application mobile</p>
                <h2 class="mt-2 text-3xl leading-tight font-extrabold tracking-[-0.03em] !text-white">Pratik dans votre poche.</h2>
                <p class="mt-3 text-white/75">La pharmacie de garde la plus proche en deux gestes, l'annuaire et les annonces immobilières, même en déplacement.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ config('pratik.apps.android') }}" target="_blank" rel="noopener"><img src="{{ asset('brand/google-play.svg') }}" alt="Disponible sur Google Play" class="h-11 w-auto"></a>
                <a href="{{ config('pratik.apps.ios') }}" target="_blank" rel="noopener"><img src="{{ asset('brand/app-store.svg') }}" alt="Télécharger dans l'App Store" class="h-11 w-auto"></a>
            </div>
        </div>
    </section>

    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => 'Pratik',
        'url' => url('/'),
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => route('recherche').'?q={search_term_string}',
            'query-input' => 'required name=search_term_string',
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection
