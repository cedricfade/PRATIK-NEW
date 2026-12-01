<?php

namespace Tests\Feature\Api;

use App\Support\PagesLegales;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;

/** Pages légales (GET /pages/{slug}) : mêmes textes que les pages du site, en texte brut. */
class PagesLegalesApiTest extends ApiTestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, string}> */
    public static function pages(): array
    {
        return [
            'conditions d\'utilisation' => ['conditions-utilisation', '/conditions-utilisation'],
            'confidentialité' => ['confidentialite', '/regles-de-confidentialite'],
        ];
    }

    #[DataProvider('pages')]
    public function test_le_texte_est_celui_de_la_page_du_site(string $slug, string $urlSite): void
    {
        $reponse = $this->getJson('/api/v1/pages/'.$slug)
            ->assertOk()
            ->assertHeader('Cache-Control')
            ->assertJsonPath('data.slug', $slug)
            ->assertJsonPath('data.mis_a_jour', '2023-10-11')
            ->assertJsonStructure(['data' => ['slug', 'titre', 'mis_a_jour', 'introduction', 'sections' => [['titre', 'paragraphes', 'liste']]]]);
        $page = $reponse->json('data');

        $this->assertStringNotContainsString('<', $reponse->getContent(), 'Pas de HTML dans les textes.');
        $this->assertStringContainsString(config('pratik.contact.email'), $reponse->getContent());

        // Texte de l'article sur le site, bloc par bloc : introduction, titres, paragraphes, puces.
        $html = $this->get($urlSite)->assertOk()->getContent();
        $document = HTMLDocument::createFromString($html, LIBXML_NOERROR);
        $site = [];
        foreach ($document->querySelector('article.prose-pratik')->children as $element) {
            match ($element->tagName) {
                'UL' => array_push($site, ...array_map(fn ($li) => $this->texte($li->textContent), iterator_to_array($element->children))),
                'DIV' => null, // encadré « SIEC — Pratik » de la mise en page
                default => $site[] = $this->texte($element->textContent),
            };
        }

        $api = [$page['introduction']];
        foreach ($page['sections'] as $section) {
            $api[] = $section['titre'];
            foreach ($section['blocs'] as $bloc) {
                array_push($api, ...($bloc['type'] === 'liste' ? $bloc['elements'] : [$bloc['texte']]));
            }

            // « paragraphes » et « liste » reprennent les mêmes textes que « blocs ».
            $this->assertSame(collect($section['blocs'])->where('type', 'paragraphe')->pluck('texte')->values()->all(), $section['paragraphes']);
            $this->assertSame(collect($section['blocs'])->where('type', 'liste')->pluck('elements')->flatten()->all(), $section['liste']);
        }

        $this->assertSame($site, $api);
        $this->assertSame($page['titre'], $this->texte($document->querySelector('h1')->textContent));
        $this->assertStringContainsString('dernière mise à jour le '.PagesLegales::dateLongue($page['mis_a_jour']), $this->texte($document->body->textContent));
    }

    public function test_liens_en_texte_brut_dans_l_application_et_cliquables_sur_le_site(): void
    {
        $this->getJson('/api/v1/pages/conditions-utilisation')
            ->assertOk()
            ->assertJsonPath('data.titre', 'Conditions d\'utilisation')
            ->assertJsonPath('data.sections.0.titre', '1. Acceptation des conditions')
            ->assertJsonPath('data.sections.3.paragraphes.0', 'Nous collectons des données personnelles conformément à notre politique de confidentialité. En utilisant Pratik, vous consentez à la collecte et à l\'utilisation de vos données conformément à cette politique.')
            ->assertJsonPath('data.sections.8.paragraphes.1', 'Pour toute question, écrivez-nous à infopratik2@gmail.com.')
            ->assertJsonPath('data.sections.1.paragraphes', []);

        $this->get('/conditions-utilisation')
            ->assertOk()
            ->assertSee('<a href="'.route('confidentialite').'">politique de confidentialité</a>', false)
            ->assertSee('<a href="mailto:infopratik2@gmail.com">infopratik2@gmail.com</a>', false);
    }

    public function test_page_inconnue_et_route_limitee(): void
    {
        $this->getJson('/api/v1/pages/mentions-legales')->assertNotFound()->assertJsonPath('message', 'Page introuvable.');
        $this->assertContains('throttle:api', app('router')->getRoutes()->getByName('api.page')->gatherMiddleware());
    }

    private function texte(string $texte): string
    {
        return trim(preg_replace('/\s+/u', ' ', $texte));
    }
}
