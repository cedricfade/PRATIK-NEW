<?php

namespace App\Support;

use App\Models\Annuaire;
use App\Models\ThematiqueAnnuaire;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * TOP 12 d'une rubrique de l'annuaire : les fiches VIP de la rubrique, les places attribuées
 * dans l'admin (RANG_TOP12 : 1 = première place) d'abord, puis les autres VIP, dans un ordre
 * tiré au hasard à chaque affichage.
 */
class Top12
{
    public const PLACES = 12;

    /** Clé de cache du tirage ; elle change dès qu'un rang ou un VIP de la rubrique est modifié. */
    public static function cle(int $sousCategorieId, int $communeId = 0): string
    {
        return "annuaire:top12:{$sousCategorieId}:{$communeId}:v".self::version($sousCategorieId);
    }

    /** Le prochain affichage des rubriques données refait le classement. */
    public static function rafraichir(int ...$sousCategorieIds): void
    {
        foreach (array_unique($sousCategorieIds) as $id) {
            Cache::forever("annuaire:top12:version:{$id}", self::version($id) + 1);
        }
    }

    /** Rang de l'entreprise dans la rubrique (colonne « rang_top12 », vide si non attribué). */
    public static function rang(int $sousCategorieId): QueryBuilder
    {
        return ThematiqueAnnuaire::query()->toBase()
            ->selectRaw('MIN(thematique_annuaire.RANG_TOP12)')
            ->whereColumn('thematique_annuaire.ENTREPRISE_ID', 'entreprises.ID')
            ->where('thematique_annuaire.SOUS_CATEGORIE_ID', $sousCategorieId);
    }

    /** Restreint une requête d'entreprises au TOP 12 de la rubrique, dans l'ordre d'affichage. */
    public static function appliquer(Builder $query, int $sousCategorieId): Builder
    {
        return $query
            ->selectSub(self::rang($sousCategorieId), 'rang_top12')
            ->whereIn('entreprises.ID', ThematiqueAnnuaire::select('ENTREPRISE_ID')->where('SOUS_CATEGORIE_ID', $sousCategorieId))
            ->whereIn('entreprises.ID', Annuaire::select('ENTREPRISE_ID')->where('VIP', 1))
            ->orderByRaw('rang_top12 IS NULL')
            ->orderBy('rang_top12')
            ->inRandomOrder()
            ->limit(self::PLACES);
    }

    /**
     * Ordre d'affichage : les places attribuées dans l'admin, dans l'ordre, puis les autres
     * mélangées (à appeler à chaque affichage, la sélection elle-même restant en cache).
     */
    public static function ordonner(Collection $top12): Collection
    {
        [$placees, $auHasard] = $top12->partition(fn ($e) => $e->rang_top12 !== null);

        return $placees->sortBy('rang_top12')->concat($auHasard->shuffle())->values();
    }

    private static function version(int $sousCategorieId): int
    {
        return (int) Cache::get("annuaire:top12:version:{$sousCategorieId}", 0);
    }
}
