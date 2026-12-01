@extends('layouts.immo')

{{--
    Immobilier de luxe : les professionnels du luxe (logo de leur fiche annuaire), la carte de tous
    les biens de prestige géolocalisés, puis la grille paginée. Les filtres ne portent que sur la grille.
--}}
@php
    $total = $biens->total();
    $avecFiltres = collect($filtres)->except(['luxe', 'tri'])->isNotEmpty();
    $nom = fn (string $titre) => \Illuminate\Support\Str::title(\Illuminate\Support\Str::lower($titre));
    $initiales = function (string $titre) {
        $mots = preg_split('/\s+/', trim(preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $titre)));

        return mb_strtoupper(mb_substr($mots[0] ?? '', 0, 1).mb_substr($mots[1] ?? '', 0, 1)) ?: 'P';
    };
@endphp

@section('title', 'Immobilier de luxe à Abidjan et en Côte d\'Ivoire')
@section('description', number_format($total, 0, ',', ' ').' biens de prestige à Abidjan et en Côte d\'Ivoire : villas d\'exception, résidences avec piscine et programmes haut de gamme'.(count($annonceurs) ? ', proposés par '.count($annonceurs).' promoteurs et agences' : '').'. Carte des biens et contact direct.')
@if ($biens->currentPage() > 1 || $avecFiltres || isset($filtres['tri']))
    @section('canonical', route('immo.luxe'))
@endif

