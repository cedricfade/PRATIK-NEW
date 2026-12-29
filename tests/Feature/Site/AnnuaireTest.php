<?php

namespace Tests\Feature\Site;

use App\Models\ContactEntreprise;
use App\Models\Entreprise;
use App\Models\PhotoAnnuaire;
use App\Models\ThematiqueAnnuaire;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AnnuaireTest extends SiteTestCase
{
    use RefreshDatabase;

    public function test_l_accueil_de_l_annuaire_liste_les_categories_avec_leur_nombre(): void
    {
        [$cat, $sous] = $this->rubrique('Santé', 'Pharmacies');
        $this->classer($this->entreprise(), $cat, $sous);

        $this->get('/annuaire')->assertOk()->assertSee('Santé')->assertSee('1 entreprises');
    }

    public function test_une_categorie_liste_ses_rubriques(): void
    {
        [$cat, $sous] = $this->rubrique('Santé', 'Pharmacies');
        $this->classer($this->entreprise(), $cat, $sous);

        $this->get('/annuaire/sante')->assertOk()->assertSee('Pharmacies')->assertSee('/annuaire/sante/pharmacies', false);
        $this->get('/annuaire/inconnue')->assertNotFound();
    }

    public function test_une_rubrique_affiche_les_clients_en_premier_et_filtre_par_commune(): void
    {
        $cocody = $this->commune('Cocody');
        $plateau = $this->commune('Plateau');
        [$cat, $sous] = $this->rubrique();
        $standard = $this->entreprise(['TITRE' => 'AAA Pharmacie Standard', 'COMMUNE_ID' => $cocody->ID]);
        $client = $this->entreprise(['TITRE' => 'ZZZ Pharmacie Cliente', 'COMMUNE_ID' => $plateau->ID], ['CLIENT' => 'OUI', 'VIP' => 1]);
        $this->classer($standard, $cat, $sous);
        $this->classer($client, $cat, $sous);

        $this->get('/annuaire/sante/pharmacies')
            ->assertOk()
            ->assertSeeInOrder(['ZZZ Pharmacie Cliente', 'AAA Pharmacie Standard']);

        $this->get('/annuaire/sante/pharmacies?commune=cocody')
            ->assertOk()
            ->assertSee('AAA Pharmacie Standard')
            ->assertDontSee('ZZZ Pharmacie Cliente');
    }

    public function test_le_top_12_affiche_les_logos_dans_l_ordre_des_places_puis_des_cases_vides(): void
    {
        [$cat, $sous] = $this->rubrique();
        $auHasard = $this->entreprise(['TITRE' => 'Pharmacie Au Hasard'], ['CLIENT' => 'OUI', 'VIP' => 1]);
        $deuxieme = $this->entreprise(['TITRE' => 'Pharmacie Deuxième'], ['CLIENT' => 'OUI', 'VIP' => 1, 'LOGO' => $this->fauxFichier('logos', 'logo-deuxieme.png')]);
        $premiere = $this->entreprise(['TITRE' => 'Pharmacie Première'], ['CLIENT' => 'OUI', 'VIP' => 1]);
        $standard = $this->entreprise(['TITRE' => 'Pharmacie Standard']);
        foreach ([$auHasard, $deuxieme, $premiere, $standard] as $e) {
            $this->classer($e, $cat, $sous);
        }
        ThematiqueAnnuaire::where('ENTREPRISE_ID', $premiere->ID)->update(['RANG_TOP12' => 1]);
        ThematiqueAnnuaire::where('ENTREPRISE_ID', $deuxieme->ID)->update(['RANG_TOP12' => 2]);

        $page = $this->get('/annuaire/sante/pharmacies')
            ->assertOk()
            ->assertSeeInOrder(['Top 12', 'Pharmacie Première', 'Pharmacie Deuxième', 'Pharmacie Au Hasard', 'Toutes les entreprises', 'Pharmacie Standard'])
            ->assertSee('logo-deuxieme.png');

        // 3 logos + 9 places vides : toujours 12 emplacements (2 lignes de 6).
        $html = $page->getContent();
        $this->assertSame(9, substr_count($html, 'data-place-libre'));
        $this->assertStringContainsString('id="top12"', $html);

        // Sous la grille, les pros du TOP 12 reviennent en lignes avec leur téléphone, avant les autres.
        $liste = substr($html, strpos($html, 'Toutes les entreprises'));
        $standard = strpos($liste, 'Pharmacie Standard');
        foreach (['Pharmacie Première', 'Pharmacie Deuxième', 'Pharmacie Au Hasard'] as $nom) {
            $position = strpos($liste, $nom);
            $this->assertNotFalse($position, "{$nom} doit revenir en ligne sous la grille");
            $this->assertLessThan($standard, $position, "{$nom} doit passer avant les autres entreprises");
        }
        $this->assertSame(4, substr_count($liste, '27 22 00 00 00') / 2, 'Téléphone visible sur chaque ligne');

        // Pas de TOP 12 au-dessus de la page 2.
        $this->get('/annuaire/sante/pharmacies?page=2')->assertOk()->assertDontSee('data-place-libre', false);
    }

    public function test_les_logos_sans_place_du_top_12_changent_d_ordre_a_chaque_affichage(): void
    {
        [$cat, $sous] = $this->rubrique();
        $premiere = $this->entreprise(['TITRE' => 'Pharmacie Première'], ['CLIENT' => 'OUI', 'VIP' => 1]);
        $this->classer($premiere, $cat, $sous);
        foreach (['Pharmacie Alpha', 'Pharmacie Bêta'] as $titre) {
            $this->classer($this->entreprise(['TITRE' => $titre], ['CLIENT' => 'OUI', 'VIP' => 1]), $cat, $sous);
        }
        ThematiqueAnnuaire::where('ENTREPRISE_ID', $premiere->ID)->update(['RANG_TOP12' => 1]);

        $ordres = [];
        for ($i = 0; $i < 30; $i++) {
            $html = $this->get('/annuaire/sante/pharmacies')->assertOk()->getContent();
            $grille = substr($html, strpos($html, 'id="top12"'), strpos($html, 'Toutes les entreprises') - strpos($html, 'id="top12"'));
            $alpha = strpos($grille, 'Pharmacie Alpha');
            $beta = strpos($grille, 'Pharmacie Bêta');
            $this->assertLessThan(min($alpha, $beta), strpos($grille, 'Pharmacie Première'), 'La place n°1 reste en tête');
            $ordres[$alpha < $beta ? 'alpha' : 'beta'] = true;
        }

        $this->assertCount(2, $ordres, 'Les logos sans place doivent être mélangés à chaque actualisation');
    }

    public function test_une_rubrique_sans_top_12_n_affiche_pas_de_cases_vides(): void
    {
        [$cat, $sous] = $this->rubrique();
        $this->classer($this->entreprise(['TITRE' => 'Pharmacie Standard']), $cat, $sous);

        $html = $this->get('/annuaire/sante/pharmacies')
            ->assertOk()
            ->assertSee('Pharmacie Standard')
            ->assertDontSee('Top 12 ·')
            ->getContent();

        $this->assertStringNotContainsString('id="top12"', $html);
        $this->assertSame(0, substr_count($html, 'data-place-libre'));
    }

    public function test_la_fiche_entreprise_s_affiche_et_compte_la_visite(): void
    {
        $e = $this->entreprise(['TITRE' => 'Cabinet Kouamé', 'LIEN' => 'cabinet-kouame'], ['DESCRIPTION' => '<p style="color:red">Conseil <script>alert(1)</script>fiscal</p>', 'LATITUDE' => 5.35, 'LONGITUDE' => -4.0]);
        PhotoAnnuaire::create(['ANNUAIRE_ID' => $e->annuaire()->value('ID'), 'IMAGE' => 'photo.jpg']);

        $this->get('/details/cabinet-kouame')
            ->assertOk()
            ->assertSee('Cabinet Kouamé')
            ->assertSee('27 22 00 00 00')
            ->assertSee('<p>Conseil fiscal</p>', false)
            ->assertDontSee('alert(1)')
            ->assertSee('"@type":"LocalBusiness"', false)
            ->assertSee('pratikMap', false);

        $this->assertSame(1.0, (float) Entreprise::find($e->ID)->COMPTEUR);
    }

    public function test_un_lien_historique_avec_slash_et_esperluette_fonctionne(): void
    {
        $this->entreprise(['TITRE' => 'Douanes', 'LIEN' => 'direction-des-douanes/-service-x']);
        $this->entreprise(['TITRE' => 'Dako & associés', 'LIEN' => 'maitre-dako-&-associes']);

        $this->get('/details/direction-des-douanes/-service-x')->assertOk()->assertSee('Douanes');
        $this->get('/details/maitre-dako-%26-associes')->assertOk()->assertSee('Dako');
        $this->get('/details/inconnue')->assertNotFound();
    }

    public function test_le_formulaire_de_contact_transmet_le_message_a_l_entreprise(): void
    {
        $e = $this->entreprise(['TITRE' => 'Clinique Test']);

        $this->from('/details/'.$e->LIEN)
            ->post(route('annuaire.contact', $e->ID), $this->humain([
                'nom' => 'Koné', 'prenom' => 'Awa', 'contact' => '0700000000', 'email' => 'awa@exemple.ci',
                'objet' => 'Rendez-vous', 'message' => 'Bonjour, êtes-vous ouverts samedi ?',
            ]))
            ->assertRedirect('/details/'.$e->LIEN)
            ->assertSessionHas('success');

        $this->assertDatabaseHas('contact_entreprises', ['entreprise_id' => $e->ID, 'email' => 'awa@exemple.ci', 'emailEntreprise' => 'contact@test.ci', 'status' => 0]);
    }

    public function test_un_robot_qui_remplit_le_champ_piege_n_enregistre_rien(): void
    {
        $e = $this->entreprise();

        $this->post(route('annuaire.contact', $e->ID), $this->humain([
            'nom' => 'Bot', 'contact' => '1', 'email' => 'bot@spam.com', 'objet' => 'Gagnez', 'message' => 'Cliquez ici',
            'site_internet' => 'https://spam.example',
        ]))->assertSessionHas('success');

        $this->assertSame(0, ContactEntreprise::count());
    }
}
