<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\PageLegaleResource;
use App\Support\PagesLegales;

/** Pages légales (conditions d'utilisation, confidentialité) : mêmes textes que sur le site. */
class PageController extends Controller
{
    public function __invoke(string $slug): PageLegaleResource
    {
        $page = PagesLegales::page($slug);

        abort_if(! $page, 404, 'Page introuvable.');

        return new PageLegaleResource($page);
    }
}
