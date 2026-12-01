<?php

namespace App\Http\Controllers\Immobilier\Support;

use App\Models\Annuaire;
use App\Models\Entreprise;
use App\Models\Immobilier;
use App\Models\User;
use App\Support\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Annonceurs immobiliers (agences, promoteurs, aménageurs fonciers),
 * calculés à partir des biens publiés — fini les listes d'ID codées en dur.
 *
 * Un annonceur = un compte users (immobilier.UTILISATEUR) rattaché à une
 * entreprise (users.entreprise_id) qui porte le nom, le lien et le logo.
 */
class Annonceurs
{
    /** Catégorie d'annonceur => TYPE_IMMOBILIER_ID concernés. */
    public const CATEGORIES = [
        'agences' => [1, 2],
        'promoteurs' => [3],
        'amenageurs' => [4],
    ];

    /**
     * @return list<array{user_id:int, entreprise_id:int, titre:string, lien:string, logo_url:?string, commune:?string, total:int}>
     */
    public static function liste(string $categorie, ?int $limite = null): array
    {
        $types = self::CATEGORIES[$categorie] ?? [1, 2, 3, 4];

        $liste = Cache::remember('immo:annonceurs:'.$categorie, 1800, function () use ($types) {
            return DB::table('immobilier')
                ->join('users', 'users.id', '=', 'immobilier.UTILISATEUR')
                ->join('entreprises', 'entreprises.ID', '=', 'users.entreprise_id')
                ->leftJoin('communes', 'communes.ID', '=', 'entreprises.COMMUNE_ID')
                ->where('immobilier.VALIDATION', 'OUI')
                ->whereIn('immobilier.TYPE_IMMOBILIER_ID', $types)
                ->whereNotNull('entreprises.LIEN')
                ->where('entreprises.LIEN', '!=', '')
                ->groupBy('users.id', 'users.entreprise_id', 'entreprises.TITRE', 'entreprises.LIEN', 'communes.DESIGNATION')
                ->orderByDesc('total')
                ->get([
                    'users.id as user_id',
                    'users.entreprise_id',
                    'entreprises.TITRE as titre',
                    'entreprises.LIEN as lien',
                    'communes.DESIGNATION as commune',
                    DB::raw('COUNT(DISTINCT immobilier.ID) as total'),
                    DB::raw('(SELECT a.LOGO FROM annuaires a WHERE a.ENTREPRISE_ID = users.entreprise_id ORDER BY a.ID LIMIT 1) as logo'),
                ])
                // Plusieurs comptes peuvent partager la même société : on regroupe par entreprise.
                ->groupBy('entreprise_id')
                ->map(function ($lignes) {
                    $premiere = $lignes->first();

                    return [
                        'user_id' => (int) $premiere->user_id,
                        'entreprise_id' => (int) $premiere->entreprise_id,
                        'titre' => (string) $premiere->titre,
                        'lien' => (string) $premiere->lien,
                        'commune' => $premiere->commune,
                        'logo' => $premiere->logo,
                        'total' => (int) $lignes->sum('total'),
                    ];
                })
                ->sortByDesc('total')
                ->values()
                ->all();
        });

        $liste = array_map(fn (array $a) => $a + ['logo_url' => self::logoUrl($a['logo'])], $liste);

        return $limite ? array_slice($liste, 0, $limite) : $liste;
    }

    /**
     * Société d'un annonceur d'après son lien (entreprises.LIEN) : une fiche rattachée à au moins
     * un compte (users.entreprise_id). Règle de la page /immobilier/annonceur/{lien}, reprise par l'API.
     *
     * @return Builder<Entreprise>
     */
    public static function entreprise(string $lien): Builder
    {
        return Entreprise::where('LIEN', $lien)
            ->whereIn('ID', User::query()->whereNotNull('entreprise_id')->select('entreprise_id'));
    }

    /**
     * Sous-requête des comptes qui publient pour l'annonceur de ce lien (immobilier.UTILISATEUR) ;
     * vide si le lien n'est pas celui d'un annonceur.
     *
     * @return Builder<User>
     */
    public static function comptes(string $lien): Builder
    {
        return User::query()->select('id')->whereIn('entreprise_id', self::entreprise($lien)->select('ID'));
    }

    /**
     * Annonces publiées par ces comptes : ventes, locations, biens de prestige, nombre par compte
     * et par catégorie d'annonceur, et la catégorie où l'annonceur publie le plus (null sans annonce).
     *
     * @param  iterable<int>  $userIds
     * @return array{ventes:int, locations:int, luxe:int, par_compte:array<int,int>, par_categorie:array<string,int>, categorie:?string}
     */
    public static function compteurs(iterable $userIds): array
    {
        $lignes = Immobilier::publie()
            ->whereIn('UTILISATEUR', collect($userIds)->all())
            ->groupBy('UTILISATEUR', 'TYPE_IMMOBILIER_ID')
            ->get(['UTILISATEUR', 'TYPE_IMMOBILIER_ID', DB::raw('COUNT(*) as total'), DB::raw("SUM(LUXE = 'OUI') as luxe")]);

        $location = (int) config('pratik.immo_types.agence_location');
        $type = fn ($l) => $l->TYPE_IMMOBILIER_ID === null ? null : (int) $l->TYPE_IMMOBILIER_ID;

        $parCategorie = array_map(
            fn (array $types) => (int) $lignes->filter(fn ($l) => in_array($type($l), $types, true))->sum('total'),
            self::CATEGORIES,
        );
        // À égalité, l'ordre de CATEGORIES l'emporte (agences, promoteurs, aménageurs).
        $categorie = max($parCategorie) > 0 ? array_search(max($parCategorie), $parCategorie, true) : null;

        return [
            'ventes' => (int) $lignes->filter(fn ($l) => $type($l) !== null && $type($l) !== $location)->sum('total'),
            'locations' => (int) $lignes->filter(fn ($l) => $type($l) === $location)->sum('total'),
            'luxe' => (int) $lignes->sum('luxe'),
            'par_compte' => $lignes->groupBy('UTILISATEUR')->map(fn ($l) => (int) $l->sum('total'))->all(),
            'par_categorie' => $parCategorie,
            'categorie' => $categorie,
        ];
    }

    public static function logoUrl(?string $logo): ?string
    {
        // Logos « par défaut » de l'ancien site (logo_entrprise_default, default-logo-flou…) : traités comme absents.
        if (Annuaire::estLogoParDefaut($logo)) {
            return null;
        }

        return Media::url('logos', trim($logo));
    }

    public static function oublier(): void
    {
        foreach (array_keys(self::CATEGORIES) as $categorie) {
            Cache::forget('immo:annonceurs:'.$categorie);
        }
        Cache::forget('immo:annonceurs:tous');
        Luxe::oublier();
    }
}
