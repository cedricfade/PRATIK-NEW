@extends('layouts.site')

@php
    $titrePage = \App\Support\TextesAnnuaire::titreSousCategorie($sousCategorie, $commune);
    $avecColonne = $pubs->isNotEmpty();
    // La liste paginée exclut les fiches du TOP 12 : on les ajoute au total affiché.
    $trouvees = $entreprises->total() + $top12->count();
    $nomPluriel = \App\Support\TextesAnnuaire::nom($sousCategorie);
    // Sous la grille, les pros du TOP 12 reviennent en lignes (téléphone visible), dans un ordre tiré au hasard à chaque affichage.
    $lignesTop12 = $entreprises->onFirstPage() ? $top12->shuffle() : collect();
@endphp

@section('title', $titrePage)
@section('pub_categorie', (string) $categorie->ID)
@section('description', $sousCategorie->DESCRIPTIF ?: 'Liste des '.$nomPluriel.($commune ? ' à '.$commune->DESIGNATION : ' en Côte d\'Ivoire').' : adresses, téléphones et plans d\'accès sur Pratik.')
@section('canonical', $entreprises->currentPage() > 1 ? $entreprises->url($entreprises->currentPage()) : route('annuaire.sous-categorie', [$categorie->LIEN, $sousCategorie->LIEN]).($commune ? '?commune='.urlencode($commune->LIEN) : ''))

