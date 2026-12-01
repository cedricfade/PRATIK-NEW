{{-- Visuels publicitaires de l'annuaire (Admin › Publicités) : colonne de droite sur ordinateur,
     bandeau qui défile sur mobile (pour ne pas repousser la liste très loin). --}}
@props(['pubs'])

@if ($pubs->isNotEmpty())
    <div {{ $attributes }}>
        <p class="mb-3 text-[11px] font-bold tracking-[0.12em] text-muted uppercase">Annonces</p>
        <div class="-mx-4 flex snap-x gap-3 overflow-x-auto px-4 pb-2 sm:-mx-6 sm:px-6 lg:mx-0 lg:block lg:space-y-4 lg:overflow-visible lg:p-0">
            @foreach ($pubs as $pub)
                @php $lien = \App\Models\Publicite::lienSuivi($pub); @endphp
                <{{ $lien ? 'a' : 'div' }} @if ($lien) href="{{ $lien }}" target="_blank" rel="noopener sponsored" @endif
                    class="block w-44 shrink-0 snap-start overflow-hidden rounded-2xl border border-line bg-white transition sm:w-52 lg:w-auto {{ $lien ? 'hover:shadow-[var(--shadow-lift)]' : '' }}">
                    <img src="{{ $pub['image_url'] }}" alt="{{ $pub['titre'] ?: 'Publicité' }}" loading="lazy" class="h-auto w-full">
                </{{ $lien ? 'a' : 'div' }}>
            @endforeach
        </div>
    </div>
@endif
