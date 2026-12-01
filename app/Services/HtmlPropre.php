<?php

namespace App\Services;

use Illuminate\Support\Str;

/**
 * Nettoie le HTML des textes (descriptions d'entreprises, news) : ne garde que la
 * mise en forme simple — celle de l'éditeur du backoffice (paragraphes, gras,
 * italique, souligné, titres, listes, liens) — et retire styles, scripts et
 * attributs. Sert aussi bien à l'affichage (nettoyer) qu'à l'enregistrement
 * (pourEnregistrement), qui appliquent les mêmes règles ; seul le niveau des
 * titres change à l'affichage.
 */
class HtmlPropre
{
    private const BALISES = '<p><br><strong><b><em><i><u><ul><ol><li><a><h2><h3><h4><blockquote>';

    /**
     * HTML prêt à afficher dans une page. Les titres descendent d'un niveau
     * (Titre h2 → h3, Sous-titre h3 → h4) pour rester sous le titre de la
     * section qui les contient (« Présentation » est un h2 sur la fiche).
     * Un texte brut (anciennes fiches) est échappé, retours à la ligne compris.
     */
    public static function nettoyer(?string $html): string
    {
        $html = (string) $html;

        if ($html === '' || ! str_contains($html, '<')) {
            return nl2br(e(trim($html)));
        }

        return self::assainir($html, decalerTitres: true);
    }

    /**
     * Valeur à enregistrer en base depuis l'éditeur du backoffice : mêmes règles
     * que l'affichage, titres gardés tels que l'éditeur les produit (pour pouvoir
     * les modifier à nouveau). Un texte brut est gardé tel quel : il reste
     * échappé à l'affichage, comme les anciennes fiches.
     */
    public static function pourEnregistrement(?string $html): ?string
    {
        $html = trim((string) $html);

        if ($html === '' || ! str_contains($html, '<')) {
            return $html === '' ? null : $html;
        }

        $html = self::assainir($html, decalerTitres: false);

        if (trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')) === '') {
            return null;
        }

        // Toutes les balises ont sauté (ex. « <span style=…>Texte</span> ») : on garde un
        // paragraphe pour que le texte reste lu comme du HTML (entités non ré-échappées).
        return str_contains($html, '<') ? $html : '<p>'.$html.'</p>';
    }

    public static function texte(?string $html, int $limite = 160): string
    {
        $html = preg_replace('#<(style|script|xml)[^>]*>.*?</\1>#is', '', (string) $html);
        // Un espace après chaque fin de bloc : « <p>Titre</p><p>Texte</p> » ne doit pas donner « TitreTexte ».
        $html = preg_replace('#<(?:br|/p|/h[1-6]|/li|/div|/blockquote)\b[^>]*>#i', '$0 ', $html);
        $texte = html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8');

        return Str::limit(trim(preg_replace('/\s+/u', ' ', $texte)), $limite);
    }

    /**
     * Texte brut sur plusieurs lignes (application mobile) : un retour à la ligne par paragraphe,
     * « • » devant les puces, ni balise, ni entité, ni ligne vide. Coupé entre deux mots.
     */
    public static function texteMultiligne(?string $html, int $limite = 1500): string
    {
        $html = preg_replace('#<(style|script|xml|head)[^>]*>.*?</\1>#is', '', (string) $html);
        $html = preg_replace('#<!--.*?-->#s', '', $html);
        $html = preg_replace('#<(?:br|/p|/h[1-6]|/li|/div|/blockquote|/tr)\b[^>]*>#i', "$0\n", $html);
        $html = preg_replace('#<li\b[^>]*>#i', '$0• ', $html);
        $texte = str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        $lignes = collect(explode("\n", $texte))
            ->map(fn ($ligne) => trim(preg_replace('/[^\S\n]+/u', ' ', $ligne)))
            ->filter(fn ($ligne) => $ligne !== '' && $ligne !== '•');

        return Str::limit($lignes->implode("\n"), $limite, '…', preserveWords: true);
    }

    private static function assainir(string $html, bool $decalerTitres): string
    {
        $html = preg_replace('#<(script|style|xml|head|iframe|object)[^>]*>.*?</\1>#is', '', $html);
        $html = preg_replace('#<!--.*?-->#s', '', $html);

        // Titres : pas de h1 dans un texte (un seul par page), et rien au-delà de h4.
        $html = preg_replace_callback('#<(/?)h([1-6])\b#i', function ($m) use ($decalerTitres) {
            $niveau = max(2, (int) $m[2]) + ($decalerTitres ? 1 : 0);

            return '<'.$m[1].'h'.min(4, $niveau);
        }, $html);

        $html = strip_tags($html, self::BALISES);

        // Supprime tous les attributs, sauf href (http, https, mailto, tel) sur les liens.
        $html = preg_replace_callback('#<(\w+)([^>]*)>#', function ($m) {
            $tag = strtolower($m[1]);

            if ($tag !== 'a') {
                return '<'.$tag.'>';
            }

            if (! preg_match('#href\s*=\s*["\']((?:https?:|mailto:|tel:)[^"\']*)["\']#i', $m[2], $h)) {
                return '<a>';
            }

            // Décodé puis ré-encodé : un texte déjà nettoyé peut repasser ici sans que « &amp; » devienne « &amp;amp; ».
            $href = e(html_entity_decode($h[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            return preg_match('#^https?:#i', $href)
                ? '<a href="'.$href.'" target="_blank" rel="noopener nofollow">'
                : '<a href="'.$href.'">';
        }, $html);

        // Espaces et sauts de ligne en tête de paragraphe (y compris « <p><strong><br>… ») :
        // on les retire en gardant les balises de mise en forme ouvertes au passage.
        $html = preg_replace_callback('#<p>(?:\s|&nbsp;|<br>|<(?:strong|b|em|i|u)>\s*<br>)+#i', function ($m) {
            preg_match_all('#<(strong|b|em|i|u)>#i', $m[0], $ouvertes);

            return '<p>'.implode('', array_map(fn ($t) => '<'.strtolower($t).'>', $ouvertes[1]));
        }, $html);

        $html = preg_replace('#<p>\s*(&nbsp;|<br>)?\s*</p>#i', '', $html);
        $html = preg_replace('#(<br>\s*){3,}#i', '<br><br>', $html);

        // L'éditeur met chaque puce dans un paragraphe (<li><p>…</p></li>) : on garde <li>…</li>.
        $html = preg_replace('#<li>\s*<p>((?:(?!</?(?:p|li|ul|ol)\b).)*)</p>(?=\s*(?:</li>|<ul>|<ol>))#is', '<li>$1', $html);

        return trim($html);
    }
}
