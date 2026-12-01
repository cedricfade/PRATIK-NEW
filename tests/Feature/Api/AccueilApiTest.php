<?php

namespace Tests\Feature\Api;

use App\Models\Annuaire;
use App\Models\Entreprise;
use App\Models\ParametreSite;
use App\Models\Publicite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccueilApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_accueil_renvoie_hero_chiffres_et_listes(): void
    {
        ParametreSite::enregistrer(['hero.accueil.titre' => 'Tout Abidjan,', 'hero.accueil.titre_accent' => 'en un clic.']);

        $this->getJson('/api/v1/accueil')
            ->assertOk()
            ->assertJsonPath('data.hero.titre', 'Tout Abidjan,')
            ->assertJsonPath('data.hero.titre_accent', 'en un clic.')
            ->assertJsonPath('data.hero.affichage', 'photo')
            ->assertJsonStructure(['data' => [
                'hero' => ['image_url', 'surtitre', 'voile', 'cadrage'],
                'hero_immobilier' => ['image_url', 'titre'],
                'chiffres' => ['entreprises', 'biens', 'pharmacies', 'visiteurs', 'afficher'],
                'partenaires', 'derniers_biens', 'plus_suivies', 'unes', 'nos_partenaires',
            ]]);
    }

    public function test_entreprises_les_plus_suivies_et_nos_partenaires(): void
    {
        foreach ([['Client Moyen', 500, 0, 1, 'moyen.png'], ['Client Star', 9000, 1000, 1, 'star.png'], ['Pas Client', 99999, 0, 0, 'pas.png']] as [$titre, $vues, $bonus, $vip, $logo]) {
            $e = Entreprise::create(['TITRE' => $titre, 'LIEN' => str($titre)->slug(), 'TYPE_ID' => 1, 'COMPTEUR' => $vues, 'VUES_BONUS' => $bonus]);
            Annuaire::create(['ENTREPRISE_ID' => $e->ID, 'VIP' => $vip, 'LOGO' => $logo, 'CLIENT' => $vip ? 'OUI' : 'NON']);
        }
        Publicite::create(['format' => 'partenaire', 'page' => 'accueil', 'titre' => 'Banque Partenaire', 'image' => 'banque.png', 'lien' => 'https://banque.ci', 'actif' => true]);
        Publicite::create(['format' => 'partenaire', 'page' => 'immobilier', 'titre' => 'Partenaire Immo', 'image' => 'immo.png', 'actif' => true]);

        $this->getJson('/api/v1/accueil')
            ->assertOk()
            ->assertJsonCount(2, 'data.plus_suivies')
            ->assertJsonPath('data.plus_suivies.0.titre', 'Client Star')
            ->assertJsonPath('data.plus_suivies.0.vues', 10000)
            ->assertJsonPath('data.plus_suivies.1.titre', 'Client Moyen')
            ->assertJsonCount(1, 'data.nos_partenaires')
            ->assertJsonPath('data.nos_partenaires.0.titre', 'Banque Partenaire');
    }
}
