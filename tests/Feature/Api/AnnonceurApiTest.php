<?php

namespace Tests\Feature\Api;

use App\Models\Annuaire;
use App\Models\Entreprise;
use App\Models\Statistique;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

/** Page d'un annonceur immobilier (GET /immobilier/annonceurs/{lien}) et filtre ?annonceur= des biens. */
class AnnonceurApiTest extends ApiTestCase
{
    use RefreshDatabase;

    public function test_page_annonceur_type_compteurs_et_coordonnees(): void
    {
        $cocody = $this->commune('Cocody', 9);
        $pro = $this->pro();
        Entreprise::whereKey($pro->entreprise_id)->update(['LIEN' => 'moolio-test', 'COMMUNE_ID' => $cocody->ID]);
        Annuaire::where('ENTREPRISE_ID', $pro->entreprise_id)->update([
            'LOGO' => 'logo-moolio.jpg',
            'TEL_1' => '27 22 00 00 00',
            'CEL_1' => '07 07 07 07 07',
            'EMAIL_1' => 'contact@moolio.ci',
            'WHATSAPP' => '0707070707',
            'SITE' => 'www.moolio.ci',
            'ADRESSE' => 'Riviera 3',
            'DESCRIPTION' => '<p style="color:red">Promoteur <strong>agréé</strong>&nbsp;depuis 2010.</p><ul><li>Villas</li><li>Duplex &amp; terrains</li></ul><script>x()</script>',
        ]);
        $this->bien($pro, ['TYPE_IMMOBILIER_ID' => 3, 'LUXE' => 'OUI']);
        $this->bien($pro, ['TYPE_IMMOBILIER_ID' => 3]);
        $this->bien($pro, ['TYPE_IMMOBILIER_ID' => 1]);
        $this->bien($pro, ['TYPE_IMMOBILIER_ID' => 3, 'VALIDATION' => 'NON']);

        $reponse = $this->getJson('/api/v1/immobilier/annonceurs/moolio-test')->assertOk();

        $this->assertSame([
            'id', 'entreprise_id', 'nom', 'lien', 'logo_url', 'commune', 'telephones', 'emails', 'nombre_biens',
            'type', 'type_libelle', 'description', 'adresse', 'whatsapp', 'site', 'nombre_ventes', 'nombre_locations', 'nombre_luxe',
        ], array_slice(array_keys($reponse->json('data')), 0, 18));

        $reponse
            ->assertJsonPath('data.id', $pro->id)
            ->assertJsonPath('data.entreprise_id', $pro->entreprise_id)
            ->assertJsonPath('data.lien', 'moolio-test')
            ->assertJsonPath('data.logo_url', url('/images/Logos/logo-moolio.jpg'))
            ->assertJsonPath('data.commune.lien', 'cocody')
            ->assertJsonPath('data.telephones', ['27 22 00 00 00', '07 07 07 07 07'])
            ->assertJsonPath('data.emails', ['contact@moolio.ci'])
            ->assertJsonPath('data.nombre_biens', 3)
            ->assertJsonPath('data.nombre_ventes', 2)
            ->assertJsonPath('data.nombre_locations', 1)
            ->assertJsonPath('data.nombre_luxe', 1)
            ->assertJsonPath('data.type', 'promoteur')
            ->assertJsonPath('data.type_libelle', 'Promoteur immobilier')
            ->assertJsonPath('data.description', "Promoteur agréé depuis 2010.\n• Villas\n• Duplex & terrains")
            ->assertJsonPath('data.adresse', 'Riviera 3')
            ->assertJsonPath('data.whatsapp', '0707070707')
            ->assertJsonPath('data.site', 'https://www.moolio.ci');

        // Les premiers champs sont ceux de la liste des annonceurs.
        $liste = $this->getJson('/api/v1/immobilier/annonceurs')->assertOk()->json('data.0');
        $this->assertSame($liste, array_intersect_key($reponse->json('data'), $liste));

        // Visite comptée comme sur le site… sauf quand l'annonceur regarde sa propre page.
        $this->assertSame(1, (int) Entreprise::whereKey($pro->entreprise_id)->value('COMPTEUR'));
        $this->getJson('/api/v1/immobilier/annonceurs/moolio-test', $this->enTetes($pro))->assertOk();
        $this->assertSame(1, (int) Entreprise::whereKey($pro->entreprise_id)->value('COMPTEUR'));
        $this->assertSame(1, (int) Statistique::where('ENTREPRISE_ID', $pro->entreprise_id)->where('TYPE_STAT', Statistique::VUE)->value('STATS'));
    }

