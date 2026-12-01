<?php

namespace Tests\Feature\Site;

use Illuminate\Foundation\Testing\DatabaseTruncation;

/**
 * Propositions affichées pendant la saisie dans les barres de recherche.
 * Comme RechercheTest : l'index FULLTEXT ne voit que les données validées, d'où la troncature.
 */
class SuggestionsTest extends SiteTestCase
{
    use DatabaseTruncation;

    protected $tablesToTruncate = ['entreprises', 'annuaires', 'communes', 'sous_categorie', 'categorie_annuaires'];

    public function test_propose_rubriques_puis_entreprises_au_fil_de_la_saisie(): void
    {
        $this->rubrique('Activités juridiques', 'Notaires');
        $this->entreprise(['TITRE' => 'Cabinet Kouassi', 'ACTIVITE' => 'Notaire, actes']);
        $this->entreprise(['TITRE' => 'Notariat Plateau', 'ACTIVITE' => 'Etude notariale']);
        $this->entreprise(['TITRE' => 'Boulangerie du Plateau', 'ACTIVITE' => 'Pain']);

        $json = $this->getJson('/annuaire-suggestions?q=nota')
            ->assertOk()
            ->assertJsonPath('rubriques.0.nom', 'Notaires')
            ->assertJsonPath('rubriques.0.url', url('/annuaire/activites-juridiques/notaires'))
            ->assertJsonPath('tout', url('/annuaire-recherche?q=nota'))
            ->json();

        $titres = array_column($json['entreprises'], 'titre');
        $this->assertSame('Notariat Plateau', $titres[0], 'Un nom qui commence par la saisie passe devant');
        $this->assertContains('Cabinet Kouassi', $titres);
        $this->assertNotContains('Boulangerie du Plateau', $titres);
        $this->assertSame('NP', $json['entreprises'][0]['initiales']);
    }

    public function test_filtre_par_commune_et_saisie_trop_courte(): void
    {
        $cocody = $this->commune('Cocody');
        $yop = $this->commune('Yopougon');
        $this->entreprise(['TITRE' => 'Pharmacie Riviera', 'COMMUNE_ID' => $cocody->ID]);
        $this->entreprise(['TITRE' => 'Pharmacie Siporex', 'COMMUNE_ID' => $yop->ID]);

        $json = $this->getJson('/annuaire-suggestions?q=pharma&commune=yopougon')->assertOk()->json();
        $this->assertSame(['Pharmacie Siporex'], array_column($json['entreprises'], 'titre'));
        $this->assertSame('Yopougon', $json['entreprises'][0]['commune']);

        $this->getJson('/annuaire-suggestions?q=p')->assertOk()->assertExactJson(['rubriques' => [], 'entreprises' => [], 'tout' => null]);
    }

    public function test_les_barres_de_recherche_sont_reliees_aux_propositions(): void
    {
        $this->get('/')->assertOk()->assertSee('suggestions(', false)->assertSee('aria-controls="propositions-accueil"', false);
        $this->get('/annuaire')->assertOk()->assertSee('aria-controls="propositions-annuaire"', false);
    }
}
