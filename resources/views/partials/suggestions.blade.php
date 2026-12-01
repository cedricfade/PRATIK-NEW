{{-- Propositions pendant la saisie (Alpine.data('suggestions') dans resources/js/app.js).
     À inclure dans un formulaire « relative » qui porte x-data="suggestions(…)". Variable : $liste (id de la liste). --}}
<div x-show="ouvert" x-cloak x-transition.opacity.duration.150ms @mousedown.prevent
     class="absolute inset-x-0 top-full z-30 mt-2 max-h-[min(70vh,34rem)] overflow-y-auto rounded-2xl bg-white p-2 text-left text-ink shadow-[0_24px_60px_-20px_rgb(20_31_37/0.45)] ring-1 ring-line">
    <ul id="{{ $liste }}" role="listbox" aria-label="Propositions">
        <template x-if="resultats.rubriques.length">
            <li role="presentation" class="px-3 pt-2 pb-1 text-[11px] font-bold tracking-[0.12em] text-muted uppercase">Rubriques</li>
        </template>
        <template x-for="(r, i) in resultats.rubriques" :key="'r' + i">
            <li role="option" :id="'{{ $liste }}-' + i" :aria-selected="actif === i">
                <a :href="r.url" @mouseenter="actif = i" :class="actif === i && 'bg-amber-wash'" class="flex items-center gap-3 rounded-xl px-3 py-2.5">
                    <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-amber-wash text-ink"><x-icon name="layers" class="size-[18px]" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-semibold"><template x-for="p in morceaux(r.nom)"><span :class="p.m && 'rounded-sm bg-amber/45'" x-text="p.t"></span></template></span>
                        <span class="block truncate text-xs text-muted">Rubrique · <span x-text="r.categorie"></span></span>
                    </span>
                    <x-icon name="arrow-right" class="size-4 text-ink/30" />
                </a>
            </li>
        </template>

        <template x-if="resultats.entreprises.length">
            <li role="presentation" class="px-3 pt-3 pb-1 text-[11px] font-bold tracking-[0.12em] text-muted uppercase">Entreprises</li>
        </template>
        <template x-for="(e, j) in resultats.entreprises" :key="'e' + j">
            <li role="option" :id="'{{ $liste }}-' + (resultats.rubriques.length + j)" :aria-selected="actif === resultats.rubriques.length + j">
                <a :href="e.url" @mouseenter="actif = resultats.rubriques.length + j" :class="actif === resultats.rubriques.length + j && 'bg-amber-wash'" class="flex items-center gap-3 rounded-xl px-3 py-2.5">
                    <span class="grid size-10 shrink-0 place-items-center overflow-hidden rounded-lg border border-line bg-white text-sm font-bold text-ink/70">
                        <template x-if="e.logo"><img :src="e.logo" alt="" class="size-full object-contain p-0.5" x-on:error="e.logo = null"></template>
                        <template x-if="!e.logo"><span x-text="e.initiales"></span></template>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="flex items-center gap-2">
                            <span class="truncate font-semibold"><template x-for="p in morceaux(e.titre)"><span :class="p.m && 'rounded-sm bg-amber/45'" x-text="p.t"></span></template></span>
                            <span x-show="e.top" class="shrink-0 rounded-full bg-amber px-1.5 py-px text-[9px] font-extrabold tracking-wide whitespace-nowrap text-ink">TOP&nbsp;12</span>
                        </span>
                        <span class="block truncate text-xs text-muted"><span x-text="e.activite"></span><span x-show="e.activite && e.commune"> · </span><span x-text="e.commune"></span></span>
                    </span>
                </a>
            </li>
        </template>

        <template x-if="vide">
            <li class="px-3 py-6 text-center text-sm text-muted">Aucune proposition pour « <span x-text="terme"></span> ». Lancez la recherche pour chercher plus largement.</li>
        </template>
    </ul>
    <a x-show="resultats.tout" :href="resultats.tout" class="mt-1 flex items-center justify-between gap-3 rounded-xl border-t border-line px-3 py-3 text-sm font-semibold hover:bg-sand">
        <span class="truncate">Voir tous les résultats pour « <span x-text="terme"></span> »</span>
        <x-icon name="arrow-right" class="size-4 shrink-0" />
    </a>
</div>
