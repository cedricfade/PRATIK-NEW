<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/** Met en évidence, dans un texte, les mots d'une recherche (début de mot, sans tenir compte de la casse). */
class Surlignage
{
    public static function html(string $texte, string $terme): HtmlString
    {
        $mots = collect(preg_split('/[\s\-\'’]+/u', trim($terme)))
            ->map(fn ($m) => preg_replace('/[^\p{L}\p{N}]+/u', '', (string) $m))
            ->filter(fn ($m) => mb_strlen($m) >= 2)
            ->unique()
            ->sortByDesc(fn ($m) => mb_strlen($m))
            ->map(fn ($m) => preg_quote($m, '/'));

        if ($mots->isEmpty()) {
            return new HtmlString(e($texte));
        }

        // Le découpage se fait sur le texte brut : chaque morceau est échappé ensuite.
        $morceaux = preg_split('/(?<![\p{L}\p{N}])('.$mots->implode('|').')/iu', $texte, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$texte];

        return new HtmlString(collect($morceaux)
            ->map(fn ($morceau, $i) => $i % 2 ? '<mark class="rounded-sm bg-amber/45 text-inherit">'.e($morceau).'</mark>' : e($morceau))
            ->implode(''));
    }
}
