<?php

namespace Tests\Feature\Site;

use App\Models\Entreprise;
use App\Models\News;
use App\Models\SourceNews;
use App\Models\SourceNewsWeb;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Str;

/**
 * La recherche des news passe par l'index FULLTEXT des titres (table entreprises), qui ne voit
 * que les données validées : troncature plutôt qu'une transaction annulée (comme RechercheTest).
 */
class RechercheNewsTest extends SiteTestCase
{
    use DatabaseTruncation;

    protected $tablesToTruncate = ['entreprises', 'news', 'source_news', 'source_news_web'];

    private function article(string $titre, string $date, string $source = 'Abidjan.net'): News
    {
        $s = SourceNewsWeb::firstOrCreate(['DESIGNATION' => $source], ['UTILISATEUR' => 1]);
        $e = Entreprise::create(['TITRE' => $titre, 'LIEN' => Str::slug($titre), 'TYPE_ID' => 2]);

        return News::create(['ENTREPRISE_ID' => $e->ID, 'CATEGORIE_ID' => 2, 'SOURCE_WEB_ID' => $s->ID, 'IMAGE' => 'article.jpg', 'RESUME' => 'Résumé de « '.$titre.' »', 'DATE_PARUTION' => $date]);
    }

    private function une(string $journal, string $date): News
    {
        $s = SourceNews::firstOrCreate(['DESIGNATION' => $journal], ['ACTIVATION' => 1]);
        $e = Entreprise::create(['TITRE' => $journal.' '.$date, 'LIEN' => Str::slug($journal.' '.$date), 'TYPE_ID' => 2]);

        return News::create(['ENTREPRISE_ID' => $e->ID, 'CATEGORIE_ID' => 3, 'TYPE_NEWS_ID' => 1, 'SOURCE_ID' => $s->ID, 'IMAGE' => 'une.jpg', 'DATE_PARUTION' => $date, 'RANG' => 1]);
    }

    public function test_la_barre_de_recherche_est_dans_les_pages_news(): void
    {
        $this->get('/news')->assertOk()->assertSee('action="'.route('news.recherche').'"', false)->assertSee('/news-suggestions', false);
        $this->get('/news-web')->assertOk()->assertSee('id="q-news"', false);
    }

    public function test_la_recherche_trouve_les_articles_par_leur_titre_les_plus_recents_d_abord(): void
    {
        $this->article('Le budget 2027 adopté par les députés', '2026-12-10');
        $this->article('Match de la CAN ce soir à Ebimpé', '2026-12-12');
        $this->article('Budget : les communes attendent leurs dotations', '2026-12-14', 'Fraternité Matin Web');

        $this->get('/news-recherche?q=budget')
            ->assertOk()
            ->assertSeeTextInOrder(['Budget : les communes attendent leurs dotations', 'Le budget 2027 adopté par les députés'])
            ->assertDontSeeText('Match de la CAN')
            ->assertSee('<mark class="rounded-sm bg-amber/45 text-inherit">Budget</mark>', false)
            ->assertSee('/news-web/le-budget-2027-adopte-par-les-deputes', false)
            ->assertSee('noindex', false);
    }

    public function test_la_recherche_trouve_les_unes_par_le_nom_du_journal_et_filtre_par_type(): void
    {
        $this->une('Fraternité Matin', '2026-12-15');
        $this->une('Le Patriote', '2026-12-15');
        $this->article('Fraternité et solidarité à Bouaké', '2026-12-13');

        $this->get('/news-recherche?q=fraternité')
            ->assertOk()
            ->assertSeeText('Une du journal')
            ->assertSee('/news/fraternite-matin-2026-12-15', false)
            ->assertSeeText('Fraternité et solidarité à Bouaké')
            ->assertDontSeeText('Le Patriote');

        $this->get('/news-recherche?q=fraternité&type=unes')
            ->assertOk()
            ->assertSee('/news/fraternite-matin-2026-12-15', false)
            ->assertDontSeeText('Fraternité et solidarité à Bouaké');

        $this->get('/news-recherche?q=fraternité&type=articles')
            ->assertOk()
            ->assertSeeText('Fraternité et solidarité à Bouaké')
            ->assertDontSee('/news/fraternite-matin-2026-12-15', false);
    }

    public function test_sans_resultat_ou_terme_trop_court(): void
    {
        $this->article('Le budget 2027 adopté', '2026-12-10');

        $this->get('/news-recherche?q=introuvable')->assertOk()->assertSeeText('Aucune news trouvée');
        $this->get('/news-recherche?q=b')->assertOk()->assertSeeText('Tapez au moins deux caractères');
        $this->get('/news-recherche')->assertOk()->assertSeeText('Rechercher dans les news');
    }

    public function test_les_propositions_pendant_la_saisie(): void
    {
        $this->article('Le budget 2027 adopté', '2026-12-10', 'Abidjan.net');
        $this->une('Fraternité Matin', '2026-12-15');

        $this->getJson('/news-suggestions?q=budget')
            ->assertOk()
            ->assertJsonPath('articles.0.titre', 'Le budget 2027 adopté')
            ->assertJsonPath('articles.0.source', 'Abidjan.net')
            ->assertJsonPath('articles.0.url', route('news.article', 'le-budget-2027-adopte'))
            ->assertJsonPath('unes', [])
            ->assertJsonPath('tout', route('news.recherche', ['q' => 'budget']));

        $this->getJson('/news-suggestions?q=fraternité')
            ->assertOk()
            ->assertJsonPath('unes.0.titre', 'Fraternité Matin')
            ->assertJsonPath('unes.0.url', route('news.une', 'fraternite-matin-2026-12-15'));

        $this->getJson('/news-suggestions?q=b')->assertOk()->assertExactJson(['articles' => [], 'unes' => [], 'tout' => null]);
    }
}
