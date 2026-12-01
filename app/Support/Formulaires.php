<?php

namespace App\Support;

use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Formulaires « Se faire connaître » (inscription d'entreprise) et « Contact » adressés à l'équipe
 * Pratik, communs au site (Site\FormulaireController) et à l'application (Api\V1\FormulaireController) :
 * mêmes règles de validation, même enregistrement (table contacts), même e-mail à l'équipe.
 */
class Formulaires
{
    public const CONFIRMATION_SOUSCRIPTION = 'Merci ! Votre demande est enregistrée, un conseiller Pratik vous rappelle sous 48 h ouvrées.';

    public const CONFIRMATION_CONTACT = 'Message envoyé. Nous vous répondons dès que possible.';

    /** @return array<string, mixed> */
    public static function validerSouscription(Request $request): array
    {
        return $request->validate([
            'entreprise' => ['required', 'string', 'max:200'],
            'activite' => ['required', 'string', 'max:300'],
            'commune' => ['nullable', 'string', 'max:100'],
            'nom' => ['required', 'string', 'max:100'],
            'telephone' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:100'],
            'formule' => ['nullable', 'in:gratuite,pro'],
            'message' => ['nullable', 'string', 'max:3000'],
        ], [], ['entreprise' => "nom de l'entreprise", 'activite' => 'activité', 'telephone' => 'téléphone']);
    }

    /** @return array<string, mixed> */
    public static function validerContact(Request $request): array
    {
        return $request->validate([
            'nom' => ['required', 'string', 'max:100'],
            'telephone' => ['nullable', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:100'],
            'objet' => ['required', 'string', 'max:250'],
            'message' => ['required', 'string', 'max:3000'],
        ], [], ['telephone' => 'téléphone']);
    }

    /** @param  array<string, mixed>  $data  données validées par validerSouscription() */
    public static function enregistrerSouscription(array $data, bool $depuisApplication = false): void
    {
        $message = "Entreprise : {$data['entreprise']}\nActivité : {$data['activite']}\nCommune : ".(($data['commune'] ?? null) ?: '—')
            ."\nFormule souhaitée : ".(($data['formule'] ?? '') === 'pro' ? 'Pro (mise en avant)' : 'Fiche gratuite')
            .(filled($data['message'] ?? null) ? "\n\n".$data['message'] : '');

        self::enregistrer([
            'nom' => $data['nom'],
            'contact' => $data['telephone'],
            'email' => $data['email'],
            'objet' => 'Inscription : '.$data['entreprise'],
            'message' => $message,
            'categorie' => 'Souscription',
        ], $depuisApplication);
    }

    /** @param  array<string, mixed>  $data  données validées par validerContact() */
    public static function enregistrerContact(array $data, bool $depuisApplication = false): void
    {
        self::enregistrer([
            'nom' => $data['nom'],
            'contact' => $data['telephone'] ?? null,
            'email' => $data['email'],
            'objet' => $data['objet'],
            'message' => $data['message'],
            'categorie' => 'Contact',
        ], $depuisApplication);
    }

    private static function enregistrer(array $champs, bool $depuisApplication): void
    {
        Contact::create($champs + ['date' => now()->toDateString(), 'heure' => now()->format('H:i:s')]);

        $envoyer = function () use ($champs, $depuisApplication) {
            try {
                Mail::raw(
                    "Nouveau message ({$champs['categorie']}) ".($depuisApplication ? "depuis l'application mobile Pratik" : 'sur pratik-ci.com')
                    ."\n\nDe : {$champs['nom']}\nTéléphone : ".($champs['contact'] ?: '—')
                    ."\nE-mail : {$champs['email']}\nObjet : {$champs['objet']}\n\n{$champs['message']}",
                    fn ($m) => $m->to(config('pratik.contact.email'))->replyTo($champs['email'], $champs['nom'])->subject('[Pratik] '.$champs['objet']),
                );
            } catch (\Throwable $e) {
                Log::warning('Notification e-mail du formulaire impossible : '.$e->getMessage());
            }
        };

        // Depuis l'application, l'e-mail part après la réponse (comme les autres formulaires de l'API) :
        // l'utilisateur n'attend pas le serveur d'e-mail. Le message est déjà enregistré.
        $depuisApplication ? dispatch($envoyer)->afterResponse() : $envoyer();
    }
}
