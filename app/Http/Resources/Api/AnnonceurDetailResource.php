<?php

namespace App\Http\Resources\Api;

use App\Models\User;
use App\Services\HtmlPropre;
use Illuminate\Http\Request;

/**
 * Page d'un annonceur immobilier : les champs de la liste (AnnonceurResource) + présentation,
 * coordonnées et nombre d'annonces publiées. Le compte porte les compteurs calculés par
 * Annonceurs::compteurs() (nombre_biens, nombre_ventes, nombre_locations, nombre_luxe, categorie_annonceur).
 *
 * @mixin User
 */
class AnnonceurDetailResource extends AnnonceurResource
{
    /** Catégorie d'annonceur (Annonceurs::CATEGORIES) => [type, libellé] renvoyés à l'application. */
    public const TYPES = [
        'agences' => ['agence', 'Agence immobilière'],
        'promoteurs' => ['promoteur', 'Promoteur immobilier'],
        'amenageurs' => ['amenageur', 'Aménageur foncier'],
    ];

    public function toArray(Request $request): array
    {
        $fiche = $this->entreprise;
        $annuaire = $fiche?->annuaire;
        [$type, $libelle] = self::TYPES[$this->categorie_annonceur ?? ''] ?? [null, null];

        return parent::toArray($request) + [
            'type' => $type,
            'type_libelle' => $libelle,
            'description' => self::texte(HtmlPropre::texteMultiligne($annuaire?->DESCRIPTION ?: $annuaire?->RESUME)),
            'adresse' => self::texte($annuaire?->ADRESSE),
            'whatsapp' => self::texte($annuaire?->WHATSAPP),
            'site' => $annuaire?->site_url,
            'nombre_ventes' => (int) $this->nombre_ventes,
            'nombre_locations' => (int) $this->nombre_locations,
            'nombre_luxe' => (int) $this->nombre_luxe,
            'url_web' => $fiche?->LIEN ? route('immo.annonceur', $fiche->LIEN) : null,
        ];
    }
}
