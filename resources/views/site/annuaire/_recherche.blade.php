{{-- Barre de recherche de l'annuaire. Variables : $communes, $terme (opt.), $commune (opt.) --}}
<form id="recherche" action="{{ route('recherche') }}" method="GET" role="search" x-data="suggestions(@js(route('annuaire.suggestions')))" @click.outside="fermer()" class="relative flex scroll-mt-28 flex-col gap-1 rounded-2xl border border-line bg-white p-1.5 shadow-[var(--shadow-lift)] sm:flex-row sm:items-center">
    <label class="sr-only" for="q-annuaire">Que cherchez-vous ?</label>
    <div class="flex flex-1 items-center gap-3 rounded-xl px-4 focus-within:bg-sand/60">
        <x-icon name="search" class="size-5 shrink-0 text-ink/50" />
        <input id="q-annuaire" name="q" type="search" value="{{ $terme ?? '' }}" required minlength="2" placeholder="Nom, sigle, métier… ex. « notaire », « SODECI »" x-ref="champ" autocomplete="off" role="combobox" aria-autocomplete="list" :aria-expanded="ouvert" aria-controls="propositions-annuaire" :aria-activedescendant="actif >= 0 ? 'propositions-annuaire-' + actif : null"
                   @input="saisir()" @focus="rouvrir()" @keydown.down.prevent="descendre()" @keydown.up.prevent="monter()" @keydown.enter="valider($event)" @keydown.escape="fermer()" class="w-full border-0 bg-transparent py-3.5 text-[15px] font-medium placeholder:font-normal focus:ring-0">
    </div>
    <div class="hidden h-8 w-px bg-line sm:block"></div>
    <label class="sr-only" for="commune-annuaire">Commune</label>
    <div class="flex items-center gap-2 rounded-xl px-4 focus-within:bg-sand/60 sm:w-56">
        <x-icon name="map-pin" class="size-5 shrink-0 text-ink/50" />
        <select id="commune-annuaire" name="commune" class="w-full border-0 bg-transparent py-3.5 pr-8 pl-0 text-sm font-medium focus:ring-0">
            <option value="">Toutes les villes</option>
            @foreach ($communes as $c)
                <option value="{{ $c->LIEN }}" @selected(($commune->LIEN ?? null) === $c->LIEN)>{{ $c->DESIGNATION }}</option>
            @endforeach
        </select>
    </div>
    <button class="btn-amber rounded-xl px-6 py-3.5">Rechercher</button>
    @include('partials.suggestions', ['liste' => 'propositions-annuaire'])
</form>
