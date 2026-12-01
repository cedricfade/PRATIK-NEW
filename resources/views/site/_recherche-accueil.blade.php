{{-- Grande recherche de l'accueil (sans filtre de ville : les propositions s'affichent pendant la saisie). --}}
<form action="{{ route('recherche') }}" method="GET" role="search" x-data="suggestions(@js(route('annuaire.suggestions')))" @click.outside="fermer()"
      class="relative flex flex-col gap-1 rounded-2xl bg-white p-1.5 text-left text-ink shadow-[0_20px_50px_-20px_rgb(0_0_0/0.55)] ring-1 ring-black/5 sm:flex-row sm:items-center">
    <div class="flex flex-1 items-center gap-3 rounded-xl px-4 focus-within:bg-sand/60">
        <x-icon name="search" class="size-5 shrink-0 text-ink/50" />
        <div class="flex-1 py-2">
            <label for="q" class="block text-[11px] font-bold tracking-wide text-ink/50 uppercase">Que cherchez-vous ?</label>
            <input id="q" name="q" type="search" required minlength="2" placeholder="Une entreprise, un métier, un sigle… ex. « notaire », « SODECI »" x-ref="champ" autocomplete="off" role="combobox" aria-autocomplete="list" :aria-expanded="ouvert" aria-controls="propositions-accueil" :aria-activedescendant="actif >= 0 ? 'propositions-accueil-' + actif : null"
                   @input="saisir()" @focus="rouvrir()" @keydown.down.prevent="descendre()" @keydown.up.prevent="monter()" @keydown.enter="valider($event)" @keydown.escape="fermer()"
                   class="w-full border-0 bg-transparent p-0 text-base font-medium placeholder:font-normal placeholder:text-ink/40 focus:ring-0">
        </div>
    </div>
    <button class="btn-amber h-14 rounded-xl px-7 text-base">
        <x-icon name="search" class="size-5 sm:hidden" /> Rechercher
    </button>
    @include('partials.suggestions', ['liste' => 'propositions-accueil'])
</form>
