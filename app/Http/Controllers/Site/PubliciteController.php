<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Publicite;
use Illuminate\Http\RedirectResponse;

/** GET /pub/{id} : compte le clic sur une publicité puis envoie vers le site de l'annonceur. */
class PubliciteController extends Controller
{
    public function __invoke(Publicite $publicite): RedirectResponse
    {
        abort_unless($publicite->lien && preg_match('#^https?://#i', $publicite->lien), 404);

        // Requête directe : pas d'événement de modèle, donc le cache des publicités reste en place.
        Publicite::whereKey($publicite->id)->increment('clics');

        return redirect()->away($publicite->lien);
    }
}
