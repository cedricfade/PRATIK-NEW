<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\ApiResource;
use App\Models\Publicite;
use Illuminate\Http\JsonResponse;

/**
 * GET /api/v1/publicites — publicités du site (Admin › Publicités) en ligne aujourd'hui :
 * - fenetres : fenêtre à ouvrir à l'entrée d'un menu (page = annuaire, pharmacies, immobilier,
 *   news, papiers, vols, accueil ou « tout » ; categorie_id pour une catégorie de l'annuaire) ;
 * - colonnes : visuels de l'annuaire (categorie_id null = visuels généraux, repris par les
 *   catégories qui n'ont pas les leurs).
 * « lien » passe par /pub/{id} pour compter le clic, puis redirige vers l'annonceur.
 */
class PubliciteController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $jour = now()->toDateString();

        $pubs = collect(Publicite::catalogue())
            ->filter(fn (array $p) => ($p['debut'] === null || $p['debut'] <= $jour) && ($p['fin'] === null || $p['fin'] >= $jour))
            ->sortBy([['ordre', 'asc'], ['id', 'desc']])
            ->map(fn (array $p) => [
                'id' => $p['id'],
                'format' => $p['format'],
                'page' => $p['page'],
                'categorie_id' => $p['categorie_id'],
                'titre' => $p['titre'],
                'image_url' => ApiResource::urlAbsolue($p['image_url']),
                'lien' => Publicite::lienSuivi($p),
            ]);

        return response()->json(['data' => [
            'fenetres' => $pubs->where('format', 'fenetre')->values(),
            'colonnes' => $pubs->where('format', 'colonne')->values(),
        ]]);
    }
}
