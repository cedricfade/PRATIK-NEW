{{-- Champs d'une publicité (ajout et modification). Variables : $format, $categories, $pub (null à l'ajout).
     Les partenaires choisissent seulement leur emplacement (accueil du site, immobilier ou les deux). --}}
@php
    // Les valeurs saisies (old) ne reviennent que dans le formulaire d'ajout, pas dans chaque ligne de la liste.
    $val = fn (string $champ, $defaut) => $pub ? $defaut : old($champ, $defaut);
    $pageActuelle = $val('page', $pub?->page ?? 'annuaire');
    $categorieActuelle = $val('categorie_id', $pub?->categorie_id);
    $prefixe = $pub ? 'pub'.$pub->id.'-' : 'nouvelle-';
@endphp

<div class="grid gap-3 sm:grid-cols-2" x-data="{ page: @js($pageActuelle) }">
    @if ($format === 'fenetre')
        <div>
            <label class="label" for="{{ $prefixe }}page">Menu</label>
            <select id="{{ $prefixe }}page" name="page" x-model="page" class="input py-2">
                @foreach (\App\Models\Publicite::PAGES as $cle => $libelle)
                    <option value="{{ $cle }}" @selected($pageActuelle === $cle)>{{ $libelle }}</option>
                @endforeach
            </select>
        </div>
        <div x-show="page === 'annuaire'">
            <label class="label" for="{{ $prefixe }}categorie">Dans l'annuaire</label>
            <select id="{{ $prefixe }}categorie" name="categorie_id" class="input py-2" :disabled="page !== 'annuaire'">
                <option value="">Toutes les pages de l'annuaire</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->ID }}" @selected((int) $categorieActuelle === (int) $c->ID)>{{ $c->DESIGNATION }} (et ses sous-catégories)</option>
                @endforeach
            </select>
        </div>
    @elseif ($format === 'partenaire')
        @php $pageActuelle = $val('page', $pub?->page ?? 'immobilier'); @endphp
        <div class="sm:col-span-2">
            <label class="label" for="{{ $prefixe }}page">Où afficher le logo</label>
            <select id="{{ $prefixe }}page" name="page" class="input py-2">
                @foreach (\App\Models\Publicite::PAGES_PARTENAIRES as $cle => $libelle)
                    <option value="{{ $cle }}" @selected($pageActuelle === $cle)>{{ $libelle }}</option>
                @endforeach
            </select>
        </div>
    @elseif ($format === 'colonne')
        <div class="sm:col-span-2">
            <label class="label" for="{{ $prefixe }}categorie">Emplacement</label>
            <select id="{{ $prefixe }}categorie" name="categorie_id" class="input py-2">
                <option value="">Page des thématiques (/annuaire)</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->ID }}" @selected((int) $categorieActuelle === (int) $c->ID)>{{ $c->DESIGNATION }} (catégorie et sous-catégories)</option>
                @endforeach
            </select>
        </div>
    @endif

    <div class="sm:col-span-2">
        <label class="label" for="{{ $prefixe }}lien">Lien au clic <span class="font-normal text-muted">(facultatif)</span></label>
        <input id="{{ $prefixe }}lien" name="lien" value="{{ $val('lien', $pub?->lien) }}" class="input py-2" placeholder="https://www.annonceur.ci">
    </div>
    <div @class(['sm:col-span-2' => $format === 'fenetre'])>
        @if ($format === 'partenaire')
            <label class="label" for="{{ $prefixe }}titre">Nom du partenaire</label>
            <input id="{{ $prefixe }}titre" name="titre" value="{{ $val('titre', $pub?->titre) }}" class="input py-2" maxlength="150" required placeholder="Banque partenaire">
        @else
            <label class="label" for="{{ $prefixe }}titre">Nom de l'annonceur <span class="font-normal text-muted">(interne)</span></label>
            <input id="{{ $prefixe }}titre" name="titre" value="{{ $val('titre', $pub?->titre) }}" class="input py-2" maxlength="150" placeholder="Librairie de France">
        @endif
    </div>
    @if ($format !== 'fenetre')
        <div>
            <label class="label" for="{{ $prefixe }}ordre">Position</label>
            <input id="{{ $prefixe }}ordre" type="number" name="ordre" min="0" max="999" value="{{ $val('ordre', $pub?->ordre ?? 0) }}" class="input py-2">
        </div>
    @endif
    <div>
        <label class="label" for="{{ $prefixe }}debut">Du</label>
        <input id="{{ $prefixe }}debut" type="date" name="debut" value="{{ $val('debut', $pub?->debut?->toDateString()) }}" class="input py-2">
    </div>
    <div>
        <label class="label" for="{{ $prefixe }}fin">Au</label>
        <input id="{{ $prefixe }}fin" type="date" name="fin" value="{{ $val('fin', $pub?->fin?->toDateString()) }}" class="input py-2">
    </div>
    <label class="flex items-center gap-2 text-sm sm:col-span-2">
        <input type="hidden" name="actif" value="0">
        <input type="checkbox" name="actif" value="1" @checked($val('actif', $pub?->actif ?? true)) class="rounded border-line"> Active
    </label>
</div>
