<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Textes des pages légales — source unique pour le site (site/pages/_legal.blade.php) et
 * l'application (GET /api/v1/pages/{slug}) : modifier un texte ici le change partout.
 *
 * Chaque section est une suite de blocs : une chaîne = un paragraphe, un tableau = une liste à
 * puces. Un lien s'écrit « [texte](url) » : balise <a> sur le site, texte seul dans l'application.
 */
class PagesLegales
{
    /** Slug de l'API => nom de la route de la page sur le site. */
    public const ROUTES = [
        'conditions-utilisation' => 'cgu',
        'confidentialite' => 'confidentialite',
    ];

    private const EN_VIGUEUR = '2023-10-01';

    private const MISE_A_JOUR = '2023-10-11';

    /**
     * @return array{slug: string, titre: string, titre_seo: string, description_seo: string, en_vigueur: string, mis_a_jour: string, introduction: string, sections: list<array{titre: string, blocs: list<string|list<string>>}>}|null
     */
    public static function page(string $slug): ?array
    {
        $contenu = match ($slug) {
            'conditions-utilisation' => self::conditionsUtilisation(),
            'confidentialite' => self::confidentialite(),
            default => null,
        };

        if (! $contenu) {
            return null;
        }

        return ['slug' => $slug] + $contenu + ['en_vigueur' => self::EN_VIGUEUR, 'mis_a_jour' => self::MISE_A_JOUR];
    }

    /** Paragraphe ou puce en HTML (texte échappé, liens « [texte](url) » en <a>). */
    public static function html(string $texte): string
    {
        return preg_replace('/\[([^\]]+)\]\(([^)\s]+)\)/', '<a href="$2">$1</a>', e($texte));
    }

    /** Paragraphe ou puce en texte brut : un lien garde seulement son texte. */
    public static function texte(string $texte): string
    {
        return preg_replace('/\[([^\]]+)\]\(([^)\s]+)\)/', '$1', $texte);
    }

    /** « 1er octobre 2023 », « 11 octobre 2023 ». */
    public static function dateLongue(string $date): string
    {
        $d = Carbon::parse($date)->locale('fr');

        return ($d->day === 1 ? '1er' : $d->day).' '.$d->translatedFormat('F Y');
    }

    private static function conditionsUtilisation(): array
    {
        $email = config('pratik.contact.email');

        return [
            'titre' => 'Conditions d\'utilisation',
            'titre_seo' => 'Conditions générales d\'utilisation',
            'description_seo' => 'Conditions générales d\'utilisation du site pratik-ci.com et de l\'application mobile Pratik-CI.',
            'introduction' => 'Bienvenue sur Pratik (site pratik-ci.com et application mobile « Pratik-CI »). Veuillez lire attentivement les présentes conditions avant d\'utiliser nos services.',
            'sections' => [
                ['titre' => 'Acceptation des conditions', 'blocs' => [
                    'En utilisant Pratik, vous acceptez de vous conformer aux présentes conditions. Si vous ne les acceptez pas, veuillez cesser d\'utiliser le service.',
                ]],
                ['titre' => 'Utilisation autorisée', 'blocs' => [
                    [
                        'Vous devez avoir au moins 13 ans pour utiliser Pratik.',
                        'Vous ne pouvez pas utiliser le service à des fins illégales, abusives ou frauduleuses.',
                        'Vous ne pouvez pas copier, modifier, distribuer ou reproduire le contenu de Pratik sans autorisation.',
                    ],
                ]],
                ['titre' => 'Propriété intellectuelle', 'blocs' => [
                    'Tous les droits de propriété intellectuelle relatifs à Pratik (notamment droits d\'auteur, marques et bases de données) sont la propriété exclusive de SIEC. Vous ne pouvez pas les utiliser sans autorisation écrite.',
                ]],
                ['titre' => 'Confidentialité des données', 'blocs' => [
                    'Nous collectons des données personnelles conformément à notre [politique de confidentialité]('.route('confidentialite').'). En utilisant Pratik, vous consentez à la collecte et à l\'utilisation de vos données conformément à cette politique.',
                ]],
                ['titre' => 'Responsabilités de l\'utilisateur', 'blocs' => [
                    [
                        'Vous ne devez pas harceler, menacer ou nuire à d\'autres utilisateurs.',
                        'Vous ne devez pas tenter de pirater le service ni d\'accéder à des comptes sans autorisation.',
                        'Vous êtes responsable de la confidentialité de votre compte et de votre mot de passe.',
                    ],
                ]],
                ['titre' => 'Résiliation du compte', 'blocs' => [
                    'Nous nous réservons le droit de suspendre ou de résilier votre compte en cas de violation des présentes conditions ou pour tout autre motif légitime.',
                ]],
                ['titre' => 'Modification des conditions', 'blocs' => [
                    'Nous pouvons modifier ces conditions à tout moment. Les modifications entrent en vigueur dès leur publication. Il vous appartient de les consulter régulièrement.',
                ]],
                ['titre' => 'Limitation de responsabilité', 'blocs' => [
                    'Les informations de l\'annuaire et des pharmacies de garde sont fournies à titre indicatif. Nous ne sommes pas responsables des dommages ou pertes liés à l\'utilisation du service, que vous utilisez à vos propres risques.',
                ]],
                ['titre' => 'Droit applicable et juridiction', 'blocs' => [
                    'Les présentes conditions sont régies par le droit ivoirien. Tout litige relève de la compétence exclusive des tribunaux d\'Abidjan.',
                    'Pour toute question, écrivez-nous à ['.$email.'](mailto:'.$email.').',
                ]],
            ],
        ];
    }

