<?php

namespace Tests\Feature\Api;

use App\Models\Contact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\SentMessage;

/** « Inscrire mon entreprise » (POST /souscription) et « Nous contacter » (POST /contact) depuis l'application. */
class FormulairesApiTest extends ApiTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // "contacts" est une table MyISAM héritée : les transactions de test ne l'annulent pas.
        Contact::query()->delete();
    }

    /** @return list<SentMessage> */
    private function emailsEnvoyes(): array
    {
        return Mail::mailer('array')->getSymfonyTransport()->messages()->all();
    }

    public function test_souscription_enregistree_comme_sur_le_site(): void
    {
        $this->postJson('/api/v1/souscription', [
            'entreprise' => 'Quincaillerie Bon Prix', 'activite' => 'Quincaillerie',
            'nom' => 'Traoré', 'telephone' => '0102030405', 'email' => 'tb@exemple.ci', 'formule' => 'pro',
            'message' => 'Rappelez-moi le matin.',
        ])
            ->assertCreated()
            ->assertExactJson(['message' => 'Merci ! Votre demande est enregistrée, un conseiller Pratik vous rappelle sous 48 h ouvrées.']);

        $contact = Contact::firstOrFail();
        $this->assertSame('Souscription', $contact->categorie);
        $this->assertSame('Inscription : Quincaillerie Bon Prix', $contact->objet);
        $this->assertSame('0102030405', $contact->contact);
        $this->assertSame("Entreprise : Quincaillerie Bon Prix\nActivité : Quincaillerie\nCommune : —\nFormule souhaitée : Pro (mise en avant)\n\nRappelez-moi le matin.", $contact->message);

        // L'équipe Pratik est prévenue par e-mail (envoyé après la réponse).
        $emails = $this->emailsEnvoyes();
        $this->assertCount(1, $emails);
        $this->assertStringContainsString('depuis l\'application mobile Pratik', $emails[0]->getOriginalMessage()->getTextBody());
        $this->assertSame(config('pratik.contact.email'), $emails[0]->getOriginalMessage()->getTo()[0]->getAddress());
    }

    public function test_souscription_validation_en_francais(): void
    {
        $this->postJson('/api/v1/souscription', ['email' => 'pas-un-email', 'formule' => 'premium'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['entreprise', 'activite', 'nom', 'telephone', 'email', 'formule'])
            ->assertJsonPath('errors.entreprise.0', 'Le champ nom de l\'entreprise est obligatoire.')
            ->assertJsonPath('errors.activite.0', 'Le champ activité est obligatoire.')
            ->assertJsonPath('errors.telephone.0', 'Le champ téléphone est obligatoire.');

        $this->assertSame(0, Contact::count());
    }

    public function test_contact_enregistre_comme_sur_le_site(): void
    {
        $this->postJson('/api/v1/contact', ['nom' => 'Yao', 'email' => 'yao@exemple.ci', 'objet' => 'Correction de fiche', 'message' => 'Notre numéro a changé.'])
            ->assertCreated()
            ->assertExactJson(['message' => 'Message envoyé. Nous vous répondons dès que possible.']);

        $this->assertDatabaseHas('contacts', [
            'nom' => 'Yao', 'contact' => null, 'email' => 'yao@exemple.ci', 'objet' => 'Correction de fiche',
            'message' => 'Notre numéro a changé.', 'categorie' => 'Contact',
        ]);
        $this->assertCount(1, $this->emailsEnvoyes());
    }

    public function test_contact_validation(): void
    {
        $this->postJson('/api/v1/contact', ['nom' => 'Yao', 'email' => 'faux', 'telephone' => str_repeat('1', 60)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'objet', 'message', 'telephone'])
            ->assertJsonMissingValidationErrors(['nom'])
            ->assertJsonPath('errors.objet.0', 'Le champ objet est obligatoire.');

        $this->assertSame(0, Contact::count());
    }

    public function test_formulaires_limites_a_5_envois_par_minute(): void
    {
        foreach (['api.souscription', 'api.contact'] as $route) {
            $this->assertContains('throttle:formulaires', app('router')->getRoutes()->getByName($route)->gatherMiddleware());
        }

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/contact', [])->assertUnprocessable();
        }
        $this->postJson('/api/v1/contact', [])->assertTooManyRequests();
    }
}
