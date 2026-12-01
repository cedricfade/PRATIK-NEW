<?php

namespace App\Models;

use App\Support\Media;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Publicité du site (Admin › Publicités), image rangée dans images/ImagesPubs :
 * - format « fenetre » : fenêtre qui s'ouvre sur un menu du site et se ferme d'un clic ;
 * - format « colonne » : visuel de la colonne de droite de l'annuaire. Sans catégorie, il
 *   s'affiche sur la page des thématiques ; avec une catégorie, sur la page de cette
 *   catégorie et sur toutes ses sous-catégories ;
 * - format « partenaire » : logo « Nos partenaires », sur l'accueil du site (page = accueil),
 *   en bas des pages Pratik Immobilier (page = immobilier) ou les deux (page = tout),
 *   dans l'ordre de sa position.
 */
#[Table(name: 'publicites')]
#[Fillable(['format', 'page', 'categorie_id', 'titre', 'image', 'lien', 'ordre', 'actif', 'debut', 'fin'])]
class Publicite extends Model
{
    public const FORMATS = [
        'fenetre' => 'Fenêtre (pop-up)',
        'colonne' => 'Visuels à droite (annuaire)',
        'partenaire' => 'Partenaires (logos)',
    ];

    /** Où s'affiche le logo d'un partenaire (colonne « page »). */
    public const PAGES_PARTENAIRES = [
        'accueil' => 'Accueil du site (« Nos partenaires »)',
        'immobilier' => 'Bas des pages Pratik Immobilier',
        'tout' => 'Les deux',
    ];

    /** Menus du site où une fenêtre peut s'ouvrir. */
    public const PAGES = [
        'tout' => 'Tous les menus',
        'accueil' => 'Accueil',
        'annuaire' => 'Annuaire',
        'pharmacies' => 'Pharmacies de garde',
        'immobilier' => 'Immobilier',
        'news' => 'News',
        'papiers' => 'Papiers administratifs',
        'vols' => 'Horaires des vols',
    ];

    private const CACHE = 'publicites:catalogue';

    protected function casts(): array
    {
        return [
            'actif' => 'boolean',
            'debut' => 'date',
            'fin' => 'date',
            'ordre' => 'integer',
            'categorie_id' => 'integer',
            'clics' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE));

        static::deleted(function (Publicite $pub) {
            Cache::forget(self::CACHE);
            self::supprimerImageSiOrpheline($pub->image);
        });

        static::updated(function (Publicite $pub) {
            if ($pub->wasChanged('image')) {
                self::supprimerImageSiOrpheline($pub->getOriginal('image'));
            }
        });
    }

    public function categorie(): BelongsTo
    {
        return $this->belongsTo(CategorieAnnuaire::class, 'categorie_id', 'ID');
    }

    public function scopeEnLigne(Builder $q): Builder
    {
        $jour = now()->toDateString();

        return $q->where('actif', true)
            ->where(fn ($w) => $w->whereNull('debut')->orWhere('debut', '<=', $jour))
            ->where(fn ($w) => $w->whereNull('fin')->orWhere('fin', '>=', $jour));
    }

    public function getImageUrlAttribute(): ?string
    {
        return Media::url('pubs', $this->image);
    }

    public function getEnLigneAttribute(): bool
    {
        $jour = now()->toDateString();

        return $this->actif
            && (! $this->debut || $this->debut->toDateString() <= $jour)
            && (! $this->fin || $this->fin->toDateString() >= $jour);
    }

    /** Où la publicité s'affiche, en clair (liste du backoffice). */
    public function getEmplacementAttribute(): string
    {
        if ($this->format === 'colonne') {
            return $this->categorie_id ? 'Catégorie « '.($this->categorie?->DESIGNATION ?? '?').' » et ses sous-catégories' : 'Page des thématiques de l\'annuaire';
        }

        if ($this->format === 'partenaire') {
            return self::PAGES_PARTENAIRES[$this->page] ?? self::PAGES_PARTENAIRES['immobilier'];
        }

        return self::PAGES[$this->page] ?? $this->page;
    }

    /**
     * Fenêtre à ouvrir sur un menu : d'abord celles de la catégorie (annuaire), puis
     * celles du menu, puis celles de « Tous les menus ». S'il y en a plusieurs au même
     * niveau, une au hasard à chaque page.
     *
     * @return array<string, mixed>|null
     */
    public static function fenetrePour(string $page, ?int $categorieId = null): ?array
    {
        $fenetres = self::duJour()->where('format', 'fenetre');

        $niveaux = [
            $categorieId && $page === 'annuaire' ? $fenetres->where('page', 'annuaire')->where('categorie_id', $categorieId) : collect(),
            $fenetres->where('page', $page)->whereNull('categorie_id'),
            $fenetres->where('page', 'tout'),
        ];

        foreach ($niveaux as $candidates) {
            if ($candidates->isNotEmpty()) {
                return $candidates->random();
            }
        }

        return null;
    }

    /**
     * Visuels de la colonne de droite. Une catégorie sans visuel propre reprend ceux de la
     * page des thématiques, pour que la colonne ne reste jamais vide.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function colonnePour(?int $categorieId = null): Collection
    {
        $visuels = self::duJour()->where('format', 'colonne');

        $propres = $categorieId ? $visuels->where('categorie_id', $categorieId) : collect();

        return ($propres->isNotEmpty() ? $propres : $visuels->whereNull('categorie_id'))
            ->sortBy([['ordre', 'asc'], ['id', 'desc']])
            ->values();
    }

    /**
     * Logos « Nos partenaires » d'un emplacement (accueil du site ou pages immobilier),
     * dans l'ordre de leur position. Un partenaire réglé sur « Les deux » est partout.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function partenaires(string $emplacement = 'immobilier'): Collection
    {
        return self::duJour()
            ->where('format', 'partenaire')
            ->whereIn('page', [$emplacement, 'tout'])
            ->sortBy([['ordre', 'asc'], ['id', 'desc']])
            ->values();
    }

    /**
     * Publicités actives en cache (tableaux simples), filtrées sur les dates du jour à la lecture.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private static function duJour(): Collection
    {
        $jour = now()->toDateString();

        return collect(self::catalogue())
            ->filter(fn (array $p) => ($p['debut'] === null || $p['debut'] <= $jour) && ($p['fin'] === null || $p['fin'] >= $jour));
    }

    /** @return list<array<string, mixed>> */
    public static function catalogue(): array
    {
        return Cache::rememberForever(self::CACHE, function () {
            if (! Schema::hasTable('publicites')) {
                return [];
            }

            return static::query()
                ->where('actif', true)
                ->get()
                ->map(fn (Publicite $p) => [
                    'id' => $p->id,
                    'format' => $p->format,
                    'page' => $p->page,
                    'categorie_id' => $p->categorie_id,
                    'titre' => $p->titre,
                    'image_url' => $p->image_url,
                    'lien' => $p->lien,
                    'ordre' => $p->ordre,
                    'debut' => $p->debut?->toDateString(),
                    'fin' => $p->fin?->toDateString(),
                ])
                ->all();
        });
    }

    /** Lien suivi (compte le clic puis redirige) : null si la publicité n'a pas de lien. */
    public static function lienSuivi(array $pub): ?string
    {
        return $pub['lien'] ? route('pub.clic', $pub['id']) : null;
    }

    private static function supprimerImageSiOrpheline(?string $image): void
    {
        if ($image && ! static::where('image', $image)->exists()) {
            Media::delete('pubs', $image);
        }
    }
}
