@extends('layouts.site')

@section('title', 'Annuaire des entreprises de Côte d\'Ivoire')
@section('description', 'Trouvez les coordonnées, l\'adresse et le plan d\'accès de '.number_format($categories->sum('total'), 0, ',', ' ').' entreprises ivoiriennes, classées par secteur d\'activité.')

@section('content')
    <x-page-header :title="$textes['titre']" eyebrow="Annuaire Pratik" :breadcrumbs="['Accueil' => route('home'), 'Annuaire' => null]">
        <div class="space-y-2">{{ $textes['texte'] }}</div>
        <x-slot:actions>
            <div class="max-w-3xl">@include('site.annuaire._recherche')</div>
        </x-slot:actions>
    </x-page-header>

    <div @class(['container-page py-12', 'grid gap-10 lg:grid-cols-[minmax(0,1fr)_300px]' => $pubs->isNotEmpty()])>
        <section class="min-w-0">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <h2 class="section-title">Parcourir par secteur</h2>
                <p class="text-sm text-muted">{{ $categories->count() }} secteurs · {{ number_format($categories->sum('total'), 0, ',', ' ') }} entreprises</p>
            </div>
            <ul @class(['mt-6 grid grid-cols-2 gap-3', 'sm:grid-cols-3' => $pubs->isNotEmpty(), 'sm:grid-cols-3 lg:grid-cols-4' => $pubs->isEmpty()])>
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

            @include('site.annuaire._inscription')
        </section>

        @if ($pubs->isNotEmpty())
            <aside aria-label="Annonces" class="min-w-0">
                <x-pubs-colonne :pubs="$pubs" />
            </aside>
        @endif
    </div>
@endsection