@section('content')
    <x-page-header tone="immo" eyebrow="Prestige" icon="crown" title="Immobilier de luxe" :breadcrumbs="['Immobilier' => route('immo.home'), 'Immobilier de luxe' => null]">
        Villas d'exception, résidences avec piscine et programmes haut de gamme, proposés directement
        par les promoteurs et agences spécialisés. Repérez-les sur la carte et contactez l'annonceur sans intermédiaire.
        <x-slot:actions>
            <div class="flex flex-wrap gap-2">
                <a href="#biens" class="btn-roof"><x-icon name="home" class="size-4" /> {{ $total > 1 ? 'Voir les '.number_format($total, 0, ',', ' ').' biens' : 'Voir les biens' }}</a>
                @if (count($marqueurs))
                    <a href="#carte" class="btn-line"><x-icon name="map-pin" class="size-4" /> Voir la carte</a>
                @endif
            </div>
        </x-slot:actions>
    </x-page-header>

    {{-- Les professionnels du luxe --}}
    @if ($annonceurs)
        <section class="bg-ink py-14 text-white" aria-labelledby="titre-pros-luxe">
            <div class="container-page">
                <p class="eyebrow !text-roof">Promoteurs et agences</p>
                <h2 id="titre-pros-luxe" class="section-title mt-1 text-white">Les spécialistes du luxe</h2>
                <p class="mt-2 max-w-2xl text-white/70">Ils proposent des biens de prestige sur Pratik : découvrez leurs programmes et leurs annonces.</p>

                {{-- Cartes en ligne (logo à gauche) sur mobile, en colonne (logo en haut) à partir de sm --}}
                <ul class="mt-8 grid gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-4" role="list">
                    @foreach ($annonceurs as $a)
                        <li>
                            <a href="{{ route('immo.annonceur', $a['lien']) }}" class="group flex h-full overflow-hidden rounded-2xl bg-white text-ink transition sm:flex-col hover:-translate-y-0.5 hover:shadow-[var(--shadow-lift)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-roof">
                                <div class="grid w-24 shrink-0 place-items-center border-r border-line bg-white p-3 sm:h-40 sm:w-auto sm:border-r-0 sm:border-b sm:px-6" x-data="{ ko: {{ $a['logo_url'] ? 'false' : 'true' }} }">
                                    @if ($a['logo_url'])
                                        <img src="{{ $a['logo_url'] }}" alt="" loading="lazy" x-show="!ko" x-on:error="ko = true" x-init="if ($el.complete && $el.naturalWidth === 0) ko = true"
                                             class="max-h-16 max-w-full object-contain transition duration-300 group-hover:scale-[1.04] sm:max-h-28">
                                    @endif
                                    <span @if ($a['logo_url']) x-show="ko" x-cloak @endif class="grid size-14 place-items-center rounded-xl bg-roof/15 text-lg font-extrabold text-roof-deep sm:size-20 sm:rounded-2xl sm:text-2xl" aria-hidden="true">{{ $initiales($a['titre']) }}</span>
                                </div>
                                <div class="flex min-w-0 flex-1 flex-col p-4 sm:p-5">
                                    <h3 class="leading-snug font-bold sm:text-lg">{{ $nom($a['titre']) }}</h3>
                                    @if ($a['commune'])
                                        <p class="mt-1 inline-flex items-center gap-1 text-[13px] text-muted"><x-icon name="map-pin" class="size-3.5" /> {{ $a['commune'] }}</p>
                                    @endif
                                    @if ($a['accroche'])
                                        <p class="mt-1.5 line-clamp-2 text-sm leading-6 text-ink/70">{{ $a['accroche'] }}</p>
                                    @endif
                                    <p class="mt-auto flex items-center justify-between gap-3 pt-3 text-[13px] font-semibold text-roof-deep sm:pt-4">
                                        <span>{{ $a['total'] }} {{ $a['total'] > 1 ? 'biens de prestige' : 'bien de prestige' }}</span>
                                        <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-0.5" />
                                    </p>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- Carte de tous les biens de prestige géolocalisés --}}
    @if (count($marqueurs))
        <section id="carte" class="container-page scroll-mt-28 pt-14" aria-labelledby="titre-carte-luxe">
            <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-2">
                <div>
                    <p class="eyebrow !text-roof-deep">Sur la carte</p>
                    <h2 id="titre-carte-luxe" class="section-title mt-1">Où se trouvent les biens de prestige</h2>
                </div>
                <p class="text-sm text-muted">
                    {{ count($marqueurs) }} {{ count($marqueurs) > 1 ? 'biens localisés' : 'bien localisé' }} · cliquez sur un repère pour ouvrir la fiche
                </p>
            </div>
            <div class="isolate mt-6 h-[380px] overflow-hidden rounded-2xl border border-line sm:h-[500px]"
                 x-data="pratikMap({ markers: @js($marqueurs), zoom: 11 })" role="region" aria-label="Carte des biens de prestige"></div>
        </section>
    @endif

    {{-- Les biens de prestige --}}
    <section id="biens" class="container-page scroll-mt-28 py-14" aria-labelledby="titre-biens-luxe">
        <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="eyebrow !text-roof-deep">À vendre et à louer</p>
                <h2 id="titre-biens-luxe" class="section-title mt-1">Les biens de prestige</h2>
                <p class="mt-1 text-sm text-muted">
                    {{ number_format($total, 0, ',', ' ') }} {{ $total > 1 ? 'annonces' : 'annonce' }}{{ $avecFiltres ? ' pour ces critères' : '' }}
                </p>
            </div>

            <form method="GET" action="{{ route('immo.luxe') }}#biens" class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center lg:justify-end">
                <select name="categorie" aria-label="Type de bien" class="input py-2 pr-9 sm:w-48">
                    <option value="">Tous les types</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->ID }}" @selected(($filtres['categorie'] ?? null) == $c->ID)>{{ $c->DESIGNATION }}</option>
                    @endforeach
                </select>
                <select name="commune" aria-label="Commune" class="input py-2 pr-9 sm:w-48">
                    <option value="">Toutes communes</option>
                    @foreach ($communes as $c)
                        <option value="{{ $c->ID }}" @selected(($filtres['commune'] ?? null) == $c->ID)>{{ $c->DESIGNATION }}</option>
                    @endforeach
                </select>
                <select name="tri" aria-label="Trier par" class="input py-2 pr-9 sm:w-48">
                    @foreach (\App\Http\Controllers\Immobilier\Support\RechercheBiens::TRIS as $v => $l)
                        <option value="{{ $v }}" @selected(($filtres['tri'] ?? 'recent') === $v)>{{ $l }}</option>
                    @endforeach
                </select>
                {{-- Critères venus des anciennes recherches (budget, chambres, type d'annonceur) : conservés --}}
                @foreach (['prix_min', 'prix_max', 'chambres', 'type'] as $cle)
                    @isset($filtres[$cle])<input type="hidden" name="{{ $cle }}" value="{{ $filtres[$cle] }}">@endisset
                @endforeach
                <div class="flex gap-2">
                    <button class="btn-ink flex-1">Filtrer</button>
                    @if ($avecFiltres)<a href="{{ route('immo.luxe') }}#biens" class="btn-ghost">Effacer</a>@endif
                </div>
            </form>
        </div>

        @if ($biens->isEmpty())
            <x-empty icon="crown" :title="$avecFiltres ? 'Aucun bien de prestige ne correspond à ces critères' : 'Aucun bien de prestige en ligne pour le moment'" class="mt-8">
                @if ($avecFiltres)
                    Essayez une autre commune ou un autre type de bien.
                    <a href="{{ route('immo.luxe') }}#biens" class="link mt-3 inline-block text-ink">Voir tous les biens de prestige</a>
                @else
                    Revenez bientôt, ou parcourez les autres annonces.
                    <a href="{{ route('immo.achats') }}" class="link mt-3 inline-block text-ink">Voir les biens à vendre</a>
                @endif
            </x-empty>
        @else
            <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($biens as $bien)
                    <x-bien-card :bien="$bien" />
                @endforeach
            </div>
            {{ $biens->links() }}
        @endif
    </section>
@endsection