    private static function confidentialite(): array
    {
        $email = config('pratik.contact.email');

        return [
            'titre' => 'Politique de confidentialité',
            'titre_seo' => 'Politique de confidentialité',
            'description_seo' => 'Comment Pratik collecte, utilise et protège vos données personnelles, y compris votre position pour les pharmacies de garde.',
            'introduction' => 'Nous nous engageons à protéger votre vie privée et la sécurité de vos données personnelles. Cette politique explique quelles informations nous collectons, comment nous les utilisons et comment nous les protégeons.',
            'sections' => [
                ['titre' => 'Données collectées', 'blocs' => [
                    'Nous pouvons collecter :',
                    [
                        'des informations d\'identification (nom, adresse e-mail, téléphone) lorsque vous créez un compte ou remplissez un formulaire ;',
                        'votre position, uniquement si vous l\'autorisez ;',
                        'les données de profil que vous fournissez volontairement ;',
                        'des données de connexion (adresse IP, informations techniques) ;',
                        'les données de transaction si vous effectuez un achat.',
                    ],
                ]],
                ['titre' => 'Utilisation des données', 'blocs' => [
                    [
                        'Fournir, maintenir et améliorer Pratik.',
                        'Afficher un contenu pertinent pour vous.',
                        'Traiter les transactions, le cas échéant.',
                        'Vous envoyer des informations liées au service.',
                        'Répondre à vos demandes.',
                        'Respecter nos obligations légales.',
                    ],
                ]],
                ['titre' => 'Partage des données', 'blocs' => [
                    'Nous ne partageons pas vos données personnelles avec des tiers, sauf :',
                    [
                        'avec votre consentement ;',
                        'pour respecter une obligation légale ;',
                        'avec les prestataires qui nous aident à fournir le service (hébergement par exemple) ;',
                        'pour protéger nos droits et la sécurité des utilisateurs.',
                    ],
                    'Les messages envoyés à une entreprise via sa fiche lui sont transmis directement.',
                ]],
                ['titre' => 'Sécurité des données', 'blocs' => [
                    'Nous prenons des mesures raisonnables pour protéger vos données contre l\'accès non autorisé, la divulgation, la modification ou la destruction. Aucune méthode de transmission ou de stockage électronique n\'est toutefois totalement sûre.',
                ]],
                ['titre' => 'Accès et contrôle de vos données', 'blocs' => [
                    'Vous pouvez consulter, modifier ou supprimer vos données depuis votre compte, ou nous contacter pour exercer vos droits.',
                ]],
                ['titre' => 'Cookies', 'blocs' => [
                    'Nous utilisons des cookies et technologies similaires pour mesurer l\'audience et faire fonctionner le service. Vous pouvez les refuser dans votre navigateur, au prix de certaines fonctionnalités.',
                ]],
                ['titre' => 'Données de localisation', 'blocs' => [
                    'Votre position précise n\'est utilisée que pour afficher les pharmacies de garde les plus proches. Elle n\'est ni enregistrée, ni partagée, ni utilisée à d\'autres fins. Vous pouvez refuser l\'accès à la localisation dans les réglages de votre appareil.',
                ]],
                ['titre' => 'Modifications de cette politique', 'blocs' => [
                    'Nous pouvons mettre à jour cette politique. Les modifications sont publiées sur cette page.',
                ]],
                ['titre' => 'Nous contacter', 'blocs' => [
                    'Pour toute question sur vos données, écrivez à ['.$email.'](mailto:'.$email.').',
                ]],
            ],
        ];
    }
}
