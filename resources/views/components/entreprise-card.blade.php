{{-- Carte d'une entreprise de l'annuaire. « ligne » : version liste, avec les boutons Appeler / Voir à droite. --}}
@props(['entreprise', 'showPhone' => true, 'ligne' => false])
@php
    $a = $entreprise->annuaire;
    $tel = $a?->telephones[0] ?? null;
    $fiche = route('annuaire.fiche', $entreprise->LIEN);
@endphp
<article {{ $attributes->class([
    'group relative flex gap-4 rounded-2xl border bg-white p-4 transition hover:border-ink/25 hover:shadow-[var(--shadow-lift)]',
    'border-amber/60' => $a?->est_client,
    'border-line' => ! $a?->est_client,
    'sm:items-center sm:p-5' => $ligne,
]) }}>
    <x-logo-tile :src="$a?->logo_url" :name="$entreprise->TITRE" :size="$ligne ? 'size-14 sm:size-16' : 'size-14'" />
    <div class="min-w-0 flex-1">
        <div class="flex items-start justify-between gap-2">
            <h3 class="text-[15px] leading-snug font-bold text-ink sm:text-base">
                <a href="{{ $fiche }}" class="after:absolute after:inset-0">{{ $entreprise->TITRE }}</a>
            </h3>
            @if ($a?->est_client)
                <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-amber px-2 py-0.5 text-[10px] font-extrabold tracking-wide whitespace-nowrap text-ink" title="Entreprise partenaire de Pratik"><x-icon name="crown" class="size-3" /> TOP 12</span>
            @endif
        </div>
        @if ($entreprise->ACTIVITE)
            <p class="mt-0.5 line-clamp-1 text-sm text-muted">{{ trim($entreprise->ACTIVITE, ' ,') }}</p>
        @endif
        <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-[13px] font-medium text-ink/65">
            @if ($entreprise->commune)
                <span class="inline-flex items-center gap-1"><x-icon name="map-pin" class="size-3.5" /> {{ $entreprise->commune->DESIGNATION }}</span>
            @endif
            @if ($showPhone && $tel)
                <a href="{{ tel_link($tel) }}" @class(['relative z-10 inline-flex items-center gap-1 hover:text-ink', 'sm:hidden' => $ligne])><x-icon name="phone" class="size-3.5" /> {{ $tel }}</a>
            @endif
        </div>
    </div>
    @if ($ligne)
        <div class="relative z-10 hidden shrink-0 items-center gap-2 sm:flex">
            @if ($showPhone && $tel)
                <a href="{{ tel_link($tel) }}" class="btn-line btn-sm"><x-icon name="phone" class="size-3.5" /> {{ $tel }}</a>
            @endif
            <a href="{{ $fiche }}" class="grid size-9 place-items-center rounded-full bg-sand text-ink transition group-hover:bg-amber" aria-label="Voir la fiche de {{ $entreprise->TITRE }}"><x-icon name="arrow-right" class="size-4" /></a>
        </div>
    @endif
</article>
