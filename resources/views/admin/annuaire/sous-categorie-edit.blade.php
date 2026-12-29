@extends('layouts.admin')
@section('title', 'Sous-catégorie : '.$sous->DESIGNATION)

@section('content')
<a href="{{ route('admin.sous-categories.index', ['categorie' => $sous->CATEGORIE_ID]) }}" class="text-sm text-muted hover:text-ink">← Retour</a>
<form method="POST" enctype="multipart/form-data" action="{{ route('admin.sous-categories.update', $sous->ID) }}" class="card mt-4 grid max-w-3xl gap-4 p-5 md:grid-cols-2">
    @csrf @method('PUT')
    <div><label class="label">Catégorie</label>
        <select name="categorie_id" class="input">@foreach ($categories as $c)<option value="{{ $c->ID }}" @selected(old('categorie_id', $sous->CATEGORIE_ID) == $c->ID)>{{ $c->DESIGNATION }}</option>@endforeach</select>
    </div>
    <div><label class="label">Nom</label><input name="designation" value="{{ old('designation', $sous->DESIGNATION) }}" class="input" required></div>
    <div><label class="label">Lien</label><input name="lien" value="{{ old('lien', $sous->LIEN) }}" class="input"><p class="mt-1 text-xs text-amber-deep">Le modifier change l'URL publique.</p></div>
    <label class="flex items-center gap-2 pt-7 text-sm"><input type="hidden" name="activation" value="0"><input type="checkbox" name="activation" value="1" @checked(old('activation', $sous->ACTIVATION)) class="rounded border-line"> Visible sur le site</label>
    <div class="md:col-span-2">
        <label class="label">Au pluriel, dans « Annuaire des … » <span class="font-normal text-muted">(vide = « {{ \App\Support\PlurielAnnuaire::de($sous->DESIGNATION) }} »)</span></label>
        <input name="nom_pluriel" value="{{ old('nom_pluriel', $sous->NOM_PLURIEL) }}" class="input" maxlength="200" placeholder="{{ \App\Support\PlurielAnnuaire::de($sous->DESIGNATION) }}">
        <p class="mt-1 text-xs text-muted">Utilisé dans le titre et le texte de la page : « Annuaire des {{ \App\Support\TextesAnnuaire::nom($sous) }} de Côte d'Ivoire ».</p>
    </div>
    <div class="md:col-span-2">
        <label class="label">Titre de la page <span class="font-normal text-muted">(vide = « {{ \App\Support\TextesAnnuaire::titreSousCategorie(new \App\Models\SousCategorie(['DESIGNATION' => $sous->DESIGNATION, 'NOM_PLURIEL' => $sous->NOM_PLURIEL])) }} »)</span></label>
        <input name="titre_page" value="{{ old('titre_page', $sous->TITRE_PAGE) }}" class="input" maxlength="200">
        <p class="mt-1 text-xs text-muted">Le titre par défaut se règle dans <a href="{{ route('admin.apparence.annuaire') }}" class="link">Apparence › Textes de l'annuaire</a>.</p>
    </div>
    <div class="md:col-span-2"><label class="label">Texte de présentation <span class="font-normal text-muted">(sous le titre)</span></label><textarea name="descriptif" rows="4" class="input">{{ old('descriptif', $sous->DESCRIPTIF) }}</textarea></div>
    <div class="md:col-span-2"><label class="label">Balises meta / description SEO</label><textarea name="metas" rows="3" class="input">{{ old('metas', $sous->METAS) }}</textarea></div>
    <div class="md:col-span-2 flex flex-wrap items-start gap-4 rounded-lg border border-line p-4">
        @if ($sous->pub_url)<img src="{{ $sous->pub_url }}" alt="" class="h-24 rounded border border-line object-contain">@endif
        <div class="flex-1 space-y-2">
            <label class="label">Bannière publicitaire</label>
            <input type="file" name="pub" accept="image/*" class="text-sm">
            @if ($sous->PUBS)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="supprimer_pub" value="1" class="rounded border-line"> Retirer la bannière</label>@endif
            <input name="lien_pub" value="{{ old('lien_pub', $sous->LIEN_PUB) }}" class="input" placeholder="Lien de la bannière (https://)">
        </div>
    </div>
    <div class="md:col-span-2 flex justify-end"><button class="btn-ink">Enregistrer</button></div>
</form>

{{-- TOP 12 : place de chaque fiche VIP dans la rubrique --}}
<section id="top12" class="card mt-6 max-w-3xl scroll-mt-6 p-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="max-w-xl">
            <h2 class="text-base font-semibold">TOP 12 · classement</h2>
            <p class="mt-1 text-sm text-muted">Les fiches VIP de la rubrique s'affichent en haut de la page, en logos (6 par ligne). Donnez une place aux entreprises qui ont payé pour un rang (place n°1 = premier logo) ; les autres suivent, tirées au hasard toutes les heures.</p>
        </div>
        @if ($sous->categorie)
            <a href="{{ route('annuaire.sous-categorie', [$sous->categorie->LIEN, $sous->LIEN]) }}" target="_blank" rel="noopener" class="btn-line btn-sm shrink-0">Voir la page <x-icon name="external" class="size-3.5" /></a>
        @endif
    </div>

    @if ($vips->isEmpty())
        <p class="mt-4 rounded-lg bg-sand px-3 py-4 text-sm text-muted">Aucune fiche VIP dans cette rubrique. Cochez « VIP » dans la fiche d'une entreprise (onglet Infos › Visibilité) pour la faire entrer dans le TOP 12.</p>
    @else
        <form method="POST" action="{{ route('admin.sous-categories.top12', $sous->ID) }}" class="mt-4">
            @csrf @method('PUT')
            <ul class="divide-y divide-line rounded-lg border border-line">
                @foreach ($vips as $vip)
                    <li class="flex items-center gap-3 px-3 py-2">
                        <x-logo-tile :src="$vip->annuaire?->logo_url" :name="$vip->TITRE" size="size-10" />
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('admin.entreprises.edit', [$vip->ID, 'onglet' => 'thematiques']) }}" class="block truncate text-sm font-medium hover:underline">{{ $vip->TITRE }}</a>
                            @if ($vip->commune)<span class="text-xs text-muted">{{ $vip->commune->DESIGNATION }}</span>@endif
                        </div>
                        <label class="sr-only" for="rang-{{ $vip->ID }}">Place de {{ $vip->TITRE }}</label>
                        <select id="rang-{{ $vip->ID }}" name="rangs[{{ $vip->ID }}]" class="input w-36 py-1.5 text-sm">
                            <option value="">Au hasard</option>
                            @for ($place = 1; $place <= \App\Support\Top12::PLACES; $place++)
                                <option value="{{ $place }}" @selected((int) old('rangs.'.$vip->ID, $vip->rang_top12) === $place)>Place n°{{ $place }}</option>
                            @endfor
                        </select>
                    </li>
                @endforeach
            </ul>
            @if ($vips->count() > \App\Support\Top12::PLACES)
                <p class="mt-2 text-xs text-amber-deep">{{ $vips->count() }} fiches VIP pour {{ \App\Support\Top12::PLACES }} places : celles sans place se partagent, au hasard, les places restantes.</p>
            @endif
            <div class="mt-4 flex justify-end"><button class="btn-ink">Enregistrer le classement</button></div>
        </form>
    @endif
</section>
@endsection
