<?php

namespace App\Http\Controllers\Immobilier\Support;

use App\Models\Publicite;
use Illuminate\Support\Str;

/**
 * Bandeau « Nos partenaires » en bas des pages Pratik Immobilier (layouts/immo).
 *
 * - Partenaires saisis dans Admin › Publicités › Partenaires (format « partenaire ») : logo, nom,
 *   lien suivi (/pub/{id}) ouvert dans un nouvel onglet, dans l'ordre de leur position.
 * - Sans partenaire en ligne : les annonceurs immobiliers (agences, promoteurs, aménageurs) qui
 *   ont un vrai logo, les plus actifs d'abord, vers leur page annonceur.
 */
class Partenaires
{
    public const MAX_REPLI = 18;

    /**
     * @return array{repli: bool, liste: list<array{nom: string, logo: ?string, url: ?string, externe: bool}>}|null
     */
    public static function pourLaPage(): ?array
    {
        // Espace annonceur et page de connexion : pas de bandeau.
        if (request()->routeIs('immo.pro.*', 'immo.login')) {
            return null;
        }

        $configures = Publicite::partenaires('immobilier')
            ->map(fn (array $p) => [
                'nom' => $p['titre'] ?: 'Partenaire',
                'logo' => $p['image_url'],
                'url' => Publicite::lienSuivi($p),
                'externe' => true,
            ])
            ->all();

        if ($configures) {
            return ['repli' => false, 'liste' => $configures];
        }

        // L'accueil montre déjà ces logos dans sa section « Agences et promoteurs partenaires ».
        if (request()->routeIs('immo.home')) {
            return null;
        }

        $repli = collect(Annonceurs::liste('tous'))
            ->filter(fn (array $a) => $a['logo_url'])
            ->take(self::MAX_REPLI)
            ->map(fn (array $a) => [
                'nom' => Str::title(Str::lower($a['titre'])),
                'logo' => $a['logo_url'],
                'url' => route('immo.annonceur', $a['lien']),
                'externe' => false,
            ])
            ->values()
            ->all();

        return $repli ? ['repli' => true, 'liste' => $repli] : null;
    }
}
