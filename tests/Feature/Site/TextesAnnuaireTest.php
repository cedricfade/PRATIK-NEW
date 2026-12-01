<?php

namespace Tests\Feature\Site;

use App\Models\ParametreSite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TextesAnnuaireTest extends SiteTestCase
{
    use RefreshDatabase;

    public function test_textes_par_defaut(): void
    {
        [$c, $s] = $this->rubrique('Activités juridiques', 'Cabinets d\'Avocat');
        $s->update(['DESCRIPTIF' => 'Notre annuaire comprend une diversité de cabinets d\'avocats.']);
        $this->classer($this->entreprise(), $c, $s);
        $this->classer($this->entreprise(['TITRE' => 'Autre cabinet']), $c, $s);

        $this->get('/annuaire')->assertOk()
            ->assertSee('ANNUAIRES PRATIK avec plus de 45 000 Professionnels et Entreprises de Côte d&#039;Ivoire', false)
            ->assertSee('<strong>Annuaire Pratik</strong>', false);

        $this->get('/annuaire/activites-juridiques')->assertOk()
            ->assertSee('Annuaire des Activités juridiques de Côte d&#039;Ivoire', false)
            ->assertSee("Liste des Catégories d'activités de Côte d'Ivoire", false);

        $this->get('/annuaire/activites-juridiques/cabinets-davocat')->assertOk()
            ->assertSee('<title>Annuaire des Cabinets d&#039;Avocat de Côte d&#039;Ivoire', false)
            ->assertSee("Notre annuaire comprend une diversité de cabinets d'avocats.", false)
            ->assertSee('2 entreprises trouvées');
    }

    public function test_filtre_commune_dans_le_titre(): void
    {
        [$c, $s] = $this->rubrique('Activités juridiques', 'Cabinets d\'Avocat');
        $this->commune('Cocody');

        $this->get('/annuaire/activites-juridiques/cabinets-davocat?commune=cocody')->assertOk()
            ->assertSee('Annuaire des Cabinets d&#039;Avocat à Cocody', false);
    }

    public function test_gabarits_et_textes_propres_depuis_l_admin(): void
    {
        $admin = User::factory()->create(['role_id' => 2, 'active' => 1]);
        [$c, $s] = $this->rubrique('Santé', 'Pharmacies');

        $this->actingAs($admin)->put('/admin/apparence/annuaire', [
            'titre' => 'Annuaire Pratik : {entreprises} entreprises',
            'texte' => 'Premier paragraphe.',
            'categorie_titre' => 'Les {nom} en Côte d\'Ivoire',
            'categorie_texte' => 'Toutes les rubriques {nom}.',
            'sous_titre' => 'Annuaire des {nom} de Côte d\'Ivoire',
            'sous_texte' => '',
        ])->assertRedirect('/admin/apparence/annuaire');

        $this->get('/annuaire')->assertSee('Annuaire Pratik : 0 entreprises')->assertSee('Premier paragraphe.');
        $this->get('/annuaire/sante')->assertSee('Les Professionnels de la Santé en Côte d&#039;Ivoire', false)->assertSee('Toutes les rubriques Professionnels de la Santé.');

        // Titre et texte propres à une catégorie (Admin › Catégories) : ils remplacent le gabarit.
        $this->actingAs($admin)->put('/admin/categories/'.$c->ID, [
            'designation' => 'Santé', 'lien' => 'sante', 'titre_page' => 'Annuaire de la Santé en Côte d\'Ivoire', 'descriptif' => 'Cliniques, pharmacies et médecins.',
        ])->assertRedirect();
        $this->get('/annuaire/sante')->assertSee('Annuaire de la Santé en Côte d&#039;Ivoire', false)->assertSee('Cliniques, pharmacies et médecins.');

        // Sans texte propre, la sous-catégorie prend le texte par défaut.
        $this->get('/annuaire/sante/pharmacies')->assertSee("Retrouvez les Pharmacies de Côte d'Ivoire", false);
    }

    public function test_le_nom_est_au_pluriel_dans_annuaire_des(): void
    {
        [$c, $s] = $this->rubrique('Activités juridiques', 'Commissaire de Justice');

        $this->get('/annuaire/activites-juridiques/commissaire-de-justice')->assertOk()
            ->assertSee('<h1', false)
            ->assertSee('Annuaire des Commissaires de Justice de Côte d&#039;Ivoire', false)
            ->assertDontSee('Annuaire des Commissaire de Justice', false);

        // Le backoffice peut corriger la forme (Admin › Sous-catégories).
        $admin = User::factory()->create(['role_id' => 2, 'active' => 1]);
        $this->actingAs($admin)->put('/admin/sous-categories/'.$s->ID, [
            'categorie_id' => $c->ID, 'designation' => 'Commissaire de Justice', 'lien' => 'commissaire-de-justice',
            'nom_pluriel' => 'Commissaires de Justice et Huissiers', 'activation' => '1',
        ])->assertRedirect();
        $this->assertSame('Commissaires de Justice et Huissiers', $s->fresh()->NOM_PLURIEL);
        $this->get('/annuaire/activites-juridiques/commissaire-de-justice')
            ->assertSee('Annuaire des Commissaires de Justice et Huissiers de Côte d&#039;Ivoire', false);

        // Identique à la forme automatique : rien n'est enregistré.
        $this->actingAs($admin)->put('/admin/sous-categories/'.$s->ID, [
            'categorie_id' => $c->ID, 'designation' => 'Commissaire de Justice', 'lien' => 'commissaire-de-justice',
            'nom_pluriel' => 'Commissaires de Justice', 'activation' => '1',
        ])->assertRedirect();
        $this->assertNull($s->fresh()->NOM_PLURIEL);
    }

    public function test_le_gabarit_doit_contenir_le_nom(): void
    {
        $admin = User::factory()->create(['role_id' => 2, 'active' => 1]);

        $this->actingAs($admin)->put('/admin/apparence/annuaire', [
            'titre' => 'Annuaire', 'categorie_titre' => 'Annuaire de Côte d\'Ivoire', 'sous_titre' => 'Annuaire des {nom}',
        ])->assertSessionHasErrors('categorie_titre');

        $this->assertNull(ParametreSite::valeur('annuaire.categorie_titre'));
        $this->actingAs($admin)->get('/admin/apparence/annuaire')->assertOk()->assertSee('Textes de l&#039;annuaire', false);
    }

    public function test_le_texte_saisi_n_injecte_pas_de_html(): void
    {
        $admin = User::factory()->create(['role_id' => 2, 'active' => 1]);
        $this->rubrique('Santé', 'Pharmacies');

        $this->actingAs($admin)->put('/admin/apparence/annuaire', [
            'titre' => 'Annuaire', 'texte' => "Un mot en **gras** et <img src=x onerror=alert(1)>\n\n<script>alert(1)</script>",
            'categorie_titre' => 'Annuaire des {nom}', 'sous_titre' => 'Annuaire des {nom}',
        ])->assertRedirect();

        $this->get('/annuaire')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src=x', false)
            ->assertSee('<strong>gras</strong>', false);
    }
}
