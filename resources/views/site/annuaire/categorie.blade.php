@extends('layouts.site')

@php
    $titrePage = \App\Support\TextesAnnuaire::titreCategorie($categorie);
@endphp

@section('title', $titrePage)
@section('pub_categorie', (string) $categorie->ID)
@section('description', $categorie->DESCRIPTION ?: 'Annuaire '.$categorie->DESIGNATION.' en Côte d\'Ivoire : '.$sousCategories->pluck('DESIGNATION')->take(8)->implode(', ').'.')

@section('content')
    <x-page-header :title="$titrePage" :eyebrow="$categorie->DESIGNATION" :icon="$categorie->icone" :breadcrumbs="['Accueil' => route('home'), 'Annuaire' => route('annuaire.index'), $categorie->DESIGNATION => null]">
        <div class="space-y-2">{{ \App\Support\TextesAnnuaire::texteCategorie($categorie) }}</div>
        <p class="mt-4 flex flex-wrap gap-2 text-sm">
            <span class="rounded-full bg-white px-3 py-1 font-semibold text-ink ring-1 ring-line">{{ $sousCategories->count() }} rubriques</span>
            <span class="rounded-full bg-white px-3 py-1 font-semibold text-ink ring-1 ring-line">{{ number_format($sousCategories->sum('total'), 0, ',', ' ') }} entreprises</span>
        </p>
    </x-page-header>

    <div class="container-page grid gap-10 py-10 lg:grid-cols-[minmax(0,1fr)_300px]">
        <section class="min-w-0" x-data="{ filtre: '' }">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-extrabold">Choisissez une rubrique</h2>
                @if ($sousCategories->count() > 12)
                    <label class="relative w-full sm:w-64">
                        <span class="sr-only">Filtrer les rubriques</span>
                        <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" />
                        <input type="search" x-model="filtre" placeholder="Filtrer les rubriques…" class="input rounded-full py-2 pl-9">
                    </label>
                @endif
            </div>

            @if ($sousCategories->isEmpty())
                <x-empty icon="layers" title="Aucune rubrique active" class="mt-6">Revenez bientôt, cette catégorie est en cours d'organisation.</x-empty>
            @else
                <ul class="mt-5 grid gap-2.5 sm:grid-cols-2">
                    @foreach ($sousCategories as $sous)
                        <li x-show="!filtre || @js(\Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($sous->DESIGNATION))).includes(filtre.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''))">
                            <a href="{{ route('annuaire.sous-categorie', [$categorie->LIEN, $sous->LIEN]) }}" class="group flex items-center justify-between gap-4 rounded-xl border border-line bg-white px-4 py-3.5 transition hover:border-ink/25 hover:shadow-[var(--shadow-card)]">
                                <span class="font-semibold text-ink">{{ $sous->DESIGNATION }}</span>
                                <span class="flex shrink-0 items-center gap-2 text-sm text-muted">
                                    {{ number_format($sous->total, 0, ',', ' ') }}
                                    <x-icon name="chevron-right" class="size-4 text-ink/30 transition group-hover:translate-x-0.5 group-hover:text-ink" />
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($clients->isNotEmpty())
                <div class="mt-12 flex items-center gap-2">
                    <span class="grid size-8 place-items-center rounded-full bg-amber"><x-icon name="crown" class="size-4" /></span>
                    <h2 class="text-xl font-extrabold">Les partenaires Pratik du secteur</h2>
                </div>
                <div class="mt-5 grid gap-3 sm:grid-cols-2">
                    @foreach ($clients as $entreprise)
                        <x-entreprise-card :entreprise="$entreprise" :show-phone="false" />
                    @endforeach
                </div>
            @endif

            @include('site.annuaire._inscription', ['question' => 'Vous exercez dans ce secteur ?'])
        </section>

        <aside aria-label="Annonces" class="min-w-0">
            <x-pubs-colonne :pubs="$pubs" />
        </aside>
    </div>
@endsection
