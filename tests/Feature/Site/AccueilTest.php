<?php

namespace Tests\Feature\Site;

use App\Models\Publicite;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AccueilTest extends SiteTestCase
{
    use RefreshDatabase;

    public function test_les_entreprises_les_plus_suivies_defilent_par_nombre_de_vues(): void
    {
        $this->entreprise(['TITRE' => 'Client Moyen', 'COMPTEUR' => 500], ['VIP' => 1, 'LOGO' => 'moyen.png']);
        $this->entreprise(['TITRE' => 'Client Star', 'COMPTEUR' => 9000, 'VUES_BONUS' => 1000], ['VIP' => 1, 'LOGO' => 'star.png']);
        $this->entreprise(['TITRE' => 'Client Sans Logo', 'COMPTEUR' => 99999], ['VIP' => 1, 'LOGO' => 'logo_entrprise_default.png']);
        $this->entreprise(['TITRE' => 'Pas Client', 'COMPTEUR' => 99999], ['VIP' => 0, 'LOGO' => 'pas.png']);

        $this->get('/')->assertOk()
            ->assertSee('Les entreprises les plus suivies')
            ->assertSeeInOrder(['Client Star', '10 000', 'Client Moyen'])
            ->assertDontSee('Client Sans Logo')
            ->assertDontSee('Pas Client');
    }

    public function test_les_thematiques_de_l_accueil_menent_directement_au_top_12(): void
    {
        $this->get('/')->assertOk()
            ->assertSeeInOrder(['TOP 12', '/annuaire/sante/pharmacies#top12', '/annuaire/activites-juridiques/notaires#top12'], false)
            ->assertDontSee('Souvent cherché');
    }

    public function test_recherche_sans_filtre_de_ville_bandeau_et_pas_de_secteurs(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('brand/annuaire-digital.gif', false)
            ->assertSee('alt="Premier annuaire professionnel digital en Côte d\'Ivoire"', false)
            ->assertDontSee('name="commune"', false)
            ->assertDontSee('Trouvez un professionnel par secteur');
    }

    public function test_nos_partenaires_selon_leur_emplacement(): void
    {
        $this->get('/')->assertOk()->assertDontSee('Nos partenaires');

        Publicite::create(['format' => 'partenaire', 'page' => 'accueil', 'titre' => 'Partenaire Accueil', 'image' => 'p1.png', 'actif' => true]);
        Publicite::create(['format' => 'partenaire', 'page' => 'tout', 'titre' => 'Partenaire Partout', 'image' => 'p2.png', 'actif' => true]);
        Publicite::create(['format' => 'partenaire', 'page' => 'immobilier', 'titre' => 'Partenaire Immo', 'image' => 'p3.png', 'actif' => true]);

        $this->get('/')->assertOk()
            ->assertSee('Nos partenaires')
            ->assertSee('Partenaire Accueil')
            ->assertSee('Partenaire Partout')
            ->assertDontSee('Partenaire Immo');

        $this->get('/immobilier/agences')->assertOk()
            ->assertSee('Partenaire Immo')
            ->assertSee('Partenaire Partout')
            ->assertDontSee('Partenaire Accueil');
    }

    public function test_la_signature_skylabs_digital_est_au_pied_de_page_du_site_et_de_l_immobilier(): void
    {
        foreach (['/', '/immobilier'] as $page) {
            $this->get($page)->assertOk()
                ->assertSeeInOrder(['Confidentialité', 'By', 'Skylabs Digital'])
                ->assertSee('href="https://skylabsdigital.com/" target="_blank" rel="noopener"', false);
        }
    }
}
