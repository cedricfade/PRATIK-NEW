{{--
    Éditeur de texte riche (TipTap) du backoffice.
    <x-admin.editeur name="description" :value="$texte" label="Description" aide="…" placeholder="…" />

    Le HTML produit est écrit dans la zone de texte « name » (masquée une fois l'éditeur
    prêt) : validation, old() et envoi du formulaire fonctionnent comme avec un textarea.
    Sans JavaScript, la zone de texte reste visible et utilisable.
--}}
@props(['name', 'value' => null, 'label' => null, 'aide' => null, 'placeholder' => null, 'rows' => 10])

@php
    $id = 'editeur-'.\Illuminate\Support\Str::slug($name);
    // Tracés inspirés de Lucide (licence ISC), comme <x-icon>.
    $icones = [
        'gras' => '<path d="M6 12h9a4 4 0 0 1 0 8H7a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h7a4 4 0 0 1 0 8"/>',
        'italique' => '<path d="M19 4h-9M14 20H5M15 4 9 20"/>',
        'souligne' => '<path d="M6 4v6a6 6 0 0 0 12 0V4M4 20h16"/>',
        'titre' => '<path d="M4 12h8M4 18V6M12 18V6M21 18h-4c0-4 4-3 4-6 0-1.5-2-2.5-4-1"/>',
        'sous-titre' => '<path d="M4 12h8M4 18V6M12 18V6M17.5 10.5c1.7-1 3.5 0 3.5 1.5a2 2 0 0 1-2 2M17 17.5c2 1.5 4 .3 4-1.5a2 2 0 0 0-2-2"/>',
        'puces' => '<path d="M3 6h.01M3 12h.01M3 18h.01M8 6h13M8 12h13M8 18h13"/>',
        'numeros' => '<path d="M10 6h11M10 12h11M10 18h11M4 6h1v4M4 10h2M6 18H4c0-1 2-2 2-3s-1-1.5-2-1"/>',
        'lien' => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
        'effacer' => '<path d="M4 7V4h16v3M5 20h6M13 4 8 20M15 15l5 5M20 15l-5 5"/>',
        'annuler' => '<path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/>',
        'retablir' => '<path d="m15 14 5-5-5-5"/><path d="M20 9H9.5a5.5 5.5 0 0 0 0 11H13"/>',
    ];
    // [commande, libellé, raccourci (Mod = Ctrl, ou ⌘ sur Mac), bouton à bascule ?]
    $groupes = [
        [['gras', 'Gras', 'Mod+B', true], ['italique', 'Italique', 'Mod+I', true], ['souligne', 'Souligné', 'Mod+U', true]],
        [['titre', 'Titre', 'Mod+Alt+2', true], ['sous-titre', 'Sous-titre', 'Mod+Alt+3', true]],
        [['puces', 'Liste à puces', 'Mod+Shift+8', true], ['numeros', 'Liste numérotée', 'Mod+Shift+7', true]],
        [['lien', 'Lien', 'Mod+K', true], ['effacer', 'Effacer la mise en forme', null, false]],
        [['annuler', 'Annuler', 'Mod+Z', false], ['retablir', 'Rétablir', 'Mod+Shift+Z', false]],
    ];
@endphp

<div data-editeur x-ignore {{ $attributes }}>
    @if ($label)
        <label id="{{ $id }}-label" for="{{ $id }}" class="label">{{ $label }}</label>
    @endif

    <div class="editeur" data-editeur-cadre>
        <div class="editeur-barre" role="toolbar" aria-label="Mise en forme{{ $label ? ' : '.mb_strtolower($label) : '' }}" aria-controls="{{ $id }}-zone" data-editeur-barre hidden>
            @foreach ($groupes as $groupe)
                <div class="editeur-groupe">
                    @foreach ($groupe as [$commande, $libelle, $raccourci, $bascule])
                        <button type="button" class="editeur-bouton" data-commande="{{ $commande }}" aria-label="{{ $libelle }}"
                                title="{{ $libelle }}{{ $raccourci ? ' ('.str_replace('Mod', 'Ctrl', $raccourci).')' : '' }}"
                                @if ($raccourci) data-raccourci="{{ $raccourci }}" @endif
                                @if ($bascule) aria-pressed="false" @endif tabindex="-1">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $icones[$commande] !!}</svg>
                        </button>
                    @endforeach
                </div>
            @endforeach
        </div>

        <div id="{{ $id }}-zone" data-editeur-zone></div>

        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" class="input" data-editeur-source
                  @if ($aide) aria-describedby="{{ $id }}-aide" @endif
                  @if ($placeholder) data-placeholder="{{ $placeholder }}" @endif>{{ $value }}</textarea>
    </div>

    @if ($aide)
        <p id="{{ $id }}-aide" class="mt-1.5 text-xs text-muted">{{ $aide }}</p>
    @endif
</div>

@once
    @push('scripts')
        @vite('resources/js/editeur.js')
    @endpush
@endonce
