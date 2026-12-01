<?php

namespace Tests\Feature\Immobilier;

use App\Models\Annuaire;
use App\Models\Entreprise;
use App\Models\Publicite;
use App\Models\User;
use App\Support\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Menu immobilier, page « Immobilier de luxe » et bandeau « Nos partenaires ». */
class LuxeEtPartenairesTest extends TestCase
{
    use CreeDesBiens, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerReferentiels();
    }

    private function admin(): User
    {
        return User::factory()->create(['role_id' => 2, 'active' => 1]);
    }

    private function logo(User $annonceur, string $fichier): void
    {
        Annuaire::where('ENTREPRISE_ID', $annonceur->entreprise_id)->update(['LOGO' => $fichier]);
    }

    /** Liens d'un menu de l'en-tête (desktop ou mobile), dans l'ordre. */
    private function liensDuMenu(string $html, string $label): array
    {
        $this->assertMatchesRegularExpression('~<nav[^>]*aria-label="'.preg_quote($label).'"~', $html);
        preg_match('~<nav[^>]*aria-label="'.preg_quote($label).'"[^>]*>(.*?)</nav>~s', $html, $nav);
        preg_match_all('~<a [^>]*href="([^"]+)"[^>]*>\s*([^<]+?)\s*</a>~', $nav[1], $liens);

        return array_combine($liens[2], $liens[1]);
    }

    /** HTML du bandeau « Nos partenaires » de la page, ou null s'il n'y en a pas. */
    private function bandeau(string $url): ?string
    {
        $html = $this->get($url)->assertOk()->getContent();

        return preg_match('~<section[^>]*aria-labelledby="titre-partenaires".*?</section>~s', $html, $m) ? $m[0] : null;
    }

    public function test_le_menu_immobilier_a_cinq_entrees_sans_acheter_ni_louer(): void
    {
        $html = $this->get('/immobilier/immobilier-de-luxe')->assertOk()->getContent();

        foreach (['Menu immobilier', 'Menu immobilier (mobile)'] as $menu) {
            $liens = $this->liensDuMenu($html, $menu);
            $this->assertSame(['Accueil', 'Agences', 'Promoteurs', 'Immobilier de luxe', 'Contact'], array_slice(array_keys($liens), 0, 5));
            $this->assertArrayNotHasKey('Acheter', $liens);
            $this->assertArrayNotHasKey('Louer', $liens);
            $this->assertArrayNotHasKey('Aménageurs fonciers', $liens);
        }

        // L'entrée de la page courante reste mise en évidence.
        $this->assertMatchesRegularExpression('~href="'.preg_quote(route('immo.luxe')).'"[^>]*aria-current="page"~', $html);

        // Les pages retirées du menu restent en ligne et accessibles depuis le pied de page.
        $this->get('/immobilier/achats')->assertOk();
        $this->get('/immobilier/locations')->assertOk();
        $this->get('/immobilier/amenageurs-fonciers')->assertOk();
        $this->get('/immobilier')->assertOk()
            ->assertSee('href="'.route('immo.achats').'"', false)
            ->assertSee('href="'.route('immo.locations').'"', false)
            ->assertSee('href="'.route('immo.amenageurs').'"', false);
    }

    public function test_la_page_luxe_montre_les_specialistes_la_carte_et_les_biens_de_prestige(): void
    {
        $promoteur = $this->annonceur('Residences Prestige');
        $this->logo($promoteur, 'logo-prestige.png');
        Annuaire::where('ENTREPRISE_ID', $promoteur->entreprise_id)->update(['RESUME' => '<p>Des villas d\'exception au bord de la lagune. Livraison 2027.</p>']);
        $this->bien($promoteur, ['LUXE' => 'OUI', 'TYPE_IMMOBILIER_ID' => 3, 'LATITUDE' => '5.36', 'LONGITUDE' => '-3.97'], ['TITRE' => 'Villa prestige Riviera']);
        // Coordonnées saisies à l'envers sur l'ancien site : remises dans l'ordre sur la carte.
        $this->bien($promoteur, ['LUXE' => 'OUI', 'LATITUDE' => '-3.906512', 'LONGITUDE' => '5.360130'], ['TITRE' => 'Duplex Bingerville']);

        $agence = $this->annonceur('Agence Ordinaire');
        $this->bien($agence, [], ['TITRE' => 'Studio ordinaire']);
        $this->bien($agence, ['LUXE' => 'OUI', 'VALIDATION' => 'NON'], ['TITRE' => 'Penthouse en attente']);

        $this->get('/immobilier/immobilier-de-luxe')
            ->assertOk()
            ->assertSee('<title>Immobilier de luxe à Abidjan et en Côte d&#039;Ivoire · Pratik Immobilier</title>', false)
            ->assertSee('Les spécialistes du luxe')
            ->assertSee('Residences Prestige')
            ->assertSee('Des villas d\'exception au bord de la lagune.')
            ->assertDontSee('Livraison 2027')
            ->assertSee('2 biens de prestige')
            ->assertSee(Media::url('logos', 'logo-prestige.png'), false)
            ->assertSee('href="'.route('immo.annonceur', 'residences-prestige').'"', false)
            ->assertSee('id="carte"', false)
            ->assertSee('pratikMap', false)
            ->assertSee('Villa prestige Riviera')
            ->assertSee('Duplex Bingerville')
            ->assertDontSee('Studio ordinaire')
            ->assertDontSee('Penthouse en attente')
            ->assertDontSee('Agence Ordinaire')
            ->assertViewHas('marqueurs', fn (array $m) => count($m) === 2
                && collect($m)->contains(fn ($p) => $p['lat'] === 5.36013 && $p['lng'] === -3.906512));
    }

    public function test_la_carte_montre_tous_les_biens_de_prestige_meme_filtres_ou_pagines(): void
    {
        $promoteur = $this->annonceur('Promo Luxe');
        foreach (range(1, 13) as $i) {
            $this->bien($promoteur, ['LUXE' => 'OUI', 'LATITUDE' => '5.3'.$i, 'LONGITUDE' => '-3.9'], ['TITRE' => 'Villa prestige '.$i]);
        }
        $this->bien($promoteur, ['LUXE' => 'OUI'], ['TITRE' => 'Appartement Yopougon', 'COMMUNE_ID' => $this->yopougon->ID]);

        // Grille paginée par 12 (ancre #biens), carte complète.
        $this->get('/immobilier/immobilier-de-luxe')
            ->assertOk()
            ->assertViewHas('biens', fn ($b) => $b->count() === 12 && $b->total() === 14)
            ->assertViewHas('marqueurs', fn (array $m) => count($m) === 13)
            ->assertSee('immobilier-de-luxe?page=2#biens', false);

        // Les filtres (anciennes recherches redirigées) ne portent que sur la grille.
        $this->get('/immobilier/immobilier-de-luxe?commune='.$this->yopougon->ID)
            ->assertOk()
            ->assertViewHas('biens', fn ($b) => $b->total() === 1 && $b->first()->entreprise->TITRE === 'Appartement Yopougon')
            ->assertViewHas('marqueurs', fn (array $m) => count($m) === 13)
            ->assertSee('<link rel="canonical" href="'.route('immo.luxe').'">', false);
    }

    public function test_les_promoteurs_de_l_ancienne_page_passent_en_tete_avec_leur_accroche(): void
    {
        $autre = $this->annonceur('Grand Promoteur');
        foreach (range(1, 3) as $i) {
            $this->bien($autre, ['LUXE' => 'OUI'], ['TITRE' => 'Programme '.$i]);
        }

        $moolio = Entreprise::forceCreate(['ID' => 35042, 'TITRE' => 'Moolio', 'LIEN' => 'moolio', 'TYPE_ID' => 1, 'COMMUNE_ID' => $this->cocody->ID]);
        Annuaire::create(['ENTREPRISE_ID' => $moolio->ID, 'LOGO' => 'logo_entrprise_default.PNG']);
        $compte = User::create(['name' => 'Moolio', 'email' => 'moolio@exemple.ci', 'password' => 'secret-secret', 'role_id' => 5, 'entreprise_id' => $moolio->ID, 'active' => 1]);
        $this->bien($compte, ['LUXE' => 'OUI', 'TYPE_IMMOBILIER_ID' => 3], ['TITRE' => 'Résidence Moolio']);

        $this->get('/immobilier/immobilier-de-luxe')
            ->assertOk()
            ->assertSee('Ouvrez la porte à de nouvelles opportunités.')
            ->assertViewHas('annonceurs', fn (array $a) => $a[0]['titre'] === 'Moolio'
                && $a[0]['logo_url'] === null // logo par défaut de l'ancien site : initiales à la place
                && $a[1]['titre'] === 'Grand Promoteur' && $a[1]['total'] === 3);
    }

    public function test_page_luxe_vide(): void
    {
        $this->bien($this->annonceur(), [], ['TITRE' => 'Villa standard']);

        $this->get('/immobilier/immobilier-de-luxe')
            ->assertOk()
            ->assertSee('Aucun bien de prestige en ligne pour le moment')
            ->assertDontSee('Les spécialistes du luxe')
            ->assertDontSee('id="carte"', false)
            ->assertDontSee('Villa standard');
    }

    public function test_bandeau_des_partenaires_configures_dans_l_admin(): void
    {
        $agence = $this->annonceur('Isis Immobilier');
        $this->logo($agence, 'logo-isis.png');
        $bien = $this->bien($agence, ['LUXE' => 'OUI'], ['TITRE' => 'Villa des partenaires']);
        $pub = Publicite::create([
            'format' => 'partenaire', 'page' => 'immobilier', 'titre' => 'Banque Partenaire',
            'image' => 'logo-banque.png', 'lien' => 'https://www.banque.ci', 'actif' => true,
        ]);

        $pages = ['/immobilier', '/immobilier/agences', '/immobilier/immobilier-de-luxe', '/immobilier/achats',
            '/immobilier/annonceur/isis-immobilier', '/immobilier/proprietes-'.$bien->entreprise->LIEN, '/immobilier/contact'];

        foreach ($pages as $url) {
            $bandeau = $this->bandeau($url);
            $this->assertNotNull($bandeau, "Pas de bandeau partenaires sur $url");
            $this->assertStringContainsString('Nos partenaires', $bandeau);
            $this->assertStringContainsString('alt="Banque Partenaire"', $bandeau);
            $this->assertStringContainsString('href="'.route('pub.clic', $pub->id).'"', $bandeau);
            $this->assertStringContainsString('target="_blank"', $bandeau);
            $this->assertStringNotContainsString('Isis Immobilier', $bandeau); // pas de repli
        }

        // Ni dans l'espace annonceur, ni sur la page de connexion.
        $this->assertNull($this->bandeau('/immobilier/connexion'));
        $this->actingAs($agence);
        $this->assertNull($this->bandeau('/immobilier/espace-pro'));

        // L'interrupteur de l'admin le retire : le bandeau repasse sur les annonceurs.
        $this->actingAs($this->admin())->patch('/admin/publicites/'.$pub->id.'/actif')->assertRedirect('/admin/publicites?format=partenaire');
        $bandeau = $this->bandeau('/immobilier/agences');
        $this->assertStringNotContainsString('Banque Partenaire', $bandeau);
        $this->assertStringContainsString('Isis Immobilier', $bandeau);

        $this->patch('/admin/publicites/'.$pub->id.'/actif');
        $this->assertStringContainsString('Banque Partenaire', $this->bandeau('/immobilier/agences'));
    }

    public function test_sans_partenaire_le_bandeau_montre_les_annonceurs_qui_ont_un_logo(): void
    {
        $avecLogo = $this->annonceur('Agence Avec Logo');
        $this->logo($avecLogo, 'logo-agence.png');
        $this->bien($avecLogo);

        foreach (['Agence Logo Par Defaut' => 'logo_entrprise_default.PNG', 'Agence Logo Flou' => 'default-logo-flou2.jpg', 'Agence Sans Logo' => null] as $nom => $fichier) {
            $annonceur = $this->annonceur($nom);
            $this->logo($annonceur, (string) $fichier);
            $this->bien($annonceur);
        }

        $bandeau = $this->bandeau('/immobilier/immobilier-de-luxe');
        $this->assertNotNull($bandeau);
        $this->assertStringContainsString('Ils publient sur Pratik Immobilier', $bandeau);
        $this->assertStringContainsString('alt="Agence Avec Logo"', $bandeau);
        $this->assertStringContainsString(Media::url('logos', 'logo-agence.png'), $bandeau);
        $this->assertStringContainsString('href="'.route('immo.annonceur', 'agence-avec-logo').'"', $bandeau);
        $this->assertStringNotContainsString('target="_blank"', $bandeau);
        foreach (['Agence Logo Par Defaut', 'Agence Logo Flou', 'Agence Sans Logo'] as $nom) {
            $this->assertStringNotContainsString($nom, $bandeau);
        }

        // L'accueil a déjà sa section « Agences et promoteurs partenaires » : pas de bandeau de repli.
        $this->assertNull($this->bandeau('/immobilier'));
    }

    public function test_l_admin_ajoute_un_partenaire(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/publicites?format=partenaire')
            ->assertOk()
            ->assertSee('Partenaires (logos)')
            ->assertSee('Nouveau partenaire')
            ->assertSee('400 × 200 px')
            ->assertSee('Où afficher le logo')
            ->assertDontSee('name="categorie_id"', false);

        // Le nom est obligatoire : c'est le texte lu à la place du logo.
        $this->actingAs($admin)->post('/admin/publicites', [
            'format' => 'partenaire', 'image' => UploadedFile::fake()->image('logo.png', 400, 200),
        ])->assertSessionHasErrors('titre');

        $this->actingAs($admin)->post('/admin/publicites', [
            'format' => 'partenaire', 'titre' => 'Notaires Associés', 'image' => UploadedFile::fake()->image('logo.png', 400, 200),
            'lien' => 'https://www.notaires.ci', 'ordre' => 2, 'actif' => '1', 'page' => 'tout',
        ])->assertRedirect('/admin/publicites?format=partenaire');

        $pub = Publicite::where('titre', 'Notaires Associés')->firstOrFail();
        $this->assertSame('partenaire', $pub->format);
        $this->assertSame('tout', $pub->page); // l'emplacement choisi est gardé (accueil, immobilier ou les deux)
        $this->assertNull($pub->categorie_id);
        $this->assertSame(2, $pub->ordre);
        $this->assertFileExists(Media::path('pubs', $pub->image));

        $this->actingAs($admin)->get('/admin/publicites?format=partenaire')
            ->assertOk()
            ->assertSee('Notaires Associés')
            ->assertSee('Bas des pages Pratik Immobilier');

        $this->assertStringContainsString('Notaires Associés', $this->bandeau('/immobilier/agences'));

        // L'API de l'application mobile ne change pas : pas de partenaires dedans.
        $this->getJson('/api/v1/publicites')
            ->assertOk()
            ->assertJsonCount(0, 'data.fenetres')
            ->assertJsonCount(0, 'data.colonnes')
            ->assertJsonMissingPath('data.partenaires');
    }
}
