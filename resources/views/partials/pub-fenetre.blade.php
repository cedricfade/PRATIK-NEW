{{-- Publicité en fenêtre du menu courant (Admin › Publicités). Incluse par les layouts du site et de l'immobilier. --}}
@php
    $routePub = (string) request()->route()?->getName();
    $pagePub = match (true) {
        $routePub === 'home' => 'accueil',
        str_starts_with($routePub, 'annuaire.'), $routePub === 'recherche' => 'annuaire',
        str_starts_with($routePub, 'pharmacies.') => 'pharmacies',
        str_starts_with($routePub, 'immo.') && ! str_starts_with($routePub, 'immo.pro.') && $routePub !== 'immo.login' => 'immobilier',
        str_starts_with($routePub, 'news.') => 'news',
        str_starts_with($routePub, 'papiers.') => 'papiers',
        str_starts_with($routePub, 'vols.') => 'vols',
        default => null,
    };
    $fenetrePub = $pagePub ? \App\Models\Publicite::fenetrePour($pagePub, ((int) $__env->yieldContent('pub_categorie')) ?: null) : null;
    $lienPub = $fenetrePub ? \App\Models\Publicite::lienSuivi($fenetrePub) : null;
@endphp

@if ($fenetrePub)
    <div x-data="pubFenetre(@js(['id' => $fenetrePub['id'], 'image' => $fenetrePub['image_url']]))" x-show="ouverte" x-cloak
         x-transition.opacity.duration.200ms
         @keydown.escape.window="fermer()"
         class="fixed inset-0 z-[80] grid place-items-center overflow-y-auto bg-ink/75 p-4 sm:p-6"
         role="dialog" aria-modal="true" aria-label="Publicité">
        <div class="relative w-full max-w-lg" @click.outside="fermer()">
            <button type="button" x-ref="fermer" @click="fermer()"
                    class="absolute -top-3 -right-3 z-10 grid size-10 place-items-center rounded-full bg-white text-ink shadow-lg ring-1 ring-black/10 transition hover:bg-sand focus-visible:outline-2 focus-visible:outline-amber"
                    aria-label="Fermer la publicité">
                <x-icon name="x" class="size-5" />
            </button>
            @if ($lienPub)
                <a href="{{ $lienPub }}" target="_blank" rel="noopener sponsored" @click="fermer()" class="block">
                    <img :src="ouverte ? image : ''" alt="{{ $fenetrePub['titre'] ?: 'Publicité' }}" class="max-h-[82vh] w-full rounded-xl bg-white object-contain shadow-2xl">
                </a>
            @else
                <img :src="ouverte ? image : ''" alt="{{ $fenetrePub['titre'] ?: 'Publicité' }}" class="max-h-[82vh] w-full rounded-xl bg-white object-contain shadow-2xl">
            @endif
            <p class="mt-3 text-center text-xs text-white/70">
                Publicité · <button type="button" @click="fermer()" class="underline underline-offset-2 hover:text-white">Fermer</button>
            </p>
        </div>
    </div>
@endif
