<?php

namespace App\Support;

use App\Models\CategorieAnnuaire;
use App\Models\Commune;
use App\Models\ParametreSite;
use App\Models\SousCategorie;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Textes des pages de l'annuaire (Admin › Apparence › Annuaire).
 *
 * - Page des thématiques : titre et texte libres.
 * - Pages catégorie et sous-catégorie : gabarits où {nom} est remplacé par le nom au pluriel de la
 *   catégorie ou de la sous-catégorie (« Annuaire des {nom} de Côte d'Ivoire », voir PlurielAnnuaire). Chaque
 *   catégorie / sous-catégorie peut aussi avoir son propre titre et son propre texte.
 */
class TextesAnnuaire
{
    public const DEFAUTS = [
        'titre' => 'ANNUAIRES PRATIK avec plus de 45 000 Professionnels et Entreprises de Côte d\'Ivoire',
        'texte' => "Vous cherchez une entreprise en Côte d'Ivoire qui fournit des prestations de services ou vend des biens ?\n\n"
            ."Vous souhaitez vous faire connaître dans l’univers des Entreprises et des Professionnelles ?\n\n"
            .'L’**Annuaire Pratik** est le portail idéal pour obtenir et présenter des informations complètes sur les adresses, la localisation, les services et les domaines d’activité.',
        'categorie_titre' => 'Annuaire des {nom} de Côte d\'Ivoire',
        'categorie_texte' => 'Liste des Catégories d\'activités de Côte d\'Ivoire',
        'sous_titre' => 'Annuaire des {nom} de Côte d\'Ivoire',
        'sous_texte' => 'Retrouvez les {nom} de Côte d\'Ivoire : adresses, téléphones, plans d\'accès et horaires.',
    ];

    public const CHAMPS = ['titre', 'texte', 'categorie_titre', 'categorie_texte', 'sous_titre', 'sous_texte'];

    public static function valeur(string $champ): string
    {
        return (string) ParametreSite::valeur('annuaire.'.$champ, self::DEFAUTS[$champ]);
    }

    /** @return array{titre: string, texte: HtmlString} */
    public static function accueil(int $entreprises): array
    {
        $variables = ['{entreprises}' => number_format($entreprises, 0, ',', ' ')];

        return [
            'titre' => strtr(self::valeur('titre'), $variables),
            'texte' => self::html(strtr(self::valeur('texte'), $variables)),
        ];
    }

    public static function titreCategorie(CategorieAnnuaire $categorie): string
    {
        return self::remplir($categorie->TITRE_PAGE ?: self::valeur('categorie_titre'), self::nom($categorie));
    }

    public static function texteCategorie(CategorieAnnuaire $categorie): HtmlString
    {
        return self::html(self::remplir($categorie->DESCRIPTIF ?: self::valeur('categorie_texte'), self::nom($categorie)));
    }

    /** Avec un filtre de commune, « de Côte d'Ivoire » devient « à Cocody » (ou « à Cocody » est ajouté). */
    public static function titreSousCategorie(SousCategorie $sous, ?Commune $commune = null): string
    {
        $titre = self::remplir($sous->TITRE_PAGE ?: self::valeur('sous_titre'), self::nom($sous));

        if (! $commune) {
            return $titre;
        }

        $remplace = preg_replace('/\b(de|en)\s+C[ôo]te\s+d[\'’]Ivoire\b/iu', 'à '.$commune->DESIGNATION, $titre, 1, $fait);

        return $fait ? $remplace : $titre.' à '.$commune->DESIGNATION;
    }

    public static function texteSousCategorie(SousCategorie $sous): HtmlString
    {
        return self::html(self::remplir($sous->DESCRIPTIF ?: self::valeur('sous_texte'), self::nom($sous)));
    }

    /**
     * Nom au pluriel tel qu'il se lit dans « Annuaire des {nom} » : celui saisi dans le backoffice,
     * sinon la forme automatique (« Commissaire de Justice » → « Commissaires de Justice »).
     */
    public static function nom(CategorieAnnuaire|SousCategorie $element): string
    {
        return trim((string) $element->NOM_PLURIEL) ?: PlurielAnnuaire::de($element->DESIGNATION);
    }

    private static function remplir(string $gabarit, ?string $nom): string
    {
        return str_replace('{nom}', trim((string) $nom), $gabarit);
    }

    /** Texte saisi dans le backoffice → HTML sûr (paragraphes, **gras**, liens ; pas de HTML brut). */
    private static function html(string $texte): HtmlString
    {
        return new HtmlString(trim(Str::markdown($texte, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ])));
    }
}
