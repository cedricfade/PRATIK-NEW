@extends('layouts.admin')
@section('title', 'Textes de l\'annuaire')

@php
    $nomCategorie = $exempleCategorie->DESIGNATION ?? 'Activités juridiques';
    $nomSous = $exempleSous->DESIGNATION ?? 'Cabinets d\'Avocat';
@endphp

@section('content')
<div class="flex items-start justify-between gap-3">
    @include('admin.apparence._onglets', ['actif' => 'annuaire'])
    <a href="{{ route('annuaire.index') }}" target="_blank" class="mt-2 inline-flex shrink-0 items-center gap-1.5 text-sm text-muted hover:text-ink">
        Voir l'annuaire <x-icon name="external" class="size-3.5" />
    </a>
</div>

<form method="POST" action="{{ route('admin.apparence.annuaire.update') }}"
      x-data="{
          categorieTitre: @js(old('categorie_titre', $valeurs['categorie_titre'])),
          categorieTexte: @js(old('categorie_texte', $valeurs['categorie_texte'])),
          sousTitre: @js(old('sous_titre', $valeurs['sous_titre'])),
          sousTexte: @js(old('sous_texte', $valeurs['sous_texte'])),
          nomCategorie: @js($nomCategorie),
          nomSous: @js($nomSous),
          remplir(t, nom) { return (t || '').replaceAll('{nom}', nom) },
      }"
      class="grid gap-6 xl:grid-cols-2">
    @csrf @method('PUT')

    {{-- Page des thématiques --}}
    <section class="card space-y-4 p-5 xl:col-span-2">
        <div>
            <h2 class="font-sans text-base font-semibold">Page de l'annuaire (liste des thématiques)</h2>
            <p class="mt-1 text-sm text-muted">Le texte affiché quand on clique sur « Annuaire », avant la liste des thématiques.</p>
        </div>
        <div>
            <label class="label" for="titre">Titre</label>
            <input id="titre" name="titre" value="{{ old('titre', $valeurs['titre']) }}" class="input" maxlength="200" required>
            @error('titre')<p class="input-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="texte">Texte</label>
            <textarea id="texte" name="texte" rows="6" class="input" maxlength="3000">{{ old('texte', $valeurs['texte']) }}</textarea>
            <p class="mt-1 text-xs text-muted">Laissez une ligne vide entre deux paragraphes. Entourez un mot de deux étoiles pour le mettre en gras : <code class="rounded bg-sand px-1">**Annuaire Pratik**</code>. <code class="rounded bg-sand px-1">{entreprises}</code> est remplacé par le nombre réel d'entreprises.</p>
        </div>
    </section>

    {{-- Gabarit des pages catégorie --}}
    <section class="card space-y-4 p-5">
        <div>
            <h2 class="font-sans text-base font-semibold">Pages d'une catégorie</h2>
            <p class="mt-1 text-sm text-muted">Par exemple <a href="{{ $exempleCategorie ? route('annuaire.categorie', $exempleCategorie->LIEN) : '#' }}" target="_blank" class="link">/annuaire/{{ $exempleCategorie->LIEN ?? 'activites-juridiques' }}</a>. <code class="rounded bg-sand px-1">{nom}</code> est remplacé par le nom de la catégorie.</p>
        </div>
        <div>
            <label class="label" for="categorie_titre">Titre</label>
            <input id="categorie_titre" name="categorie_titre" value="{{ old('categorie_titre', $valeurs['categorie_titre']) }}" x-model="categorieTitre" class="input" maxlength="200" required>
            @error('categorie_titre')<p class="input-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="categorie_texte">Texte sous le titre</label>
            <textarea id="categorie_texte" name="categorie_texte" x-model="categorieTexte" rows="3" class="input" maxlength="2000">{{ old('categorie_texte', $valeurs['categorie_texte']) }}</textarea>
        </div>
        <div class="rounded-lg bg-sand/70 p-4">
            <p class="text-[11px] font-semibold tracking-wide text-muted uppercase">Aperçu · {{ $nomCategorie }}</p>
            <p class="mt-1 text-lg font-semibold text-ink" x-text="remplir(categorieTitre, nomCategorie)"></p>
            <p class="mt-1 text-sm text-ink/75" x-text="remplir(categorieTexte, nomCategorie)"></p>
        </div>
    </section>

    {{-- Gabarit des pages sous-catégorie --}}
    <section class="card space-y-4 p-5">
        <div>
            <h2 class="font-sans text-base font-semibold">Pages d'une sous-catégorie</h2>
            <p class="mt-1 text-sm text-muted">Par exemple <a href="{{ $exempleSous && $exempleCategorie ? route('annuaire.sous-categorie', [$exempleCategorie->LIEN, $exempleSous->LIEN]) : '#' }}" target="_blank" class="link">/annuaire/…/{{ $exempleSous->LIEN ?? 'cabinets-avocats' }}</a>. <code class="rounded bg-sand px-1">{nom}</code> est remplacé par le nom de la sous-catégorie.</p>
        </div>
        <div>
            <label class="label" for="sous_titre">Titre</label>
            <input id="sous_titre" name="sous_titre" value="{{ old('sous_titre', $valeurs['sous_titre']) }}" x-model="sousTitre" class="input" maxlength="200" required>
            @error('sous_titre')<p class="input-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="sous_texte">Texte par défaut <span class="font-normal text-muted">(si la sous-catégorie n'a pas son propre texte)</span></label>
            <textarea id="sous_texte" name="sous_texte" x-model="sousTexte" rows="3" class="input" maxlength="2000">{{ old('sous_texte', $valeurs['sous_texte']) }}</textarea>
        </div>
        <div class="rounded-lg bg-sand/70 p-4">
            <p class="text-[11px] font-semibold tracking-wide text-muted uppercase">Aperçu · {{ $nomSous }}</p>
            <p class="mt-1 text-lg font-semibold text-ink" x-text="remplir(sousTitre, nomSous)"></p>
            <p class="mt-1 text-sm text-ink/75">{{ $exempleSous?->DESCRIPTIF ? \Illuminate\Support\Str::limit($exempleSous->DESCRIPTIF, 160) : '' }}<span x-show="!@js((bool) $exempleSous?->DESCRIPTIF)" x-text="remplir(sousTexte, nomSous)"></span></p>
            <p class="mt-2 text-sm font-semibold text-ink">{{ number_format($exempleTotal, 0, ',', ' ') }} {{ $exempleTotal > 1 ? 'entreprises trouvées' : 'entreprise trouvée' }}</p>
        </div>
    </section>

    <div class="flex flex-wrap items-center justify-between gap-3 xl:col-span-2">
        <p class="text-sm text-muted">
            Chaque catégorie et chaque sous-catégorie peut aussi avoir <strong>son propre titre et son propre texte</strong> :
            <a href="{{ route('admin.categories.index') }}" class="link">Catégories</a> ({{ $personnalisees['categories'] }} personnalisée(s)),
            <a href="{{ route('admin.sous-categories.index') }}" class="link">Sous-catégories</a> ({{ $personnalisees['sous'] }} avec un titre propre).
            Un champ vidé reprend le texte par défaut.
        </p>
        <button class="btn-ink">Enregistrer les textes</button>
    </div>
</form>
@endsection
