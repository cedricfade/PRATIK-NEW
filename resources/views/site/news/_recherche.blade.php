{{-- Barre de recherche des news (titres des articles et des unes), avec propositions pendant la saisie. Variable : $terme (opt.) --}}
<form action="{{ route('news.recherche') }}" method="GET" role="search" x-data="suggestions(@js(route('news.suggestions')), ['articles', 'unes'])" @click.outside="fermer()" class="relative w-full sm:w-80">
    <label class="sr-only" for="q-news">Rechercher une news par son titre</label>
    <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-ink/50" />
    <input id="q-news" name="q" type="search" value="{{ $terme ?? '' }}" required minlength="2" placeholder="Rechercher un titre, un journal…" x-ref="champ" autocomplete="off" role="combobox" aria-autocomplete="list" :aria-expanded="ouvert" aria-controls="propositions-news" :aria-activedescendant="actif >= 0 ? 'propositions-news-' + actif : null"
           @input="saisir()" @focus="rouvrir()" @keydown.down.prevent="descendre()" @keydown.up.prevent="monter()" @keydown.enter="valider($event)" @keydown.escape="fermer()"
           class="input w-full rounded-full py-2.5 pr-4 pl-10 text-sm font-medium placeholder:font-normal">

    <div x-show="ouvert" x-cloak x-transition.opacity.duration.150ms @mousedown.prevent
         class="absolute top-full right-0 left-0 z-30 mt-2 max-h-[min(70vh,36rem)] overflow-y-auto rounded-2xl bg-white p-2 text-left text-ink shadow-[0_24px_60px_-20px_rgb(20_31_37/0.45)] ring-1 ring-line sm:left-auto sm:w-[30rem]">
        <ul id="propositions-news" role="listbox" aria-label="Propositions">
            <template x-if="resultats.articles.length">
                <li role="presentation" class="px-3 pt-2 pb-1 text-[11px] font-bold tracking-[0.12em] text-muted uppercase">Articles</li>
            </template>
            <template x-for="(a, i) in resultats.articles" :key="'a' + i">
                <li role="option" :id="'propositions-news-' + i" :aria-selected="actif === i">
                    <a :href="a.url" @mouseenter="actif = i" :class="actif === i && 'bg-amber-wash'" class="flex items-center gap-3 rounded-xl px-3 py-2">
                        <span class="size-12 shrink-0 overflow-hidden rounded-lg bg-sand"><img :src="a.image" alt="" class="size-full object-cover" x-on:error="$el.remove()"></span>
                        <span class="min-w-0 flex-1">
                            <span class="line-clamp-2 text-sm leading-snug font-semibold"><template x-for="p in morceaux(a.titre)"><span :class="p.m && 'rounded-sm bg-amber/45'" x-text="p.t"></span></template></span>
                            <span class="mt-0.5 block truncate text-xs text-muted"><span x-text="a.source"></span><span x-show="a.source && a.date"> · </span><span x-text="a.date"></span></span>
                        </span>
                    </a>
                </li>
            </template>

            <template x-if="resultats.unes.length">
                <li role="presentation" class="px-3 pt-3 pb-1 text-[11px] font-bold tracking-[0.12em] text-muted uppercase">Unes des journaux</li>
            </template>
            <template x-for="(u, j) in resultats.unes" :key="'u' + j">
                <li role="option" :id="'propositions-news-' + (resultats.articles.length + j)" :aria-selected="actif === resultats.articles.length + j">
                    <a :href="u.url" @mouseenter="actif = resultats.articles.length + j" :class="actif === resultats.articles.length + j && 'bg-amber-wash'" class="flex items-center gap-3 rounded-xl px-3 py-2">
                        <span class="h-12 w-9 shrink-0 overflow-hidden rounded-md border border-line bg-sand"><img :src="u.image" alt="" class="size-full object-cover object-top" x-on:error="$el.remove()"></span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold"><template x-for="p in morceaux(u.titre)"><span :class="p.m && 'rounded-sm bg-amber/45'" x-text="p.t"></span></template></span>
                            <span class="mt-0.5 block truncate text-xs text-muted"><span x-text="u.source"></span><span x-show="u.date"> du </span><span x-text="u.date"></span></span>
                        </span>
                    </a>
                </li>
            </template>

            <template x-if="vide">
                <li class="px-3 py-6 text-center text-sm text-muted">Aucun titre ne contient « <span x-text="terme"></span> ». Essayez un autre mot.</li>
            </template>
        </ul>
        <a x-show="resultats.tout && !vide" :href="resultats.tout" class="mt-1 flex items-center justify-between gap-3 rounded-xl border-t border-line px-3 py-3 text-sm font-semibold hover:bg-sand">
            <span class="truncate">Voir tous les résultats pour « <span x-text="terme"></span> »</span>
            <x-icon name="arrow-right" class="size-4 shrink-0" />
        </a>
    </div>
</form>
