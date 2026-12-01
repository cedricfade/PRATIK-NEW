<?php

namespace App\Http\Controllers\Immobilier\Support;

use App\Models\Annuaire;
use App\Models\Immobilier;
use App\Support\Media;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Page « Immobilier de luxe » : les professionnels qui publient des biens de prestige
 * (immobilier.LUXE = 'OUI', bien validé) et la carte de tous ces biens.
 *
 * Comme pour Annonceurs, le professionnel est la société du compte qui publie
 * (immobilier.UTILISATEUR → users.entreprise_id → entreprises), avec le logo de sa fiche annuaire.
 */
class Luxe
{
    /**
     * Promoteurs mis en avant sur l'ancienne page (entreprises.ID => accroche d'origine).
     * Ils passent en tête dès qu'ils ont au moins un bien de prestige en ligne.
     */
    public const VEDETTES = [
        35042 => 'Ouvrez la porte à de nouvelles opportunités.', // Moolio
        25734 => 'Offrir des solutions innovantes et personnalisées à une clientèle diversifiée.', // SCI Dekam
        17030 => null, // Emmanuel Boah : accroche tirée de sa fiche
    ];

    public const CACHES = ['immo:luxe:annonceurs', 'immo:luxe:carte'];

    /**
     * @return list<array{entreprise_id:int, titre:string, lien:string, commune:?string, logo_url:?string, accroche:?string, total:int}>
     */
    public static function annonceurs(): array
    {
        $liste = Cache::remember('immo:luxe:annonceurs', 1800, function () {
            $lignes = DB::table('immobilier')
                ->join('users', 'users.id', '=', 'immobilier.UTILISATEUR')
                ->join('entreprises', 'entreprises.ID', '=', 'users.entreprise_id')
                ->leftJoin('communes', 'communes.ID', '=', 'entreprises.COMMUNE_ID')
                ->where('immobilier.VALIDATION', 'OUI')
                ->where('immobilier.LUXE', 'OUI')
                ->whereNotNull('entreprises.LIEN')
                ->where('entreprises.LIEN', '!=', '')
                ->groupBy('entreprises.ID', 'entreprises.TITRE', 'entreprises.LIEN', 'entreprises.ACTIVITE', 'communes.DESIGNATION')
                ->get([
                    'entreprises.ID as entreprise_id',
                    'entreprises.TITRE as titre',
                    'entreprises.LIEN as lien',
                    'entreprises.ACTIVITE as activite',
                    'communes.DESIGNATION as commune',
                    DB::raw('COUNT(DISTINCT immobilier.ID) as total'),
                ]);

            $fiches = Annuaire::whereIn('ENTREPRISE_ID', $lignes->pluck('entreprise_id'))
                ->orderBy('ID')
                ->get(['ID', 'ENTREPRISE_ID', 'LOGO', 'LOGO1', 'RESUME'])
                ->unique('ENTREPRISE_ID')
                ->keyBy('ENTREPRISE_ID');

            $rangVedette = array_flip(array_keys(self::VEDETTES));

            return $lignes
                ->map(function ($l) use ($fiches) {
                    $fiche = $fiches->get($l->entreprise_id);

                    return [
                        'entreprise_id' => (int) $l->entreprise_id,
                        'titre' => (string) $l->titre,
                        'lien' => (string) $l->lien,
                        'commune' => $l->commune ?: null,
                        'logo' => collect([$fiche?->LOGO, $fiche?->LOGO1])->first(fn ($f) => ! Annuaire::estLogoParDefaut($f)),
                        'accroche' => self::accroche((int) $l->entreprise_id, $fiche?->RESUME, $l->activite),
                        'total' => (int) $l->total,
                    ];
                })
                ->sortBy([
                    fn ($a, $b) => ($rangVedette[$a['entreprise_id']] ?? 99) <=> ($rangVedette[$b['entreprise_id']] ?? 99),
                    fn ($a, $b) => $b['total'] <=> $a['total'],
                    fn ($a, $b) => strcasecmp($a['titre'], $b['titre']),
                ])
                ->values()
                ->all();
        });

        return array_map(fn (array $a) => $a + ['logo_url' => $a['logo'] ? Media::url('logos', $a['logo']) : null], $liste);
    }

    /**
     * Repères de TOUS les biens de prestige géolocalisés (pas seulement ceux de la page affichée).
     *
     * @return list<array<string, mixed>>
     */
    public static function marqueurs(): array
    {
        return Cache::remember('immo:luxe:carte', 1800, fn () => RechercheBiens::marqueurs(
            Immobilier::publie()
                ->luxe()
                ->whereNotNull('LATITUDE')->where('LATITUDE', '!=', '')
                ->whereNotNull('LONGITUDE')->where('LONGITUDE', '!=', '')
                ->with('entreprise:ID,TITRE,LIEN')
                ->orderByDesc('ID')
                ->limit(500)
                ->get(['ID', 'ENTREPRISE_ID', 'LATITUDE', 'LONGITUDE', 'PRIX', 'PERIODE', 'TYPE_IMMOBILIER_ID', 'ILLUSTATION'])
        ));
    }

    public static function oublier(): void
    {
        foreach (self::CACHES as $cle) {
            Cache::forget($cle);
        }
    }

    /**
     * Une ligne de présentation : l'accroche de l'ancienne page, sinon la première phrase du
     * résumé de la fiche annuaire, sinon la première activité un peu parlante (« Agence
     * immobilière », pas juste « Immobilier »), sinon rien.
     */
    private static function accroche(int $entrepriseId, ?string $resume, ?string $activite): ?string
    {
        if (self::VEDETTES[$entrepriseId] ?? null) {
            return self::VEDETTES[$entrepriseId];
        }

        $texte = Str::squish(html_entity_decode(strip_tags((string) $resume), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if ($texte === '') {
            $texte = (string) collect(preg_split('/\s*[,;]\s*/u', trim((string) $activite)))
                ->first(fn ($a) => mb_strlen($a) > 3 && ! preg_match('/^(immobiliers?|service immobilier)$/iu', $a));
            $texte = mb_strtolower($texte);
        }

        if ($texte === '') {
            return null;
        }

        // Première phrase seulement ; un texte tout en majuscules est remis en minuscules.
        $texte = preg_split('/(?<=[.!?])\s+/u', $texte)[0];
        if (mb_strtoupper($texte) === $texte) {
            $texte = mb_strtolower($texte);
        }

        return Str::limit(Str::ucfirst($texte), 110);
    }
}
