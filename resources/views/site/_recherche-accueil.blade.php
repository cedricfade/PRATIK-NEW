{{-- Grande recherche de l'accueil : quoi + où. --}}
<form action="{{ route('recherche') }}" method="GET" role="search" x-data="suggestions(@js(route('annuaire.suggestions')))" @click.outside="fermer()"
      class="relative flex flex-col gap-1 rounded-2xl bg-white p-1.5 text-left text-ink shadow-[0_20px_50px_-20px_rgb(0_0_0/0.55)] ring-1 ring-black/5 sm:flex-row sm:items-center">
    <div class="flex flex-1 items-center gap-3 rounded-xl px-4 focus-within:bg-sand/60">
        <x-icon name="search" class="size-5 shrink-0 text-ink/50" />
        <div class="flex-1 py-2">
            <label for="q" class="block text-[11px] font-bold tracking-wide text-ink/50 uppercase">Quoi ?</label>
            <input id="q" name="q" type="search" required minlength="2" placeholder="Entreprise, métier, sigle…" x-ref="champ" autocomplete="off" role="combobox" aria-autocomplete="list" :aria-expanded="ouvert" aria-controls="propositions-accueil" :aria-activedescendant="actif >= 0 ? 'propositions-accueil-' + actif : null"
                   @input="saisir()" @focus="rouvrir()" @keydown.down.prevent="descendre()" @keydown.up.prevent="monter()" @keydown.enter="valider($event)" @keydown.escape="fermer()"
                   class="w-full border-0 bg-transparent p-0 text-base font-medium placeholder:font-normal placeholder:text-ink/40 focus:ring-0">
        </div>
    </div>
    <div class="hidden h-10 w-px bg-line sm:block"></div>
    <div class="flex items-center gap-3 rounded-xl px-4 focus-within:bg-sand/60 sm:w-60">
        <x-icon name="map-pin" class="size-5 shrink-0 text-ink/50" />
        <div class="flex-1 py-2">
            <label for="commune" class="block text-[11px] font-bold tracking-wide text-ink/50 uppercase">Où ?</label>
            <select id="commune" name="commune" class="w-full border-0 bg-transparent p-0 pr-7 text-base font-medium focus:ring-0">
                <option value="">Toutes les villes</option>
                @foreach ($communes as $c)
                    <option value="{{ $c->LIEN }}">{{ $c->DESIGNATION }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <button class="btn-amber h-14 rounded-xl px-7 text-base">
        <x-icon name="search" class="size-5 sm:hidden" /> Rechercher
    </button>
    @include('partials.suggestions', ['liste' => 'propositions-accueil'])
</form>
