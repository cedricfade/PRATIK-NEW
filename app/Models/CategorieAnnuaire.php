<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

#[Table(name: 'categorie_annuaires', key: 'ID', timestamps: false)]
#[Guarded(['ID'])]
class CategorieAnnuaire extends Model
{
    /** Icône de chaque catégorie (lien → nom de <x-icon>). */
    public const ICONES = [
        'activites-juridiques' => 'scale', 'commerces' => 'shopping-bag', 'communication-publicite' => 'megaphone',
        'industries' => 'factory', 'informatique' => 'laptop', 'services' => 'wrench', 'administration' => 'landmark',
        'agriculture' => 'sprout', 'batiment-construction' => 'hard-hat', 'education-formation' => 'graduation-cap',
        'transport-logistique' => 'truck', 'telecommunication' => 'radio-tower', 'loisirs' => 'ticket', 'mode-beaute' => 'scissors',
        'sante' => 'heart-pulse', 'securite' => 'shield', 'sorties' => 'utensils', 'finances-assurances' => 'banknote',
        'auto-moto' => 'car', 'immobilier' => 'home',
    ];

    public function getIconeAttribute(): string
    {
        return self::ICONES[$this->LIEN] ?? 'layers';
    }

    /**
     * Les catégories de l'annuaire avec leur nombre d'entreprises (attribut « total »),
     * pour la page Annuaire et l'accueil. Gardé 6 heures en cache.
     *
     * @return Collection<int, self>
     */
    public static function avecTotaux(): Collection
    {
        return Cache::remember('annuaire:categories', 21600, function () {
            $totaux = ThematiqueAnnuaire::query()
                ->groupBy('CATEGORIE_ID')
                ->pluck(DB::raw('COUNT(DISTINCT ENTREPRISE_ID)'), 'CATEGORIE_ID');

            return self::orderBy('DESIGNATION')
                ->get(['ID', 'DESIGNATION', 'DESCRIPTION', 'LIEN'])
                ->each(fn ($c) => $c->setAttribute('total', (int) ($totaux[$c->ID] ?? 0)));
        });
    }

    public function sousCategories(): HasMany
    {
        return $this->hasMany(SousCategorie::class, 'CATEGORIE_ID', 'ID');
    }
}
