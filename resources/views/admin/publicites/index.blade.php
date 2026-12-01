@extends('layouts.admin')
@section('title', 'Publicités du site')

@section('content')
{{-- Onglets --}}
<div class="mb-5 flex flex-wrap items-center gap-2">
    @foreach (\App\Models\Publicite::FORMATS as $cle => $libelle)
        <a href="{{ route('admin.publicites.index', ['format' => $cle]) }}" @class([
            'inline-flex items-center gap-2 rounded-md px-3 py-2 text-sm font-medium',
            'bg-ink text-white' => $format === $cle,
            'bg-white text-ink/70 ring-1 ring-line hover:text-ink' => $format !== $cle,
        ])>
            {{ $libelle }}
            <span @class(['rounded-full px-1.5 text-xs', 'bg-white/15' => $format === $cle, 'bg-sand' => $format !== $cle])>{{ $compteurs[$cle] ?? 0 }}</span>
        </a>
    @endforeach
    <a href="{{ route('admin.apparence.application') }}" class="inline-flex items-center gap-1.5 rounded-md bg-white px-3 py-2 text-sm font-medium text-ink/70 ring-1 ring-line hover:text-ink">
        <x-icon name="smartphone" class="size-4" /> Application mobile
    </a>
</div>

<div class="grid items-start gap-6 xl:grid-cols-[1fr_400px]">
    {{-- Liste --}}
    <div class="space-y-5">
        <div class="rounded-lg border border-line bg-white px-4 py-3 text-sm text-ink/75">
            @if ($format === 'fenetre')
                <strong class="text-ink">Fenêtres :</strong> l'image s'ouvre par-dessus la page quand le visiteur arrive sur le menu choisi ; il la ferme avec la croix.
                Elle s'ouvre <strong>une fois par visite</strong> (elle ne revient pas à chaque clic dans le même menu).
                Si plusieurs fenêtres visent le même menu, une est tirée au hasard. Une fenêtre réglée sur une catégorie de l'annuaire passe avant celle de tout l'annuaire.
                Dans l'application mobile, elle s'ouvre aussi à l'entrée du menu (sauf l'accueil, qui a déjà sa publicité de lancement).
                Format conseillé : 800 × 1000 px (portrait) ou 1000 × 1000 px. Les GIF animés sont acceptés.
            @elseif ($format === 'partenaire')
                <strong class="text-ink">Partenaires :</strong> leurs logos défilent dans la section « Nos partenaires » de l'<strong>accueil du site</strong>
                et/ou dans le bandeau en bas de toutes les pages de <strong>Pratik Immobilier</strong> (choix « Où afficher le logo »), dans l'ordre de leur position.
                Un clic ouvre le lien du partenaire dans un nouvel onglet.
                Sur l'immobilier, <strong>sans partenaire en ligne</strong>, le bandeau montre automatiquement les logos des agences et promoteurs ; sur l'accueil, la section n'apparaît qu'avec au moins un partenaire.
                Logo conseillé : PNG sur fond transparent ou blanc, format paysage d'environ 400 × 200 px ; il s'affiche dans une tuile blanche, légèrement grisé, en couleurs au survol.
            @else
                <strong class="text-ink">Visuels à droite :</strong> ils s'empilent dans la colonne de droite, dans l'ordre de leur position.
                Ceux d'une catégorie s'affichent sur la page de la catégorie <strong>et sur toutes ses sous-catégories</strong>.
                Une catégorie sans visuel reprend ceux de la page des thématiques.
                Dans l'application mobile, ils défilent dans un bandeau « Annonces » de l'annuaire.
                Format conseillé : 384 × 486 px (comme sur l'ancien site) ; toutes les hauteurs sont acceptées.
            @endif
            <span class="mt-1 block">Pour retirer une publicité sans la supprimer, coupez son <strong class="text-ink">interrupteur</strong> ; rallumez-le pour la remettre.</span>
        </div>

        @forelse ($groupes as $emplacement => $liste)
            <section class="card overflow-hidden">
                <h2 class="flex items-center justify-between border-b border-line px-5 py-3 font-sans text-sm font-semibold">
                    <span>{{ $emplacement }}</span>
                    <span class="font-normal text-muted">{{ $liste->count() }} {{ $liste->count() > 1 ? 'publicités' : 'publicité' }}</span>
                </h2>
                <div class="divide-y divide-line/70">
                    @foreach ($liste as $pub)
                        <div x-data="{ edit: {{ $errors->any() && (int) old('_pub') === $pub->id ? 'true' : 'false' }} }">
                            <div class="flex items-center gap-4 px-5 py-3">
                                <a href="{{ $pub->image_url }}" target="_blank" class="shrink-0">
                                    @if ($format === 'partenaire')
                                        <img src="{{ $pub->image_url }}" alt="" loading="lazy" class="h-14 w-24 rounded-md border border-line bg-white object-contain p-1.5">
                                    @else
                                        <img src="{{ $pub->image_url }}" alt="" loading="lazy" class="h-20 w-16 rounded-md border border-line bg-sand object-cover">
                                    @endif
                                </a>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-medium text-ink">{{ $pub->titre ?: 'Sans nom' }}</p>
                                    <p class="truncate text-xs text-muted">
                                        @if ($pub->lien)<a href="{{ $pub->lien }}" target="_blank" rel="noopener" class="hover:text-ink">{{ $pub->lien }}</a>@else Sans lien @endif
                                    </p>
                                    <p class="mt-1 text-xs text-muted">
                                        @if ($pub->debut || $pub->fin)
                                            {{ $pub->debut ? 'du '.$pub->debut->format('d/m/Y') : '' }} {{ $pub->fin ? 'au '.$pub->fin->format('d/m/Y') : '' }} ·
                                        @endif
                                        {{ number_format($pub->clics, 0, ',', ' ') }} {{ $pub->clics > 1 ? 'clics' : 'clic' }}
                                        @if ($format !== 'fenetre') · position {{ $pub->ordre }} @endif
                                    </p>
                                </div>
                                @if ($pub->en_ligne)
                                    <span class="tag-garde shrink-0">En ligne</span>
                                @else
                                    <span class="tag shrink-0">{{ ! $pub->actif ? 'Désactivée' : ($pub->fin && $pub->fin->isPast() ? 'Terminée' : 'Programmée') }}</span>
                                @endif
                                {{-- Interrupteur : active ou désactive en un clic --}}
                                <form method="POST" action="{{ route('admin.publicites.basculer', $pub) }}" class="shrink-0">
                                    @csrf @method('PATCH')
                                    <button type="submit" role="switch" aria-checked="{{ $pub->actif ? 'true' : 'false' }}"
                                            aria-label="{{ $pub->actif ? 'Désactiver' : 'Activer' }} « {{ $pub->titre ?: 'cette publicité' }} »"
                                            title="{{ $pub->actif ? 'Désactiver' : 'Activer' }}"
                                            @class([
                                                'relative inline-flex h-6 w-11 items-center rounded-full transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber',
                                                'bg-garde' => $pub->actif,
                                                'bg-ink/20 hover:bg-ink/30' => ! $pub->actif,
                                            ])>
                                        <span @class(['inline-block size-5 rounded-full bg-white shadow transition', 'translate-x-5.5' => $pub->actif, 'translate-x-0.5' => ! $pub->actif])></span>
                                    </button>
                                </form>
                                <div class="flex shrink-0 gap-1.5">
                                    <button type="button" class="btn-line btn-sm" @click="edit = !edit" aria-label="Modifier"><x-icon name="pencil" class="size-3.5" /></button>
                                    <x-admin.delete-button :action="route('admin.publicites.destroy', $pub)" />
                                </div>
                            </div>

                            <form x-show="edit" x-cloak method="POST" enctype="multipart/form-data" action="{{ route('admin.publicites.update', $pub) }}" class="space-y-3 border-t border-line bg-paper px-5 py-4">
                                @csrf @method('PUT')
                                <input type="hidden" name="_pub" value="{{ $pub->id }}">
                                @include('admin.publicites._champs', ['pub' => $pub])
                                <div>
                                    <label class="label" for="image-{{ $pub->id }}">{{ $format === 'partenaire' ? 'Remplacer le logo' : 'Remplacer l\'image' }}</label>
                                    <input id="image-{{ $pub->id }}" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" class="block w-full text-sm">
                                </div>
                                <div class="flex gap-2">
                                    <button class="btn-ink btn-sm">Enregistrer</button>
                                    <button type="button" class="btn-ghost btn-sm" @click="edit = false">Annuler</button>
                                </div>
                            </form>
                        </div>
                    @endforeach
                </div>
            </section>
        @empty
            <div class="card px-5 py-10 text-center">
                <x-icon name="megaphone" class="mx-auto size-8 text-muted" />
                @if ($format === 'partenaire')
                    <p class="mt-3 font-medium">Aucun partenaire pour l'instant</p>
                    <p class="mt-1 text-sm text-muted">En attendant, le bandeau affiche les logos des agences et promoteurs. Ajoutez le premier partenaire avec le formulaire.</p>
                @else
                    <p class="mt-3 font-medium">Aucune publicité pour l'instant</p>
                    <p class="mt-1 text-sm text-muted">Ajoutez la première avec le formulaire.</p>
                @endif
            </div>
        @endforelse
    </div>

    {{-- Ajout --}}
    <form method="POST" enctype="multipart/form-data" action="{{ route('admin.publicites.store') }}"
          x-data="{ apercu: null, choisir(e) { const f = e.target.files[0]; this.apercu = f ? URL.createObjectURL(f) : null } }"
          class="card space-y-4 p-5 xl:sticky xl:top-6">
        @csrf
        <input type="hidden" name="format" value="{{ $format }}">
        <h2 class="font-sans text-base font-semibold">{{ match ($format) { 'fenetre' => 'Nouvelle fenêtre publicitaire', 'partenaire' => 'Nouveau partenaire', default => 'Nouveau visuel à droite' } }}</h2>

        <div>
            <label class="label" for="nouvelle-image">{{ $format === 'partenaire' ? 'Logo' : 'Image' }}</label>
            <input id="nouvelle-image" type="file" name="image" required accept="image/jpeg,image/png,image/webp,image/gif" @change="choisir" class="block w-full text-sm">
            @error('image')<p class="input-error">{{ $message }}</p>@enderror
            <template x-if="apercu"><img :src="apercu" alt="" class="mt-3 max-h-64 rounded-lg border border-line"></template>
        </div>

        @include('admin.publicites._champs', ['pub' => null])
        @error('titre')<p class="input-error">{{ $message }}</p>@enderror
        @error('lien')<p class="input-error">{{ $message }}</p>@enderror
        @error('fin')<p class="input-error">{{ $message }}</p>@enderror

        <button class="btn-amber w-full"><x-icon name="plus" class="size-4" /> Ajouter</button>
    </form>
</div>
@endsection
