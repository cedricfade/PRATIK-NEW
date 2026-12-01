<?php

namespace Tests\Unit;

use App\Services\HtmlPropre;
use PHPUnit\Framework\TestCase;

class HtmlPropreTest extends TestCase
{
    public function test_garde_la_mise_en_forme_de_l_editeur_et_retire_le_reste(): void
    {
        $html = '<h2>Titre</h2><h3>Sous-titre</h3><p><strong>Gras</strong>, <em>italique</em>, <u>souligné</u><br>suite</p>'
            .'<ol><li><p>Un</p></li><li><p>Deux</p><ul><li><p>Deux bis</p></li></ul></li></ol>'
            .'<p style="color:red" onmouseover="x()">Texte<script>alert(1)</script><iframe src="//pub"></iframe><img src=x onerror=alert(2)></p>'
            .'<p><a href="JavaScript:alert(3)">a</a> <a href="https://exemple.ci/?a=1&amp;b=2" target="_self" onclick="y()">b</a> '
            .'<a href="mailto:contact@exemple.ci">c</a> <a href="tel:+2250700000000">d</a></p>';

        $enregistre = HtmlPropre::pourEnregistrement($html);

        $this->assertSame(
            '<h2>Titre</h2><h3>Sous-titre</h3><p><strong>Gras</strong>, <em>italique</em>, <u>souligné</u><br>suite</p>'
            .'<ol><li>Un</li><li>Deux<ul><li>Deux bis</li></ul></li></ol>'
            .'<p>Texte</p>'
            .'<p><a>a</a> <a href="https://exemple.ci/?a=1&amp;b=2" target="_blank" rel="noopener nofollow">b</a> '
            .'<a href="mailto:contact@exemple.ci">c</a> <a href="tel:+2250700000000">d</a></p>',
            $enregistre,
        );

        // Ré-enregistrer ne change plus rien (pas de « &amp;amp; »).
        $this->assertSame($enregistre, HtmlPropre::pourEnregistrement($enregistre));
    }

    public function test_a_l_affichage_les_titres_descendent_d_un_niveau(): void
    {
        $this->assertSame('<h3>Titre</h3><h4>Sous-titre</h4><h3>Gros titre</h3>', HtmlPropre::nettoyer('<h2>Titre</h2><h3>Sous-titre</h3><h1>Gros titre</h1>'));
        $this->assertSame(HtmlPropre::nettoyer('<h2>A</h2><p>b</p>'), HtmlPropre::nettoyer(HtmlPropre::pourEnregistrement('<h2>A</h2><p>b</p>')));
    }

    public function test_texte_brut_garde_tel_quel_a_l_enregistrement_et_echappe_a_l_affichage(): void
    {
        $this->assertSame("Vente & réparation\nle samedi", HtmlPropre::pourEnregistrement("  Vente & réparation\nle samedi  "));
        $this->assertSame("Vente &amp; réparation<br />\nle samedi", HtmlPropre::nettoyer("Vente & réparation\nle samedi"));
        $this->assertNull(HtmlPropre::pourEnregistrement(''));
        $this->assertNull(HtmlPropre::pourEnregistrement('<p></p>'));
        $this->assertNull(HtmlPropre::pourEnregistrement('<p><br></p><script>x</script>'));
    }

    public function test_html_sans_balise_autorisee_reste_du_html(): void
    {
        // Sinon l'apostrophe encodée serait ré-échappée à l'affichage (traitée comme du texte brut).
        $this->assertSame('<p>L&#039;atelier</p>', HtmlPropre::pourEnregistrement('<span style="color:red">L&#039;atelier</span>'));
    }

    public function test_debut_de_paragraphe_en_gras_suivi_d_un_saut_de_ligne(): void
    {
        $this->assertSame('<p><strong>Bonjour</strong></p>', HtmlPropre::nettoyer('<p><strong><br>Bonjour</strong></p>'));
        $this->assertSame('<p>Texte</p>', HtmlPropre::nettoyer('<p>&nbsp;<br> Texte</p>'));
    }

    public function test_texte_resume_separe_les_blocs(): void
    {
        $this->assertSame('Titre Premier paragraphe Un Deux', HtmlPropre::texte('<h2>Titre</h2><p>Premier paragraphe</p><ul><li>Un</li><li>Deux</li></ul>'));
    }
}
