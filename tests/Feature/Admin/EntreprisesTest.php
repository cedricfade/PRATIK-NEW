<?php

namespace Tests\Feature\Admin;

use App\Models\Annuaire;
use App\Models\Commune;
use App\Models\Entreprise;
use App\Models\PhotoAnnuaire;
use App\Models\SousCategorie;
use App\Models\TypeEntreprise;
use App\Support\Media;
use Illuminate\Http\UploadedFile;

class EntreprisesTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        TypeEntreprise::forceCreate(['ID' => 1, 'DESIGNATION' => 'Annuaire', 'ACTIVATION' => 1]);
    }

    public function test_creer_puis_remplacer_le_logo_supprime_l_ancien_fichier(): void
    {
        $admin = $this->admin();
        $commune = Commune::create(['DESIGNATION' => 'Plateau', 'LIEN' => 'plateau']);

        $this->actingAs($admin)->post(route('admin.entreprises.store'), [
            'titre' => 'Cabinet Kouassi & Associés',
            'type_id' => 1,
            'commune_id' => $commune->ID,
            'client' => 'OUI',
            'activation' => 1,
            'tel_1' => '27 20 00 00 00',
            'email_1' => 'contact@kouassi.ci',
            'logo' => UploadedFile::fake()->image('logo.png', 300, 300),
        ])->assertRedirect();

        $entreprise = Entreprise::where('TITRE', 'Cabinet Kouassi & Associés')->firstOrFail();
        $annuaire = Annuaire::where('ENTREPRISE_ID', $entreprise->ID)->firstOrFail();
        $this->assertSame('cabinet-kouassi-associes-'.$entreprise->ID, $entreprise->LIEN);
        $this->assertSame('OUI', $annuaire->CLIENT);
        $ancien = $annuaire->LOGO;
        $this->assertFileExists(Media::path('logos', $ancien));

        $this->actingAs($admin)->put(route('admin.entreprises.update', $entreprise->ID), [
            'titre' => 'Cabinet Kouassi & Associés',
            'type_id' => 1,
            'client' => 'OUI',
            'activation' => 1,
            'logo' => UploadedFile::fake()->image('nouveau.jpg', 300, 300),
        ])->assertSessionHas('success');

        $nouveau = $annuaire->fresh()->LOGO;
        $this->assertNotSame($ancien, $nouveau);
        $this->assertFileDoesNotExist(Media::path('logos', $ancien));
        $this->assertFileExists(Media::path('logos', $nouveau));
    }

    public function test_supprimer_une_entreprise_supprime_ses_fichiers(): void
    {
        $admin = $this->admin();
        $entreprise = Entreprise::create(['TITRE' => 'Boutique Test', 'LIEN' => 'boutique-test', 'TYPE_ID' => 1]);
        $annuaire = Annuaire::create(['ENTREPRISE_ID' => $entreprise->ID, 'LOGO' => $this->fauxFichier('logos', 'boutique.png')]);
        PhotoAnnuaire::create(['ANNUAIRE_ID' => $annuaire->ID, 'IMAGE' => $this->fauxFichier('galerie', 'vitrine.jpg')]);

        $this->actingAs($admin)->delete(route('admin.entreprises.destroy', $entreprise->ID))->assertRedirect(route('admin.entreprises.index'));

        $this->assertDatabaseMissing('entreprises', ['ID' => $entreprise->ID]);
        $this->assertFileDoesNotExist(Media::path('logos', 'boutique.png'));
        $this->assertFileDoesNotExist(Media::path('galerie', 'vitrine.jpg'));
    }

    public function test_galerie_et_rubriques(): void
    {
        $admin = $this->admin();
        $entreprise = Entreprise::create(['TITRE' => 'Hôtel Ivoire Test', 'LIEN' => 'hotel-test', 'TYPE_ID' => 1]);
        Annuaire::create(['ENTREPRISE_ID' => $entreprise->ID, 'CLIENT' => 'NON']);
        $sous = SousCategorie::create(['CATEGORIE_ID' => 18, 'DESIGNATION' => 'Hôtels', 'LIEN' => 'hotels', 'ACTIVATION' => 1]);

        $this->actingAs($admin)->post(route('admin.entreprises.photos.store', $entreprise->ID), [
            'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
        ])->assertSessionHas('success');
        $this->assertSame(2, PhotoAnnuaire::count());

        $photo = PhotoAnnuaire::first();
        $this->actingAs($admin)->delete(route('admin.entreprises.photos.destroy', [$entreprise->ID, $photo->ID]));
        $this->assertFileDoesNotExist(Media::path('galerie', $photo->IMAGE));

        $this->actingAs($admin)->post(route('admin.entreprises.thematiques.store', $entreprise->ID), ['sous_categorie_id' => $sous->ID]);
        $this->actingAs($admin)->post(route('admin.entreprises.thematiques.store', $entreprise->ID), ['sous_categorie_id' => $sous->ID]);
        $this->assertDatabaseCount('thematique_annuaire', 1);
        $this->assertDatabaseHas('thematique_annuaire', ['ENTREPRISE_ID' => $entreprise->ID, 'CATEGORIE_ID' => 18, 'SOUS_CATEGORIE_ID' => $sous->ID]);
    }

    public function test_creer_une_entreprise_avec_sa_galerie_et_une_description_mise_en_forme(): void
    {
        $admin = $this->admin(2);

        $this->actingAs($admin)->post(route('admin.entreprises.store'), [
            'titre' => 'Hôtel du Plateau',
            'type_id' => 1,
            'client' => 'OUI',
            'activation' => 1,
            // HTML de l'éditeur, plus du code collé ou forgé qui ne doit pas passer.
            'description' => '<h2>Nos chambres</h2><p><strong>Vue sur la lagune</strong> <span style="color:red">et piscine</span></p>'
                .'<ul><li><p>Wi-Fi</p></li><li><p>Parking</p></li></ul>'
                .'<p><img src="x" onerror="alert(1)"><script>alert(2)</script><a href="javascript:alert(3)">piège</a> '
                .'<a href="https://hotel.ci/?a=1&amp;b=2" onclick="alert(4)">Réserver</a></p>',
            'galerie' => [UploadedFile::fake()->image('facade.jpg', 1200, 800), UploadedFile::fake()->image('chambre.png', 800, 600)],
        ])->assertRedirect()->assertSessionHas('success');

        $entreprise = Entreprise::where('TITRE', 'Hôtel du Plateau')->firstOrFail();
        $annuaire = Annuaire::where('ENTREPRISE_ID', $entreprise->ID)->firstOrFail();

        // Galerie : les 2 photos sont enregistrées comme depuis l'onglet « Galerie ».
        $photos = PhotoAnnuaire::where('ANNUAIRE_ID', $annuaire->ID)->orderBy('ID')->get();
        $this->assertCount(2, $photos);
        foreach ($photos as $photo) {
            $this->assertStringStartsWith('GAL', $photo->IMAGE);
            $this->assertFileExists(Media::path('galerie', $photo->IMAGE));
        }

        // Description : mise en forme gardée, code dangereux retiré avant l'enregistrement.
        $description = $annuaire->DESCRIPTION;
        $this->assertStringContainsString('<h2>Nos chambres</h2>', $description);
        $this->assertStringContainsString('<strong>Vue sur la lagune</strong> et piscine', $description);
        $this->assertStringContainsString('<ul><li>Wi-Fi</li><li>Parking</li></ul>', $description);
        $this->assertStringContainsString('<a href="https://hotel.ci/?a=1&amp;b=2" target="_blank" rel="noopener nofollow">Réserver</a>', $description);
        foreach (['<script', 'alert(', 'onerror', 'onclick', 'javascript:', 'style=', '<img', '<span'] as $interdit) {
            $this->assertStringNotContainsString($interdit, $description);
        }

        // Fiche publique : la galerie montre les photos, la description garde sa mise en forme.
        $this->get(route('annuaire.fiche', $entreprise->LIEN))
            ->assertOk()
            ->assertSee($photos[0]->url)
            ->assertSee($photos[1]->url)
            ->assertSee('<h3>Nos chambres</h3>', false)
            ->assertSee('<strong>Vue sur la lagune</strong>', false)
            ->assertDontSee('alert(', false);
    }

    public function test_la_galerie_a_la_creation_refuse_ce_qui_n_est_pas_une_photo_et_plus_de_20_fichiers(): void
    {
        $admin = $this->admin(2);
        $champs = ['titre' => 'Société Test', 'type_id' => 1, 'client' => 'NON'];

        $this->actingAs($admin)->post(route('admin.entreprises.store'), $champs + [
            'galerie' => [UploadedFile::fake()->image('ok.jpg'), UploadedFile::fake()->create('tarifs.pdf', 100, 'application/pdf')],
        ])->assertSessionHasErrors('galerie.1');

        $this->actingAs($admin)->post(route('admin.entreprises.store'), $champs + [
            'galerie' => array_map(fn ($i) => UploadedFile::fake()->image("p{$i}.jpg", 10, 10), range(1, 21)),
        ])->assertSessionHasErrors('galerie');

        $this->assertDatabaseCount('entreprises', 0);
        $this->assertDatabaseCount('photo_annuaire', 0);

        // Après une erreur, le navigateur a perdu les fichiers choisis : on prévient l'utilisateur.
        $this->actingAs($admin)->from(route('admin.entreprises.create'))->followingRedirects()
            ->post(route('admin.entreprises.store'), ['type_id' => 1, 'client' => 'NON', 'galerie_compte' => 3])
            ->assertSee('les 3 photo(s) choisie(s)');
    }

    public function test_une_description_en_texte_brut_est_gardee_telle_quelle(): void
    {
        $admin = $this->admin(2);
        $entreprise = Entreprise::create(['TITRE' => 'Ancienne Fiche', 'LIEN' => 'ancienne-fiche', 'TYPE_ID' => 1]);
        $annuaire = Annuaire::create(['ENTREPRISE_ID' => $entreprise->ID, 'CLIENT' => 'NON', 'DESCRIPTION' => "Vente & réparation\nOuvert le samedi"]);

        // L'éditeur ne réécrit pas un texte auquel on n'a pas touché : la valeur revient telle quelle.
        $this->actingAs($admin)->put(route('admin.entreprises.update', $entreprise->ID), [
            'titre' => 'Ancienne Fiche', 'type_id' => 1, 'client' => 'NON', 'activation' => 1,
            'description' => "Vente & réparation\nOuvert le samedi",
        ])->assertSessionHas('success');

        $this->assertSame("Vente & réparation\nOuvert le samedi", $annuaire->fresh()->DESCRIPTION);
    }

    public function test_les_formulaires_proposent_l_editeur_et_l_envoi_de_photos(): void
    {
        $admin = $this->admin(2);

        $creation = $this->actingAs($admin)->get(route('admin.entreprises.create'))
            ->assertOk()
            ->assertSee('data-editeur', false)
            ->assertSee('role="toolbar"', false)
            ->assertSee('aria-label="Gras"', false)
            ->assertSee('aria-label="Liste numérotée"', false)
            ->assertSee('name="description"', false)
            ->assertSee('name="galerie[]"', false)
            ->assertSee('Galerie photos')
            ->getContent();
        $this->assertMatchesRegularExpression('#<script[^>]+src="[^"]*editeur[^"]*\.js"#', $creation, 'Le script de l\'éditeur doit être chargé.');
        $this->assertMatchesRegularExpression('#<form method="POST" enctype="multipart/form-data"[^>]*entreprises#', $creation);

        $entreprise = Entreprise::create(['TITRE' => 'Fiche HTML', 'LIEN' => 'fiche-html', 'TYPE_ID' => 1]);
        Annuaire::create(['ENTREPRISE_ID' => $entreprise->ID, 'CLIENT' => 'NON', 'DESCRIPTION' => '<p>Texte <strong>gras</strong></p>']);

        $this->actingAs($admin)->get(route('admin.entreprises.edit', $entreprise->ID))
            ->assertOk()
            ->assertSee('&lt;p&gt;Texte &lt;strong&gt;gras&lt;/strong&gt;&lt;/p&gt;', false)
            ->assertSee('name="photos[]"', false)
            ->assertDontSee('name="galerie[]"', false);
    }
}
