{{--
    Envoi de photos pour la galerie d'une entreprise : glisser-déposer, aperçus,
    retrait d'une photo avant l'envoi. Les fichiers retenus sont remis dans le champ
    « {nom}[] » (DataTransfer) : le formulaire qui contient ce bloc les envoie.

    @include('admin.entreprises._galerie-upload', ['nom' => 'galerie', 'creation' => true])
    @include('admin.entreprises._galerie-upload', ['nom' => 'photos', 'bouton' => 'Envoyer les photos'])
--}}
@php
    $creation ??= false;
    $bouton ??= null;
    $champ = 'galerie-upload-'.$nom;

    // Limites du serveur : PHP ignore les fichiers au-delà de max_file_uploads (à la création,
    // le logo en fait partie) et rejette tout l'envoi au-delà de post_max_size.
    $octets = static function ($valeur): int {
        $valeur = trim((string) $valeur);

        return (int) $valeur * match (strtolower(substr($valeur, -1))) {
            'g' => 1024 ** 3, 'm' => 1024 ** 2, 'k' => 1024, default => 1,
        };
    };
    $maxFichiers = max(1, min(\App\Http\Requests\Admin\EntrepriseRequest::MAX_PHOTOS, ((int) ini_get('max_file_uploads') ?: 20) - ($creation ? 1 : 0)));
    $postMax = $octets(ini_get('post_max_size'));
    $budget = $postMax > 0 ? max(6 * 1048576, $postMax - ($creation ? 5 : 1) * 1048576) : 0;
    $perdues = $creation ? (int) old($nom.'_compte') : 0;
@endphp

<div x-data="galerieUpload({ max: {{ $maxFichiers }}, maxOctets: {{ 6 * 1048576 }}, budget: {{ $budget }} })" class="space-y-4">
    @if ($creation)
        <input type="hidden" name="{{ $nom }}_compte" :value="fichiers.length" value="0">
    @endif

    @if ($perdues > 0)
        <p class="rounded-lg border border-amber/50 bg-amber-wash px-3 py-2 text-sm text-amber-deep">
            Le formulaire contenait une erreur : les {{ $perdues }} photo(s) choisie(s) n'ont pas été gardées par le navigateur. Sélectionnez-les à nouveau.
        </p>
    @endif

    <div class="rounded-lg border-2 border-dashed transition focus-within:border-ink focus-within:ring-2 focus-within:ring-amber/40"
         :class="survol ? 'border-amber bg-amber-wash' : 'border-line bg-paper hover:border-ink/30'"
         @dragenter.prevent="survol = true"
         @dragover.prevent="survol = true; $event.dataTransfer.dropEffect = 'copy'"
         @dragleave="if (! $el.contains($event.relatedTarget)) survol = false"
         @drop.prevent="survol = false; ajouter($event.dataTransfer.files)">
        <input type="file" id="{{ $champ }}" name="{{ $nom }}[]" multiple class="sr-only" x-ref="input"
               accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
               aria-describedby="{{ $champ }}-aide {{ $champ }}-etat"
               @change="ajouter($event.target.files)">
        <label for="{{ $champ }}" class="flex cursor-pointer flex-col items-center gap-2 px-4 pt-7 pb-2 text-center">
            <span class="grid size-11 place-items-center rounded-full border border-line bg-white text-ink"><x-icon name="upload" class="size-5" /></span>
            <span class="text-sm font-semibold text-ink">
                <span x-text="survol ? 'Déposez les photos ici' : 'Glissez vos photos ici'">Choisissez des photos</span>
                <span class="font-normal text-muted">ou</span>
                <span class="underline decoration-amber decoration-2 underline-offset-4">parcourez vos fichiers</span>
            </span>
        </label>
        <p id="{{ $champ }}-aide" class="px-4 pb-6 text-center text-xs text-muted">JPG, PNG ou WebP · 6 Mo max par photo · {{ $maxFichiers }} photos max par envoi</p>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <p id="{{ $champ }}-etat" class="text-sm" :class="fichiers.length ? 'font-medium text-ink' : 'text-muted'" aria-live="polite" x-text="etat"></p>
        <div class="flex items-center gap-2">
            <button type="button" x-show="fichiers.length > 1" x-cloak @click="toutRetirer()" class="btn-ghost btn-sm">Tout retirer</button>
            @if ($bouton)
                <button type="submit" class="btn-ink" :disabled="! fichiers.length || envoi">
                    <x-icon name="upload" class="size-4" /> <span x-text="envoi ? 'Envoi en cours…' : @js($bouton)">{{ $bouton }}</span>
                </button>
            @endif
        </div>
    </div>

    <div aria-live="polite">
        <ul x-show="erreurs.length" x-cloak class="space-y-1 rounded-lg border border-danger/30 bg-red-50 px-3 py-2 text-sm text-danger">
            <template x-for="erreur in erreurs"><li x-text="erreur"></li></template>
        </ul>
    </div>

    <ul x-show="fichiers.length" x-cloak class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6" aria-label="Photos sélectionnées">
        <template x-for="(fichier, i) in fichiers" :key="fichier.id">
            <li class="relative overflow-hidden rounded-lg border border-line bg-white">
                <img :src="fichier.url" alt="" class="aspect-square w-full bg-sand object-cover">
                <p class="flex items-center justify-between gap-2 border-t border-line px-2 py-1 text-[11px] leading-tight">
                    <span class="truncate" x-text="fichier.nom" :title="fichier.nom"></span>
                    <span class="shrink-0 text-muted" x-text="fichier.taille"></span>
                </p>
                <button type="button" data-retirer @click="retirer(i)" :aria-label="'Retirer ' + fichier.nom" title="Retirer cette photo"
                        class="absolute top-1.5 right-1.5 grid size-7 place-items-center rounded-full border border-line bg-white/95 text-ink shadow-sm hover:text-danger focus-visible:outline-2 focus-visible:outline-amber">
                    <x-icon name="x" class="size-4" />
                </button>
            </li>
        </template>
    </ul>
