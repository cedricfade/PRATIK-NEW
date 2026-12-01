<?php

namespace Tests\Feature\Site;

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

    public function test_recherche_sans_filtre_de_ville_bandeau_et_pas_de_secteurs(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('brand/annuaire-digital.gif', false)
            ->assertSee('alt="Premier annuaire professionnel digital en Côte d\'Ivoire"', false)
            ->assertDontSee('name="commune"', false)
            ->assertDontSee('Trouvez un professionnel par secteur');
    }
}
