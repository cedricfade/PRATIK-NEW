@extends('layouts.site')

@php
    $titrePage = \App\Support\TextesAnnuaire::titreSousCategorie($sousCategorie, $commune);
    $avecColonne = $pubs->isNotEmpty();
    // La liste paginée exclut les fiches du TOP 12 : on les ajoute au total affiché.
    $trouvees = $entreprises->total() + $top12->count();
@endphp

@section('title', $titrePage)
@section('pub_categorie', (string) $categorie->ID)
@section('description', $sousCategorie->DESCRIPTIF ?: 'Liste des '.\App\Support\TextesAnnuaire::nom($sousCategorie).($commune ? ' à '.$commune->DESIGNATION : ' en Côte d\'Ivoire').' : adresses, téléphones et plans d\'accès sur Pratik.')
@section('canonical', $entreprises->currentPage() > 1 ? $entreprises->url($entreprises->currentPage()) : route('annuaire.sous-categorie', [$categorie->LIEN, $sousCategorie->LIEN]).($commune ? '?commune='.urlencode($commune->LIEN) : ''))

@section('content')
    <x-page-header :title="$titrePage" :eyebrow="$categorie->DESIGNATION"
        :breadcrumbs="['Accueil' => route('home'), 'Annuaire' => route('annuaire.index'), $categorie->DESIGNATION => route('annuaire.categorie', $categorie->LIEN), $sousCategorie->DESIGNATION => null]">
        <div class="space-y-2">{{ \App\Support\TextesAnnuaire::texteSousCategorie($sousCategorie) }}</div>
        <p class="mt-3 font-semibold text-ink">{{ number_format($trouvees, 0, ',', ' ') }} {{ $trouvees > 1 ? 'entreprises trouvées' : 'entreprise trouvée' }}{{ $commune ? ' à '.$commune->DESIGNATION : '' }}</p>
    </x-page-header>

    <div @class(['container-page py-8', 'grid gap-10 lg:grid-cols-[1fr_300px]' => $avecColonne])>
    <div class="min-w-0">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div>
                <label for="commune" class="label">Commune</label>
                <select id="commune" name="commune" class="input w-60" onchange="this.form.submit()">
                    <option value="">Toutes les communes</option>
                    @foreach ($communes as $c)
                        <option value="{{ $c->LIEN }}" @selected(($commune->LIEN ?? null) === $c->LIEN)>{{ $c->DESIGNATION }}</option>
                    @endforeach
                </select>
            </div>
            <noscript><button class="btn-line">Filtrer</button></noscript>
            @if ($commune)
                <a href="{{ route('annuaire.sous-categorie', [$categorie->LIEN, $sousCategorie->LIEN]) }}" class="btn-ghost"><x-icon name="x" class="size-4" /> Retirer le filtre</a>
            @endif
        </form>

        @if ($sousCategorie->pub_url)
            <div class="mt-6 overflow-hidden rounded-xl border border-line bg-white">
                @if ($sousCategorie->LIEN_PUB)
                    <a href="{{ $sousCategorie->LIEN_PUB }}" target="_blank" rel="noopener sponsored"><img src="{{ $sousCategorie->pub_url }}" alt="Annonce" class="mx-auto max-h-56 w-auto" loading="lazy"></a>
                @else
                    <img src="{{ $sousCategorie->pub_url }}" alt="Annonce" class="mx-auto max-h-56 w-auto" loading="lazy">
                @endif
            </div>
        @endif

        @if ($top12->isNotEmpty() && $entreprises->onFirstPage())
            <section class="mt-8 rounded-2xl border border-amber/40 bg-amber-wash/40 p-4 sm:p-6">
                <div class="flex items-center gap-2">
                    <span class="grid size-9 place-items-center rounded-full bg-amber text-ink"><x-icon name="crown" class="size-5" /></span>
                    <div>
                        <h2 class="text-xl font-semibold">Top 12 · {{ $sousCategorie->DESIGNATION }}</h2>
                        <p class="text-sm text-muted">Les professionnels partenaires de Pratik dans cette rubrique{{ $commune ? ' à '.$commune->DESIGNATION : '' }}.</p>
                    </div>
                </div>
                <div @class(['mt-5 grid gap-3 md:grid-cols-2', 'lg:grid-cols-1 xl:grid-cols-2' => $avecColonne])>
                    @foreach ($top12 as $entreprise)
                        <x-entreprise-card :entreprise="$entreprise" class="border-amber/50" />
                    @endforeach
                </div>
            </section>
        @endif

        <section class="mt-8">
            <h2 @class(['sr-only' => $top12->isEmpty() || ! $entreprises->onFirstPage(), 'mb-4 text-xl font-semibold'])>Toutes les entreprises</h2>
            @if ($entreprises->isEmpty())
                <x-empty icon="building" title="Aucune entreprise ici pour le moment">
                    @if ($commune) Essayez sans le filtre de commune, ou @endif
                    <a href="{{ route('souscription') }}" class="link text-ink">inscrivez la vôtre</a>.
                </x-empty>
            @else
                <div @class(['grid gap-3 md:grid-cols-2', 'lg:grid-cols-1 xl:grid-cols-2' => $avecColonne])>
                    @foreach ($entreprises as $entreprise)
                        <x-entreprise-card :entreprise="$entreprise" @class(['border-amber/50 bg-amber-wash/30' => $entreprise->annuaire?->est_client]) />
                    @endforeach
                </div>
                {{ $entreprises->links() }}
            @endif
        </section>
    </div>

    @if ($avecColonne)
        <aside aria-label="Annonces">
            <x-pubs-colonne :pubs="$pubs" class="lg:sticky lg:top-6" />
        </aside>
    @endif
    </div>
@endsection
