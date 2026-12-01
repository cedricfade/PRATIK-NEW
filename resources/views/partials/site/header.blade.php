@php
    // Ordre du menu demandé par Pratik.
    $nav = [
        ['label' => 'Accueil', 'route' => 'home', 'match' => ['/']],
        ['label' => 'Annuaire', 'route' => 'annuaire.index', 'match' => ['annuaire*', 'details/*', 'recherche*']],
        ['label' => 'Papiers administratifs', 'route' => 'papiers.index', 'match' => ['papier-administratif*']],
        ['label' => 'News', 'route' => 'news.index', 'match' => ['news*', 'archives-news*']],
        ['label' => 'Immobilier', 'route' => 'immo.home', 'match' => ['immobilier*'], 'externe' => true],
        ['label' => 'Pharmacies de garde', 'route' => 'pharmacies.index', 'match' => ['pharmacies-de-garde*']],
        ['label' => 'Horaires des vols', 'route' => 'vols.index', 'match' => ['horaires-des-vols*', 'Horaires-Avions*']],
    ];
    $surAccueil = request()->routeIs('home');
@endphp
<header x-data="{ open: false, cherche: false }" @keydown.escape.window="cherche = false; open = false"
        class="sticky top-0 z-40 border-b border-line bg-white/95 backdrop-blur supports-[backdrop-filter]:bg-white/90">
    {{-- Bandeau utilitaire --}}
    <div class="hidden bg-ink text-[13px] text-white/75 md:block">
        <div class="container-page flex h-9 items-center justify-between gap-6">
            <p class="first-letter:uppercase">{{ now()->locale('fr')->isoFormat('dddd D MMMM YYYY') }}</p>
            <div class="flex items-center gap-5">
                @if ($periodeGarde ?? null)
                    <a href="{{ route('pharmacies.index') }}" class="inline-flex items-center gap-1.5 hover:text-white">
                        <span class="size-1.5 rounded-full bg-emerald-400"></span>
                        Gardes {{ $periodeGarde->libelle }}
                    </a>
                @endif
                <a href="{{ tel_link(config('pratik.contact.phone_raw')) }}" class="inline-flex items-center gap-1.5 hover:text-white">
                    <x-icon name="phone" class="size-3.5" /> {{ config('pratik.contact.phone') }}
                </a>
                @auth
                    <a href="{{ auth()->user()->estAdmin() ? route('admin.dashboard') : (auth()->user()->estPro() ? route('immo.pro.dashboard') : route('compte')) }}" class="inline-flex items-center gap-1.5 font-semibold text-white hover:text-amber">
                        <x-icon name="user" class="size-3.5" /> {{ \Illuminate\Support\Str::words(auth()->user()->name, 2, '') }}
                    </a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 font-semibold text-white hover:text-amber"><x-icon name="user" class="size-3.5" /> Se connecter</a>
                @endauth
            </div>
        </div>
    </div>

    <div class="container-page flex h-[68px] items-center gap-6">
        <a href="{{ route('home') }}" class="shrink-0" aria-label="Pratik, accueil">
            <img src="{{ asset('brand/pratik.png') }}" alt="Pratik" class="h-9 w-auto" width="94" height="36">
        </a>

        <nav class="hidden h-full flex-1 items-stretch justify-center xl:flex" aria-label="Navigation principale">
            @foreach ($nav as $item)
                @php $actif = request()->is(...$item['match']); @endphp
                <a href="{{ route($item['route']) }}" @if ($actif) aria-current="page" @endif @if ($item['externe'] ?? false) target="_blank" rel="noopener" @endif @class([
                    'relative flex items-center gap-1 px-2.5 text-[13.5px] font-semibold whitespace-nowrap transition-colors',
                    'text-ink after:absolute after:inset-x-2.5 after:bottom-0 after:h-[3px] after:rounded-t-full after:bg-amber' => $actif,
                    'text-roof-deep hover:text-ink' => ! $actif && ($item['externe'] ?? false),
                    'text-ink/60 hover:text-ink' => ! $actif && ! ($item['externe'] ?? false),
                ])>{{ $item['label'] }}@if ($item['externe'] ?? false)<x-icon name="external" class="size-3" />@endif</a>
            @endforeach
        </nav>

        <div class="ml-auto hidden items-center gap-2 xl:flex">
            @unless ($surAccueil)
                <button type="button" class="grid size-10 place-items-center rounded-lg text-ink/70 hover:bg-sand hover:text-ink" @click="cherche = !cherche; $nextTick(() => cherche && document.getElementById('q-entete').focus())" :aria-expanded="cherche" aria-label="Rechercher une entreprise">
                    <x-icon name="search" class="size-5" />
                </button>
            @endunless
            <a href="{{ route('souscription') }}" class="btn-amber">Inscrire mon entreprise</a>
        </div>

        <div class="ml-auto flex items-center gap-1 xl:hidden">
            <a href="{{ route('annuaire.index') }}#recherche" class="grid size-10 place-items-center rounded-lg text-ink/80" aria-label="Rechercher une entreprise"><x-icon name="search" class="size-5" /></a>
            <button type="button" class="grid size-10 place-items-center rounded-lg" @click="open = !open" :aria-expanded="open" aria-label="Menu">
                <x-icon name="menu" x-show="!open" />
                <x-icon name="x" x-show="open" x-cloak />
            </button>
        </div>
    </div>

    {{-- Recherche rapide (ordinateur) --}}
    @unless ($surAccueil)
        <div x-show="cherche" x-cloak x-transition.opacity @click.outside="cherche = false" class="absolute inset-x-0 top-full hidden border-b border-line bg-white shadow-[var(--shadow-lift)] xl:block">
            <form action="{{ route('recherche') }}" method="GET" role="search" x-data="suggestions(@js(route('annuaire.suggestions')))" class="container-page relative flex items-center gap-3 py-4">
                <x-icon name="search" class="size-5 text-muted" />
                <label for="q-entete" class="sr-only">Rechercher une entreprise</label>
                <input id="q-entete" x-ref="champ" name="q" type="search" required minlength="2" placeholder="Une entreprise, un métier, un sigle…" class="flex-1 border-0 bg-transparent py-2 text-lg focus:ring-0" autocomplete="off" role="combobox" aria-autocomplete="list" :aria-expanded="ouvert" aria-controls="propositions-entete" :aria-activedescendant="actif >= 0 ? 'propositions-entete-' + actif : null"
                   @input="saisir()" @focus="rouvrir()" @keydown.down.prevent="descendre()" @keydown.up.prevent="monter()" @keydown.enter="valider($event)" @keydown.escape="fermer()">
                <button class="btn-amber">Rechercher</button>
                <div class="absolute inset-x-4 top-full sm:inset-x-6 lg:inset-x-8">@include('partials.suggestions', ['liste' => 'propositions-entete'])</div>
            </form>
        </div>
    @endunless

    {{-- Menu mobile --}}
    <div x-show="open" x-collapse x-cloak class="border-t border-line bg-white xl:hidden">
        <nav class="container-page grid gap-1 py-3">
            @foreach ($nav as $item)
                <a href="{{ route($item['route']) }}" @if ($item['externe'] ?? false) target="_blank" rel="noopener" @endif @class([
                    'flex items-center justify-between rounded-lg px-3 py-2.5 font-semibold hover:bg-sand',
                    'bg-amber-wash' => request()->is(...$item['match']),
                    'text-roof-deep' => $item['externe'] ?? false,
                ])>{{ $item['label'] }}@if ($item['externe'] ?? false)<x-icon name="external" class="size-4" />@endif</a>
            @endforeach
            <div class="mt-2 grid grid-cols-2 gap-2 border-t border-line pt-3">
                @auth
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-line w-full">Se déconnecter</button></form>
                @else
                    <a href="{{ route('login') }}" class="btn-line">Se connecter</a>
                @endauth
                <a href="{{ route('souscription') }}" class="btn-amber">Inscrire mon entreprise</a>
            </div>
        </nav>
    </div>
</header>
