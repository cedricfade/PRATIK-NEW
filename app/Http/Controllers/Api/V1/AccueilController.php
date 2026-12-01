<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\ApiResource;
use App\Http\Resources\Api\BienResource;
use App\Http\Resources\Api\EntrepriseResource;
use App\Http\Resources\Api\UneResource;
use App\Models\Entreprise;
use App\Models\Immobilier;
use App\Models\News;
use App\Models\PubApp;
use App\Models\Publicite;
use App\Support\Hero;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * GET /api/v1/accueil — tout ce qu'il faut pour l'écran d'accueil de l'application :
 * en-têtes (image + textes réglés dans Admin › Apparence), chiffres clés,
 * pros VIP (TOP 12) avec logo et dernières annonces immobilières.
 */
class AccueilController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $chiffres = Cache::remember('api:accueil:chiffres', 21600, fn () => [
            'entreprises' => Entreprise::fichesAnnuaire()->count(),
            'biens' => Immobilier::publie()->count(),
            'ventes' => Immobilier::publie()->vente()->count(),
            'locations' => Immobilier::publie()->location()->count(),
            'pharmacies' => DB::table('thematique_annuaire')->where('SOUS_CATEGORIE_ID', config('pratik.pharmacie_sous_categorie'))->distinct()->count('ENTREPRISE_ID'),
        ]);

        $partenaires = Cache::remember('api:accueil:partenaires', 3600, fn () => Entreprise::fichesAnnuaire()
            ->whereHas('annuaire', fn ($q) => $q->where('VIP', 1)->where('LOGO', '!=', '')
                ->whereRaw('LOGO NOT REGEXP ?', ['^(logo_entrprise_default|default-logo-flou[0-9]*|default)\\.']))
            ->with(['annuaire:ID,ENTREPRISE_ID,LOGO,LOGO1,CLIENT,VIP,TEL_1,TEL_2,CEL_1,CEL_2', 'commune:ID,DESIGNATION,LIEN'])
            ->inRandomOrder()
            ->limit(12)
            ->get(['ID', 'TITRE', 'SIGLE', 'LIEN', 'ACTIVITE', 'COMMUNE_ID']));

        $biens = Cache::remember('api:accueil:biens', 900, fn () => Immobilier::publie()
            ->with(['entreprise:ID,TITRE,LIEN,COMMUNE_ID', 'entreprise.commune:ID,DESIGNATION,LIEN', 'categorie:ID,DESIGNATION', 'type:ID,DESIGNATION'])
            ->orderByDesc('ID')
            ->limit(6)
            ->get());

        // Les entreprises les plus suivies : clients avec un vrai logo, les plus consultés (comme l'accueil du site).
        $plusSuivies = Cache::remember('api:accueil:plus-suivies', 3600, fn () => Entreprise::fichesAnnuaire()
            ->where('entreprises.LIEN', '!=', '')
            ->whereHas('annuaire', fn ($q) => $q->where('VIP', 1)->where('LOGO', '!=', '')
                ->whereRaw('LOGO NOT REGEXP ?', ['^(logo_entrprise_default|default-logo-flou[0-9]*|default)\\.']))
            ->with(['annuaire:ID,ENTREPRISE_ID,LOGO,LOGO1,CLIENT,VIP,TEL_1,TEL_2,CEL_1,CEL_2', 'commune:ID,DESIGNATION,LIEN'])
            ->orderByRaw('(COALESCE(entreprises.COMPTEUR, 0) + COALESCE(entreprises.VUES_BONUS, 0)) DESC')
            ->limit(12)
            ->get(['ID', 'TITRE', 'SIGLE', 'LIEN', 'ACTIVITE', 'COMMUNE_ID', 'COMPTEUR', 'VUES_BONUS']));

        // Les unes du dernier jour publié (quotidiens d'abord).
        $unes = Cache::remember('api:accueil:unes:'.now()->toDateString(), 600, function () {
            $date = News::titrologie()->where('DATE_PARUTION', '<=', now()->toDateString())->max('DATE_PARUTION');

            return $date ? News::titrologie()
                ->where('DATE_PARUTION', $date)
                ->with(['entreprise:ID,TITRE,LIEN', 'source:ID,DESIGNATION'])
                ->orderBy('TYPE_NEWS_ID')
                ->orderBy('RANG')
                ->limit(10)
                ->get(['ID', 'ENTREPRISE_ID', 'SOURCE_ID', 'TYPE_NEWS_ID', 'IMAGE', 'DATE_PARUTION', 'NUMERO_PARUTION', 'RANG']) : collect();
        });

        $hero = fn (string $page) => collect(Hero::pour($page, $chiffres))
            ->except('voile')
            ->merge([
                'voile' => Hero::pour($page, $chiffres)['voile'],
                'image_url' => ApiResource::urlAbsolue(Hero::pour($page, $chiffres)['image_url']),
                'image_mobile_url' => ApiResource::urlAbsolue(Hero::pour($page, $chiffres)['image_mobile_url']),
            ]);

        $chiffresHero = Hero::chiffres();

        // Carrousel publicitaire de l'accueil de l'app (Admin › Apparence › Application mobile).
        $pubs = PubApp::enLigne()->get()->map(fn (PubApp $p) => [
            'id' => $p->id,
            'titre' => $p->titre,
            'image_url' => ApiResource::urlAbsolue($p->image_url),
            'lien' => $p->lien,
        ])->values();

        return response()->json(['data' => [
            'pubs' => $pubs,
            'hero' => $hero('accueil'),
            'hero_immobilier' => $hero('immobilier'),
            'chiffres' => $chiffres + [
                'afficher' => $chiffresHero['afficher'],
                'visiteurs' => $chiffresHero['visiteurs'],
                'visiteurs_libelle' => $chiffresHero['visiteurs_libelle'],
            ],
            'partenaires' => EntrepriseResource::collection($partenaires),
            'derniers_biens' => BienResource::collection($biens),
            'plus_suivies' => $plusSuivies->map(fn (Entreprise $e) => (new EntrepriseResource($e))->resolve() + ['vues' => $e->vues_affichees])->values(),
            'unes' => UneResource::collection($unes),
            // Logos « Nos partenaires » (Admin › Publicités › Partenaires, emplacement accueil) : lien suivi.
            'nos_partenaires' => Publicite::partenaires('accueil')->map(fn (array $p) => [
                'id' => $p['id'],
                'titre' => $p['titre'],
                'image_url' => ApiResource::urlAbsolue($p['image_url']),
                'lien' => Publicite::lienSuivi($p),
            ])->values(),
        ]]);
    }
}