</div>

@once
    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                const TYPES = ['image/jpeg', 'image/png', 'image/webp'];
                const EXTENSIONS = /\.(jpe?g|png|webp)$/i;
                const mo = (octets) =>
                    octets < 1048576
                        ? Math.max(1, Math.round(octets / 1024)) + ' Ko'
                        : (octets / 1048576).toLocaleString('fr-FR', { maximumFractionDigits: 1 }) + ' Mo';

                Alpine.data('galerieUpload', ({ max, maxOctets, budget }) => {
                    // Les objets File restent hors de l'état réactif : DataTransfer n'accepte pas les proxys d'Alpine.
                    const bruts = new Map();
                    let suivant = 0;

                    return {
                        fichiers: [],
                        erreurs: [],
                        survol: false,
                        envoi: false,

                        init() {
                            this.$el.closest('form')?.addEventListener('submit', () => (this.envoi = true));
                            window.addEventListener('pageshow', () => (this.envoi = false));
                        },

                        destroy() {
                            this.fichiers.forEach((f) => URL.revokeObjectURL(f.url));
                        },

                        get total() {
                            return this.fichiers.reduce((somme, f) => somme + f.octets, 0);
                        },

                        get etat() {
                            const n = this.fichiers.length;
                            if (!n) return 'Aucune photo sélectionnée.';

                            return `${n} photo${n > 1 ? 's' : ''} sélectionnée${n > 1 ? 's' : ''} (${mo(this.total)}) — ${max} maximum.`;
                        },

                        ajouter(liste) {
                            this.erreurs = [];

                            for (const fichier of Array.from(liste || [])) {
                                const nom = fichier.name;

                                if (!TYPES.includes(fichier.type) && !EXTENSIONS.test(nom)) {
                                    this.erreurs.push(`« ${nom} » n'a pas été ajoutée : seuls les formats JPG, PNG et WebP sont acceptés.`);
                                } else if (fichier.size > maxOctets) {
                                    this.erreurs.push(`« ${nom} » n'a pas été ajoutée : elle pèse ${mo(fichier.size)}, le maximum est ${mo(maxOctets)}.`);
                                } else if ([...bruts.values()].some((f) => f.name === nom && f.size === fichier.size && f.lastModified === fichier.lastModified)) {
                                    this.erreurs.push(`« ${nom} » est déjà dans la sélection.`);
                                } else if (this.fichiers.length >= max) {
                                    this.erreurs.push(`« ${nom} » n'a pas été ajoutée : ${max} photos maximum par envoi. Vous pourrez ajouter les autres ensuite.`);
                                } else if (budget && this.total + fichier.size > budget) {
                                    this.erreurs.push(`« ${nom} » n'a pas été ajoutée : l'ensemble dépasserait ${mo(budget)}, la limite d'un envoi. Vous pourrez l'ajouter ensuite.`);
                                } else {
                                    const id = ++suivant;
                                    bruts.set(id, fichier);
                                    this.fichiers.push({ id, nom, octets: fichier.size, taille: mo(fichier.size), url: URL.createObjectURL(fichier) });
                                }
                            }

                            this.synchroniser();
                        },

                        retirer(i) {
                            const [fichier] = this.fichiers.splice(i, 1);
                            URL.revokeObjectURL(fichier.url);
                            bruts.delete(fichier.id);
                            this.erreurs = [];
                            this.synchroniser();

                            // Le focus passe à la photo suivante (ou au champ) plutôt que de se perdre.
                            this.$nextTick(() => {
                                const boutons = this.$root.querySelectorAll('[data-retirer]');
                                (boutons[i] || boutons[i - 1] || this.$refs.input).focus();
                            });
                        },

                        toutRetirer() {
                            this.fichiers.forEach((f) => URL.revokeObjectURL(f.url));
                            this.fichiers = [];
                            bruts.clear();
                            this.erreurs = [];
                            this.synchroniser();
                            this.$refs.input.focus();
                        },

                        synchroniser() {
                            try {
                                const transfert = new DataTransfer();
                                this.fichiers.forEach((f) => transfert.items.add(bruts.get(f.id)));
                                this.$refs.input.files = transfert.files;
                            } catch (e) {
                                /* navigateur trop ancien : la dernière sélection native est envoyée telle quelle */
                            }
                            this.$dispatch('galerie-change', this.fichiers.length);
                        },
                    };
                });
            });
        </script>
    @endpush
@endonce