@section('content')
    <x-page-header :title="$titrePage" :eyebrow="$categorie->DESIGNATION" :icon="$categorie->icone"
        :breadcrumbs="['Accueil' => route('home'), 'Annuaire' => route('annuaire.index'), $categorie->DESIGNATION => route('annuaire.categorie', $categorie->LIEN), $sousCategorie->DESIGNATION => null]">
        <div x-data="{ plus: false }">
            <div class="space-y-2 overflow-hidden" :class="plus ? '' : 'line-clamp-3'">{{ \App\Support\TextesAnnuaire::texteSousCategorie($sousCategorie) }}</div>
            @if (mb_strlen(strip_tags((string) \App\Support\TextesAnnuaire::texteSousCategorie($sousCategorie))) > 260)
                <button type="button" class="mt-1 text-sm font-semibold text-ink underline decoration-amber decoration-2 underline-offset-4" @click="plus = !plus" x-text="plus ? 'Réduire' : 'Lire la suite'">Lire la suite</button>
            @endif
        </div>
        <x-slot:actions>
            <form method="GET" class="flex flex-wrap items-center gap-3">
                <p class="rounded-full bg-ink px-4 py-2 text-sm font-bold text-white">
                    {{ number_format($trouvees, 0, ',', ' ') }} {{ $trouvees > 1 ? 'entreprises trouvées' : 'entreprise trouvée' }}{{ $commune ? ' à '.$commune->DESIGNATION : '' }}
                </p>
                <label for="commune" class="sr-only">Commune</label>
                <div class="relative">
                    <x-icon name="map-pin" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-ink/50" />
                    <select id="commune" name="commune" class="input w-60 rounded-full py-2 pl-9 font-medium" onchange="this.form.submit()">
                        <option value="">Toutes les communes</option>
                        @foreach ($communes as $c)
                            <option value="{{ $c->LIEN }}" @selected(($commune->LIEN ?? null) === $c->LIEN)>{{ $c->DESIGNATION }}</option>
                        @endforeach
                    </select>
                </div>
                <noscript><button class="btn-line">Filtrer</button></noscript>
                @if ($commune)
                    <a href="{{ route('annuaire.sous-categorie', [$categorie->LIEN, $sousCategorie->LIEN]) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-ink/70 hover:text-ink"><x-icon name="x" class="size-4" /> Retirer le filtre</a>
                @endif
            </form>
        </x-slot:actions>
    </x-page-header>

    <div @class(['container-page py-10', 'grid gap-10 lg:grid-cols-[minmax(0,1fr)_300px]' => $avecColonne])>
        <div class="min-w-0">
            @if ($sousCategorie->pub_url)
                <div class="mb-8 overflow-hidden rounded-2xl border border-line bg-white">
                    @if ($sousCategorie->LIEN_PUB)
                        <a href="{{ $sousCategorie->LIEN_PUB }}" target="_blank" rel="noopener sponsored"><img src="{{ $sousCategorie->pub_url }}" alt="Annonce" class="mx-auto max-h-56 w-auto" loading="lazy"></a>
                    @else
                        <img src="{{ $sousCategorie->pub_url }}" alt="Annonce" class="mx-auto max-h-56 w-auto" loading="lazy">
                    @endif
                </div>
            @endif

            @if ($top12->isNotEmpty() && $entreprises->onFirstPage())
                {{-- Cible des raccourcis « TOP 12 » de l'accueil (/annuaire/…#top12). Pas de bloc si la rubrique n'a aucun pro. --}}
                <section id="top12" class="mb-10 scroll-mt-32 rounded-3xl bg-amber-wash p-4 ring-1 ring-amber/40 sm:p-6">
                    <div class="flex items-center gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-amber text-ink"><x-icon name="crown" class="size-5" /></span>
                        <div>
                            <h2 class="text-xl font-extrabold">Top 12 · {{ $sousCategorie->DESIGNATION }}</h2>
                            <p class="text-sm text-ink/70">Les professionnels partenaires de Pratik dans cette rubrique{{ $commune ? ' à '.$commune->DESIGNATION : '' }}.</p>
                        </div>
                    </div>
                    {{-- 12 emplacements, 6 par ligne (3 sur mobile) : les places réglées dans l'admin, puis les autres logos au hasard, puis les places libres, laissées vides. --}}
                    <ol class="mt-5 grid grid-cols-3 gap-2.5 sm:grid-cols-6 sm:gap-3">
                        @foreach ($top12 as $entreprise)
                            <li>
                                <a href="{{ route('annuaire.fiche', $entreprise->LIEN) }}" title="{{ $entreprise->TITRE }}"
                                   class="group flex h-full flex-col rounded-2xl bg-white p-2 text-center ring-1 ring-amber/40 transition hover:-translate-y-0.5 hover:shadow-[var(--shadow-lift)] hover:ring-ink/25">
                                    <x-logo-tile :src="$entreprise->annuaire?->logo_url" :name="$entreprise->TITRE" size="aspect-square w-full" class="!rounded-xl !border-0" />
                                    <span class="mt-1.5 line-clamp-2 min-h-[30px] text-xs leading-tight font-bold text-ink group-hover:underline group-hover:decoration-amber group-hover:decoration-2 group-hover:underline-offset-2">{{ $entreprise->TITRE }}</span>
                                    <span class="mt-auto truncate pt-0.5 text-[11px] text-muted">{{ $entreprise->commune?->DESIGNATION ?? "\u{00A0}" }}</span>
                                </a>
                            </li>
                        @endforeach
                        @for ($place = $top12->count(); $place < \App\Support\Top12::PLACES; $place++)
                            {{-- Place libre : même gabarit qu'un logo, sans contenu. --}}
                            <li aria-hidden="true" data-place-libre class="flex flex-col rounded-2xl border-2 border-dashed border-amber/50 bg-white/40 p-1.5">
                                <span class="aspect-square w-full"></span>
                                <span class="mt-1.5 min-h-[30px]"></span>
                                <span class="pt-0.5 text-[11px]">&nbsp;</span>
                            </li>
                        @endfor
                    </ol>
                </section>
            @endif

            <section>
                <h2 @class(['sr-only' => $top12->isEmpty() || ! $entreprises->onFirstPage(), 'mb-4 text-xl font-extrabold'])>Toutes les entreprises</h2>
                @if ($entreprises->isEmpty() && $lignesTop12->isEmpty())
                    <x-empty icon="building" title="Aucune entreprise ici pour le moment">
                        @if ($commune) Essayez sans le filtre de commune, ou @endif
                        <a href="{{ route('souscription') }}" class="link text-ink">inscrivez la vôtre</a>.
                    </x-empty>
                @else
                    <div class="grid gap-3">
                        @foreach ($lignesTop12 as $entreprise)
                            <x-entreprise-card :entreprise="$entreprise" ligne />
                        @endforeach
                        @foreach ($entreprises as $entreprise)
                            <x-entreprise-card :entreprise="$entreprise" ligne />
                        @endforeach
                    </div>
                    <div class="mt-6">{{ $entreprises->links() }}</div>
                @endif
            </section>

            @if ($voisines->isNotEmpty())
                <section class="mt-12">
                    <h2 class="text-lg font-extrabold">Autres rubriques · {{ $categorie->DESIGNATION }}</h2>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($voisines->take(24) as $v)
                            <a href="{{ route('annuaire.sous-categorie', [$categorie->LIEN, $v->LIEN]) }}" class="chip">{{ $v->DESIGNATION }} <span class="text-xs text-muted">{{ number_format($v->total, 0, ',', ' ') }}</span></a>
                        @endforeach
                        @if ($voisines->count() > 24)
                            <a href="{{ route('annuaire.categorie', $categorie->LIEN) }}" class="chip font-semibold text-ink">Toutes les rubriques <x-icon name="arrow-right" class="size-3.5" /></a>
                        @endif
                    </div>
                </section>
            @endif

            @include('site.annuaire._inscription', ['question' => 'Vous êtes dans la rubrique « '.$sousCategorie->DESIGNATION.' » ?'])
        </div>

        @if ($avecColonne)
            <aside aria-label="Annonces" class="min-w-0">
                <x-pubs-colonne :pubs="$pubs" />
            </aside>
        @endif
    </div>
@endsection
