<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Entreprise;
use App\Models\Immobilier;
use App\Models\News;
use App\Models\PharmacieGarde;
use App\Models\Publicite;
use App\Support\Hero;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $aujourdhui = now()->toDateString();

        // Tous les blocs sont mis en cache : la page d'accueil reste rapide même avec 100 000 fiches.
        $gardesParCommune = Cache::remember('home:gardes:'.$aujourdhui, 600, fn () => PharmacieGarde::enCours($aujourdhui)
            ->join('entreprises', 'entreprises.ID', '=', 'pharmacie_garde.ENTREPRISE_ID')
            ->join('communes', 'communes.ID', '=', 'entreprises.COMMUNE_ID')
            ->groupBy('communes.ID', 'communes.DESIGNATION', 'communes.LIEN')
            ->orderBy('communes.DESIGNATION')
            ->get([
                'communes.ID',
                'communes.DESIGNATION',
                'communes.LIEN',
                DB::raw('COUNT(DISTINCT pharmacie_garde.ENTREPRISE_ID) as total'),
            ]));

        $unes = Cache::remember('home:unes:'.$aujourdhui, 900, function () use ($aujourdhui) {
            $date = News::titrologie()->where('DATE_PARUTION', '<=', $aujourdhui)->max('DATE_PARUTION');

            return News::titrologie()
                ->where('DATE_PARUTION', $date)
                ->with(['entreprise:ID,TITRE,LIEN', 'source:ID,DESIGNATION'])
                ->orderBy('TYPE_NEWS_ID')
                ->orderBy('RANG')
                ->limit(14)
                ->get(['ID', 'ENTREPRISE_ID', 'SOURCE_ID', 'TYPE_NEWS_ID', 'IMAGE', 'DATE_PARUTION', 'RANG']);
        });

        $biens = Cache::remember('home:biens', 900, fn () => Immobilier::publie()
            ->with(['entreprise:ID,TITRE,LIEN,COMMUNE_ID', 'entreprise.commune:ID,DESIGNATION', 'categorie:ID,DESIGNATION'])
            ->orderByDesc('ID')
            ->limit(4)
            ->get());

        $chiffres = Cache::remember('home:chiffres', 21600, fn () => [
            'entreprises' => Entreprise::fichesAnnuaire()->count(),
            'biens' => Immobilier::publie()->count(),
            'pharmacies' => DB::table('thematique_annuaire')->where('SOUS_CATEGORIE_ID', config('pratik.pharmacie_sous_categorie'))->distinct()->count('ENTREPRISE_ID'),
            'unes' => News::titrologie()->count(),
        ]);

        // Les entreprises les plus suivies : fiches de clients (TOP 12) avec un vrai logo, les plus consultées.
        $plusSuivies = Cache::remember('home:plus-suivies', 3600, fn () => Entreprise::query()
            ->fichesAnnuaire()
            ->where('entreprises.LIEN', '!=', '')
            ->whereHas('annuaire', fn ($q) => $q->where('VIP', 1)->where('LOGO', '!=', '')->whereRaw('LOGO NOT REGEXP ?', ['^(logo_entrprise_default|default-logo-flou[0-9]*|default)\\.']))
            ->with(['annuaire:ID,ENTREPRISE_ID,LOGO,LOGO1,CLIENT,VIP', 'commune:ID,DESIGNATION'])
            ->orderByRaw('(COALESCE(entreprises.COMPTEUR, 0) + COALESCE(entreprises.VUES_BONUS, 0)) DESC')
            ->limit(16)
            ->get(['ID', 'TITRE', 'LIEN', 'COMMUNE_ID', 'ACTIVITE', 'COMPTEUR', 'VUES_BONUS']));

        // Logos « Nos partenaires » saisis dans Admin › Publicités › Partenaires (emplacement accueil).
        $partenaires = Publicite::partenaires('accueil');

        $hero = Hero::pour('accueil', $chiffres);
        $chiffresHero = Hero::chiffres();

        return view('site.home', compact('plusSuivies', 'partenaires', 'gardesParCommune', 'unes', 'biens', 'chiffres', 'hero', 'chiffresHero'));
    }
}
