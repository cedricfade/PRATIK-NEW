<?php

namespace Tests\Feature\Site;

use App\Models\Publicite;
use App\Models\User;
use App\Support\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

class PublicitesTest extends SiteTestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role_id' => 2, 'active' => 1]);
    }

    private function pub(array $attributs): Publicite
    {
        return Publicite::create($attributs + ['image' => 'pub-'.uniqid().'.jpg', 'actif' => true, 'page' => 'annuaire']);
    }

    public function test_ajout_d_une_fenetre_depuis_l_admin_puis_suppression_de_l_image(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/publicites', [
            'format' => 'fenetre', 'page' => 'pharmacies', 'titre' => 'Promo Noël',
            'image' => UploadedFile::fake()->image('noel.jpg', 800, 1000), 'lien' => 'https://www.annonceur.ci', 'actif' => '1',
        ])->assertRedirect('/admin/publicites?format=fenetre');

        $pub = Publicite::where('titre', 'Promo Noël')->firstOrFail();
        $this->assertSame('pharmacies', $pub->page);
        $this->assertNull($pub->categorie_id);
        $this->assertFileExists(Media::path('pubs', $pub->image));

        $this->actingAs($admin)->get('/admin/publicites?format=fenetre')->assertOk()->assertSee('Promo Noël')->assertSee('Pharmacies de garde');

        $fichier = $pub->image;
        $this->actingAs($admin)->delete('/admin/publicites/'.$pub->id)->assertRedirect();
        $this->assertModelMissing($pub);
        $this->assertFileDoesNotExist(Media::path('pubs', $fichier));
    }

    public function test_lien_non_web_refuse(): void
    {
        $this->actingAs($this->admin())->post('/admin/publicites', [
            'format' => 'colonne', 'image' => UploadedFile::fake()->image('v.jpg', 384, 486), 'lien' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('lien');

        $this->assertSame(0, Publicite::count());
    }

    public function test_reserve_aux_administrateurs(): void
    {
        $pro = User::factory()->create(['role_id' => 5, 'active' => 1]);

        $this->actingAs($pro)->get('/admin/publicites')->assertRedirect();
        $this->actingAs($pro)->post('/admin/publicites', ['format' => 'fenetre', 'image' => UploadedFile::fake()->image('x.jpg')]);
        $this->assertSame(0, Publicite::count());
    }

    public function test_fenetre_du_menu_et_de_la_categorie(): void
    {
        [$juridique, $avocats] = $this->rubrique('Activités juridiques', 'Cabinets d\'Avocat');
        [$sante] = $this->rubrique('Santé', 'Pharmacies');

        $this->pub(['format' => 'fenetre', 'page' => 'annuaire', 'titre' => 'Pub tout annuaire']);
        $this->pub(['format' => 'fenetre', 'page' => 'annuaire', 'categorie_id' => $juridique->ID, 'titre' => 'Pub juridique']);
        $this->pub(['format' => 'fenetre', 'page' => 'pharmacies', 'titre' => 'Pub pharmacies']);

        // La catégorie et ses sous-catégories : la fenêtre de la catégorie passe avant celle de tout l'annuaire.
        $this->get('/annuaire/activites-juridiques')->assertOk()->assertSee('Pub juridique')->assertDontSee('Pub tout annuaire');
        $this->get('/annuaire/activites-juridiques/cabinets-davocat')->assertOk()->assertSee('Pub juridique');

        // Une autre catégorie reprend la fenêtre de tout l'annuaire.
        $this->get('/annuaire/sante')->assertOk()->assertSee('Pub tout annuaire')->assertDontSee('Pub juridique');
        $this->get('/annuaire')->assertOk()->assertSee('Pub tout annuaire');

        // Les autres menus ne voient pas les fenêtres de l'annuaire.
        $this->get('/pharmacies-de-garde')->assertOk()->assertSee('Pub pharmacies')->assertDontSee('Pub tout annuaire');
        $this->get('/news')->assertOk()->assertDontSee('pubFenetre', false);
    }

    public function test_fenetre_de_la_page_d_accueil(): void
    {
        $this->pub(['format' => 'fenetre', 'page' => 'accueil', 'titre' => 'Pub accueil', 'lien' => 'https://www.annonceur.ci']);

        $this->get('/')->assertOk()->assertSee('Pub accueil')->assertSee('pubFenetre', false);
        $this->get('/annuaire')->assertOk()->assertDontSee('Pub accueil');
    }

    public function test_interrupteur_desactive_puis_reactive_en_un_clic(): void
    {
        $admin = $this->admin();
        $pub = $this->pub(['format' => 'fenetre', 'page' => 'accueil', 'titre' => 'Visuel accueil']);

        $this->actingAs($admin)->get('/admin/publicites?format=fenetre')->assertOk()->assertSee('role="switch" aria-checked="true"', false);

        $this->actingAs($admin)->patch('/admin/publicites/'.$pub->id.'/actif')->assertRedirect('/admin/publicites?format=fenetre');
        $this->assertFalse($pub->fresh()->actif);
        $this->get('/')->assertOk()->assertDontSee('Visuel accueil');

        $this->actingAs($admin)->patch('/admin/publicites/'.$pub->id.'/actif');
        $this->assertTrue($pub->fresh()->actif);
        $this->get('/')->assertOk()->assertSee('Visuel accueil');

        // Réservé aux administrateurs.
        $pro = User::factory()->create(['role_id' => 5, 'active' => 1]);
        $this->actingAs($pro)->patch('/admin/publicites/'.$pub->id.'/actif');
        $this->assertTrue($pub->fresh()->actif);
    }

    public function test_fenetre_tous_les_menus_programmee_et_desactivee(): void
    {
        $this->pub(['format' => 'fenetre', 'page' => 'tout', 'titre' => 'Pub partout']);
        $this->pub(['format' => 'fenetre', 'page' => 'vols', 'titre' => 'Pub future', 'debut' => now()->addDay()->toDateString()]);
        $this->pub(['format' => 'fenetre', 'page' => 'papiers', 'titre' => 'Pub coupée', 'actif' => false]);

        $this->get('/horaires-des-vols')->assertOk()->assertSee('Pub partout')->assertDontSee('Pub future');
        $this->get('/papier-administratif')->assertOk()->assertSee('Pub partout')->assertDontSee('Pub coupée');
        $this->get('/contact')->assertOk()->assertDontSee('Pub partout');
    }

    public function test_visuels_de_droite_par_categorie_avec_repli(): void
    {
        [$juridique] = $this->rubrique('Activités juridiques', 'Cabinets d\'Avocat');
        [$sante] = $this->rubrique('Santé', 'Pharmacies');

        $this->pub(['format' => 'colonne', 'titre' => 'Visuel général B', 'ordre' => 20]);
        $this->pub(['format' => 'colonne', 'titre' => 'Visuel général A', 'ordre' => 10]);
        $this->pub(['format' => 'colonne', 'categorie_id' => $juridique->ID, 'titre' => 'Visuel juridique', 'lien' => 'https://avocats.ci']);

        $this->get('/annuaire')->assertOk()->assertSeeInOrder(['Visuel général A', 'Visuel général B'])->assertDontSee('Visuel juridique');

        // Même visuels sur la catégorie et sur ses sous-catégories.
        $this->get('/annuaire/activites-juridiques')->assertOk()->assertSee('Visuel juridique')->assertDontSee('Visuel général A');
        $this->get('/annuaire/activites-juridiques/cabinets-davocat')->assertOk()->assertSee('Visuel juridique')->assertDontSee('Visuel général A');

        // Une catégorie sans visuel propre reprend ceux de la page des thématiques.
        $this->get('/annuaire/sante')->assertOk()->assertSee('Visuel général A');
    }

    public function test_clic_compte_puis_redirige(): void
    {
        $pub = $this->pub(['format' => 'colonne', 'titre' => 'Annonceur', 'lien' => 'https://www.annonceur.ci/offre']);
        $sansLien = $this->pub(['format' => 'colonne', 'titre' => 'Sans lien']);

        $this->get('/pub/'.$pub->id)->assertRedirect('https://www.annonceur.ci/offre');
        $this->get('/pub/'.$pub->id);
        $this->assertSame(2, $pub->fresh()->clics);

        $this->get('/pub/'.$sansLien->id)->assertNotFound();
    }

    public function test_api_de_l_application(): void
    {
        [$juridique] = $this->rubrique('Activités juridiques', 'Cabinets d\'Avocat');
        $fenetre = $this->pub(['format' => 'fenetre', 'page' => 'immobilier', 'titre' => 'Promo villas', 'lien' => 'https://villas.ci']);
        $this->pub(['format' => 'colonne', 'categorie_id' => $juridique->ID, 'titre' => 'Visuel juridique']);
        $this->pub(['format' => 'colonne', 'titre' => 'Expiré', 'fin' => now()->subDay()->toDateString()]);

        $this->getJson('/api/v1/publicites')->assertOk()
            ->assertJsonCount(1, 'data.fenetres')
            ->assertJsonPath('data.fenetres.0.page', 'immobilier')
            ->assertJsonPath('data.fenetres.0.lien', url('/pub/'.$fenetre->id))
            ->assertJsonCount(1, 'data.colonnes')
            ->assertJsonPath('data.colonnes.0.categorie_id', $juridique->ID)
            ->assertJsonPath('data.colonnes.0.lien', null);
    }
}
