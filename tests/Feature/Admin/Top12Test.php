<?php

namespace Tests\Feature\Admin;

use App\Models\Annuaire;
use App\Models\CategorieAnnuaire;
use App\Models\Entreprise;
use App\Models\SousCategorie;
use App\Models\ThematiqueAnnuaire;
use App\Support\Top12;
use Illuminate\Support\Str;

class Top12Test extends AdminTestCase
{
    private SousCategorie $sous;

    protected function setUp(): void
    {
        parent::setUp();
        $categorie = CategorieAnnuaire::create(['DESIGNATION' => 'Auto - Moto', 'LIEN' => 'auto-moto']);
        $this->sous = SousCategorie::create(['CATEGORIE_ID' => $categorie->ID, 'DESIGNATION' => 'Pièces auto', 'LIEN' => 'pieces-auto', 'ACTIVATION' => 1]);
    }

    private function vip(string $titre, int $vip = 1): Entreprise
    {
        $e = Entreprise::create(['TITRE' => $titre, 'LIEN' => Str::slug($titre), 'TYPE_ID' => 1]);
        Annuaire::create(['ENTREPRISE_ID' => $e->ID, 'CLIENT' => 'OUI', 'VIP' => $vip]);
        ThematiqueAnnuaire::create(['ENTREPRISE_ID' => $e->ID, 'CATEGORIE_ID' => $this->sous->CATEGORIE_ID, 'SOUS_CATEGORIE_ID' => $this->sous->ID]);

        return $e;
    }

    private function rang(Entreprise $e): ?int
    {
        $rang = ThematiqueAnnuaire::where('ENTREPRISE_ID', $e->ID)->where('SOUS_CATEGORIE_ID', $this->sous->ID)->value('RANG_TOP12');

        return $rang === null ? null : (int) $rang;
    }

    public function test_classer_le_top_12_depuis_la_rubrique(): void
    {
        $admin = $this->admin();
        $alpha = $this->vip('Alpha Pièces');
        $beta = $this->vip('Bêta Pièces');
        $gamma = $this->vip('Gamma Pièces');
        $this->vip('Delta Pas VIP', 0);

        // Premier affichage : le tirage est mis en cache.
        $this->get('/annuaire/auto-moto/pieces-auto')->assertOk();
        $cleAvant = Top12::cle($this->sous->ID);

        $this->actingAs($admin)->get(route('admin.sous-categories.edit', $this->sous->ID))
            ->assertOk()
            ->assertSee('TOP 12 · classement')
            ->assertSee('Gamma Pièces')
            ->assertDontSee('Delta Pas VIP');

        $this->actingAs($admin)->put(route('admin.sous-categories.top12', $this->sous->ID), ['rangs' => [$gamma->ID => 1, $alpha->ID => 2, $beta->ID => '']])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame([1, 2, null], [$this->rang($gamma), $this->rang($alpha), $this->rang($beta)]);
        // Le classement change aussitôt sur le site (nouveau tirage).
        $this->assertNotSame($cleAvant, Top12::cle($this->sous->ID));
        $this->get('/annuaire/auto-moto/pieces-auto')->assertSeeInOrder(['Gamma Pièces', 'Alpha Pièces', 'Bêta Pièces', 'Toutes les entreprises', 'Delta Pas VIP']);

        // Une même place pour deux entreprises : refusé, rien ne change.
        $this->actingAs($admin)->put(route('admin.sous-categories.top12', $this->sous->ID), ['rangs' => [$alpha->ID => 1, $beta->ID => 1]])
            ->assertSessionHas('error');
        $this->assertSame([1, 2, null], [$this->rang($gamma), $this->rang($alpha), $this->rang($beta)]);

        // Place hors limites : refusée.
        $this->actingAs($admin)->put(route('admin.sous-categories.top12', $this->sous->ID), ['rangs' => [$alpha->ID => 13]])
            ->assertSessionHasErrors('rangs.'.$alpha->ID);
    }

    public function test_donner_une_place_depuis_la_fiche_entreprise(): void
    {
        $admin = $this->admin();
        $alpha = $this->vip('Alpha Pièces');
        $beta = $this->vip('Bêta Pièces');
        $ancien = $this->vip('Ancien Client', 0);
        $tAlpha = ThematiqueAnnuaire::where('ENTREPRISE_ID', $alpha->ID)->first();
        $tBeta = ThematiqueAnnuaire::where('ENTREPRISE_ID', $beta->ID)->first();
        // Une fiche qui n'est plus VIP a gardé la place n°3 : elle la libère sans bloquer personne.
        ThematiqueAnnuaire::where('ENTREPRISE_ID', $ancien->ID)->update(['RANG_TOP12' => 3]);

        $this->actingAs($admin)->get(route('admin.entreprises.edit', [$alpha->ID, 'onglet' => 'thematiques']))
            ->assertOk()
            ->assertSee('Place n°12');

        $this->actingAs($admin)->patch(route('admin.entreprises.thematiques.update', [$alpha->ID, $tAlpha->ID]), ['rang' => 1])
            ->assertRedirect(route('admin.entreprises.edit', [$alpha->ID, 'onglet' => 'thematiques']))
            ->assertSessionHas('success');
        $this->assertSame(1, $this->rang($alpha));

        // Place déjà prise par une autre fiche VIP de la rubrique : refusé.
        $this->actingAs($admin)->patch(route('admin.entreprises.thematiques.update', [$beta->ID, $tBeta->ID]), ['rang' => 1])
            ->assertSessionHas('error');
        $this->assertNull($this->rang($beta));

        $this->actingAs($admin)->patch(route('admin.entreprises.thematiques.update', [$beta->ID, $tBeta->ID]), ['rang' => 3])
            ->assertSessionHas('success');
        $this->assertSame(3, $this->rang($beta));
        $this->assertNull($this->rang($ancien));

        // Libérer une place.
        $this->actingAs($admin)->patch(route('admin.entreprises.thematiques.update', [$alpha->ID, $tAlpha->ID]), ['rang' => ''])
            ->assertSessionHas('success');
        $this->assertNull($this->rang($alpha));

        // Le rattachement d'une autre entreprise : introuvable.
        $this->actingAs($admin)->patch(route('admin.entreprises.thematiques.update', [$beta->ID, $tAlpha->ID]), ['rang' => 2])
            ->assertNotFound();
    }
}
