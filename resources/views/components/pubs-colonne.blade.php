{{-- Visuels publicitaires de la colonne de droite de l'annuaire (Admin › Publicités). --}}
@props(['pubs'])

@if ($pubs->isNotEmpty())
    <div {{ $attributes->merge(['class' => 'space-y-4']) }}>
        <p class="text-[11px] font-medium tracking-wide text-muted uppercase">Annonces</p>
        @foreach ($pubs as $pub)
            @if ($lien = \App\Models\Publicite::lienSuivi($pub))
                <a href="{{ $lien }}" target="_blank" rel="noopener sponsored" class="block overflow-hidden rounded-xl border border-line bg-white transition hover:shadow-md">
                    <img src="{{ $pub['image_url'] }}" alt="{{ $pub['titre'] ?: 'Publicité' }}" loading="lazy" class="h-auto w-full">
                </a>
            @else
                <div class="overflow-hidden rounded-xl border border-line bg-white">
                    <img src="{{ $pub['image_url'] }}" alt="{{ $pub['titre'] ?: 'Publicité' }}" loading="lazy" class="h-auto w-full">
                </div>
            @endif
        @endforeach
    </div>
@endif