    public function test_type_selon_les_annonces_et_comptes_d_une_meme_societe(): void
    {
        $agence = $this->pro();
        $collegue = User::factory()->create(['role_id' => config('pratik.roles.immobilier'), 'entreprise_id' => $agence->entreprise_id, 'active' => 1]);
        $this->bien($agence, ['TYPE_IMMOBILIER_ID' => 1]);
        $this->bien($collegue, ['TYPE_IMMOBILIER_ID' => 2]);
        $this->bien($collegue, ['TYPE_IMMOBILIER_ID' => 4]);
        $lien = Entreprise::whereKey($agence->entreprise_id)->value('LIEN');

        // Toutes les annonces des comptes de la société ; « id » = le compte qui en publie le plus.
        $this->getJson('/api/v1/immobilier/annonceurs/'.$lien)
            ->assertOk()
            ->assertJsonPath('data.id', $collegue->id)
            ->assertJsonPath('data.nombre_biens', 3)
            ->assertJsonPath('data.type', 'agence')
            ->assertJsonPath('data.type_libelle', 'Agence immobilière');

        $amenageur = $this->pro();
        $this->bien($amenageur, ['TYPE_IMMOBILIER_ID' => 4]);
        $this->getJson('/api/v1/immobilier/annonceurs/'.Entreprise::whereKey($amenageur->entreprise_id)->value('LIEN'))
            ->assertOk()
            ->assertJsonPath('data.type', 'amenageur')
            ->assertJsonPath('data.type_libelle', 'Aménageur foncier');
    }

    public function test_annonceur_sans_annonce_en_ligne(): void
    {
        $pro = $this->pro();
        $this->bien($pro, ['VALIDATION' => 'NON']);

        $this->getJson('/api/v1/immobilier/annonceurs/'.Entreprise::whereKey($pro->entreprise_id)->value('LIEN'))
            ->assertOk()
            ->assertJsonPath('data.nombre_biens', 0)
            ->assertJsonPath('data.type', null)
            ->assertJsonPath('data.type_libelle', null)
            ->assertJsonPath('data.description', null);
    }

    public function test_lien_qui_n_est_pas_celui_d_un_annonceur_renvoie_404(): void
    {
        // Fiche de l'annuaire rattachée à aucun compte : pas un annonceur.
        $this->entreprise(['TITRE' => 'Boulangerie', 'LIEN' => 'boulangerie']);

        $this->getJson('/api/v1/immobilier/annonceurs/boulangerie')->assertNotFound()->assertJsonPath('message', 'Annonceur introuvable.');
        $this->getJson('/api/v1/immobilier/annonceurs/inconnu')->assertNotFound()->assertJsonPath('message', 'Annonceur introuvable.');
    }

    public function test_filtre_des_biens_par_annonceur(): void
    {
        $agence = $this->pro();
        $collegue = User::factory()->create(['role_id' => config('pratik.roles.immobilier'), 'entreprise_id' => $agence->entreprise_id, 'active' => 1]);
        $autre = $this->pro();
        $this->bien($agence, ['TYPE_IMMOBILIER_ID' => 1], ['TITRE' => 'Studio à louer']);
        $this->bien($collegue, ['TYPE_IMMOBILIER_ID' => 2], ['TITRE' => 'Villa du collègue']);
        $this->bien($agence, ['VALIDATION' => 'NON'], ['TITRE' => 'Brouillon']);
        $this->bien($autre, [], ['TITRE' => 'Villa d\'une autre agence']);
        $lien = Entreprise::whereKey($agence->entreprise_id)->value('LIEN');

        $this->getJson('/api/v1/immobilier/biens')->assertOk()->assertJsonPath('meta.total', 3);

        $titres = collect($this->getJson('/api/v1/immobilier/biens?annonceur='.$lien)->assertOk()->assertJsonPath('meta.total', 2)->json('data'))->pluck('titre')->sort()->values()->all();
        $this->assertSame(['Studio à louer', 'Villa du collègue'], $titres);

        // Combinable avec les autres filtres.
        $this->getJson('/api/v1/immobilier/biens?annonceur='.$lien.'&transaction=location')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.titre', 'Studio à louer');

        // Lien inconnu ou qui n'est pas celui d'un annonceur : liste vide, pas d'erreur.
        $this->entreprise(['LIEN' => 'fiche-annuaire']);
        $this->getJson('/api/v1/immobilier/biens?annonceur=inconnu')->assertOk()->assertJsonPath('meta.total', 0)->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/immobilier/biens?annonceur=fiche-annuaire')->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_la_fiche_d_un_bien_donne_le_lien_de_la_page_annonceur(): void
    {
        $pro = $this->pro();
        $bien = $this->bien($pro);
        $lien = Entreprise::whereKey($pro->entreprise_id)->value('LIEN');

        $this->getJson('/api/v1/immobilier/biens/'.$bien->entreprise->LIEN)->assertOk()->assertJsonPath('data.annonceur.lien', $lien);
        $this->getJson('/api/v1/immobilier/annonceurs/'.$lien)->assertOk();
    }

    public function test_route_limitee(): void
    {
        $this->assertContains('throttle:api', app('router')->getRoutes()->getByName('api.immobilier.annonceur')->gatherMiddleware());
    }
}
