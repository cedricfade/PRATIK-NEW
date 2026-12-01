<?php

namespace App\Http\Resources\Api;

use App\Support\PagesLegales;
use Illuminate\Http\Request;

/**
 * Page légale en texte brut (sans HTML), tirée de App\Support\PagesLegales comme la page du site.
 *
 * Par section : « paragraphes » (tous, dans l'ordre) et « liste » (les puces). Une section peut
 * avoir un paragraphe après sa liste (« Partage des données ») : « blocs » donne l'ordre exact.
 *
 * @property array $resource PagesLegales::page()
 */
class PageLegaleResource extends ApiResource
{
    public function toArray(Request $request): array
    {
        $page = $this->resource;

        return [
            'slug' => $page['slug'],
            'titre' => $page['titre'],
            'mis_a_jour' => self::date($page['mis_a_jour']),
            'en_vigueur' => self::date($page['en_vigueur']),
            'introduction' => self::texte(PagesLegales::texte($page['introduction'])),
            'sections' => collect($page['sections'])->map(function (array $section, int $i) {
                $blocs = collect($section['blocs'])->map(fn ($bloc) => is_array($bloc)
                    ? ['type' => 'liste', 'elements' => array_map(PagesLegales::texte(...), $bloc)]
                    : ['type' => 'paragraphe', 'texte' => PagesLegales::texte($bloc)]);

                return [
                    'titre' => ($i + 1).'. '.$section['titre'],
                    'paragraphes' => $blocs->where('type', 'paragraphe')->pluck('texte')->values()->all(),
                    'liste' => $blocs->where('type', 'liste')->pluck('elements')->flatten()->values()->all(),
                    'blocs' => $blocs->values()->all(),
                ];
            })->values()->all(),
            'url_web' => route(PagesLegales::ROUTES[$page['slug']]),
        ];
    }
}
