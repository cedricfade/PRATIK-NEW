<?php

namespace App\Support;

/**
 * Nom d'une catégorie ou d'une sous-catégorie tel qu'il se lit dans « Annuaire des {nom} » :
 * « Commissaire de Justice » → « Commissaires de Justice », « Plomberie » → « Plombiers »,
 * « Santé » → « Professionnels de la Santé ».
 *
 * 1. Le nom saisi dans le backoffice (colonne NOM_PLURIEL) passe toujours en premier (voir TextesAnnuaire).
 * 2. Sinon, les noms actuels de l'annuaire Pratik qui ne sont pas déjà au pluriel ont leur forme relue (FORMES).
 * 3. Sinon (noms ajoutés plus tard), une règle : le nom et ses adjectifs passent au pluriel jusqu'au premier
 *    « de », « en », « à »… ; un nom déjà au pluriel reste tel quel ; « A - B » devient « A et B ».
 */
class PlurielAnnuaire
{
    /** Clé : nom de la catégorie / sous-catégorie (la casse et les espaces ne comptent pas). */
    public const FORMES = [
        // Catégories
        'Administration' => 'Administrations',
        'Agriculture' => 'Entreprises Agricoles',
        'Auto - Moto' => 'Professionnels de l\'Auto et de la Moto',
        'Bâtiment et Construction' => 'Entreprises du Bâtiment et de la Construction',
        'Communication - Publicité' => 'Agences de Communication et de Publicité',
        'Education - Formation' => 'Établissements d\'Éducation et de Formation',
        'Immobilier' => 'Professionnels de l\'Immobilier',
        'Informatique' => 'Professionnels de l\'Informatique',
        'Mode - Beauté' => 'Professionnels de la Mode et de la Beauté',
        'Santé' => 'Professionnels de la Santé',
        'Sécurité' => 'Entreprises de Sécurité',

        // Sous-catégories
        'Acconage' => 'Entreprises d\'Acconage',
        'Agence Immobilière' => 'Agences Immobilières',
        'Agro-Alimentaires' => 'Entreprises Agro-Alimentaires',
        'Alimentation Animale' => 'Fabricants d\'Alimentation Animale',
        'Aluminium' => 'Professionnels de l\'Aluminium',
        'Ameublement' => 'Magasins d\'Ameublement',
        'Aménagement Foncier' => 'Entreprises d\'Aménagement Foncier',
        'Animalerie Aquariophile' => 'Animaleries et Aquariophilies',
        'Archivage Numérique' => 'Entreprises d\'Archivage Numérique',
        'Assainissement - Canalisations' => 'Entreprises d\'Assainissement et de Canalisations',
        'Assistance aéroportuaire' => 'Sociétés d\'Assistance aéroportuaire',
        'Assistance maritime' => 'Sociétés d\'Assistance maritime',
        'Assurance Maritime' => 'Assurances Maritimes',
        'Audit - Conseil' => 'Cabinets d\'Audit et de Conseil',
        'Auto-écoles' => 'Auto-écoles',
        'Avitaillement maritime' => 'Sociétés d\'Avitaillement maritime',
        'Bateau' => 'Bateaux',
        'Bobinage général' => 'Ateliers de Bobinage',
        'Bureau de Contrôle et Inspection' => 'Bureaux de Contrôle et d\'Inspection',
        'Bâtiment - Construction' => 'Entreprises du Bâtiment et de la Construction',
        'Bâtiment Travaux Public (BTP)' => 'Entreprises du Bâtiment et des Travaux Publics (BTP)',
        'Cabinet Comptable' => 'Cabinets Comptables',
        'Café-Cacao' => 'Professionnels du Café-Cacao',
        'Call Center' => 'Call Centers',
        'Cardiologie' => 'Cardiologues',
        'Carrelage' => 'Carreleurs',
        'Carrière - Concassage' => 'Carrières et Entreprises de Concassage',
        'Carrosserie et Peinture Auto' => 'Carrossiers et Peintres Auto',
        'Change et Transfert D\'argent' => 'Bureaux de Change et de Transfert d\'argent',
        'Chantier Naval / Réparation de navire' => 'Chantiers Navals et Réparateurs de navires',
        'Charpente Métallique' => 'Entreprises de Charpente Métallique',
        'Charpente en Bois' => 'Entreprises de Charpente en Bois',
        'Chaudronnerie' => 'Chaudronniers',
        'Chirurgie Générale' => 'Spécialistes en Chirurgie Générale',
        'Climatisation Automobile' => 'Spécialistes en Climatisation Automobile',
        'Commerce Général' => 'Commerces Généraux',
        'Commissaire de Justice' => 'Commissaires de Justice',
        'Commissariat aux Comptes' => 'Cabinets de Commissariat aux Comptes',
        'Compagnie Aérienne' => 'Compagnies Aériennes',
        'Concessionnaire Auto-Moto' => 'Concessionnaires Auto-Moto',
        'Consignation' => 'Sociétés de Consignation',
        'Coton' => 'Professionnels du Coton',
        'Courtage en Assurance' => 'Courtiers en Assurance',
        'Couture-créations de mode' => 'Couturiers et Créateurs de mode',
        'Dermatologie' => 'Dermatologues',
        'Diamant - or' => 'Négociants en Diamant et en Or',
        'Diéséliste' => 'Diésélistes',
        'Dépanneurs - Maintenanciers Industrielles' => 'Dépanneurs et Maintenanciers Industriels',
        'Dépôt et Vente de Véhicules d\'Occasion' => 'Dépôts-ventes de Véhicules d\'Occasion',
        'Détective' => 'Détectives',
        'E-Commerce' => 'Sites d\'E-Commerce',
        'Eau Minérale' => 'Eaux Minérales',
        'Electricité - Electriciens' => 'Électriciens et Entreprises d\'Électricité',
        'Energie renouvelable - Energie solaire' => 'Professionnels des Énergies renouvelables et solaires',
        'Entretien - Nettoyage' => 'Entreprises d\'Entretien et de Nettoyage',
        'Entretien - Nettoyage Industriel' => 'Entreprises d\'Entretien et de Nettoyage Industriel',
        'Environnement' => 'Professionnels de l\'Environnement',
        'Equipement de protection individuelle' => 'Équipements de protection individuelle',
        'Equitation' => 'Centres d\'Équitation',
        'Esthétique' => 'Instituts d\'Esthétique',
        'Etanchéité' => 'Entreprises d\'Étanchéité',
        'Etude-Conseil Finance' => 'Cabinets d\'Étude et de Conseil en Finance',
        'Expert maritime' => 'Experts maritimes',
        'Expertise Conseil Audit' => 'Cabinets d\'Expertise, de Conseil et d\'Audit',
        'Expertise Immobilière' => 'Experts Immobiliers',
        'Expertise automobile' => 'Experts automobiles',
        'Expertise financière' => 'Experts financiers',
        'Fabrication Produits chimiques' => 'Fabricants de Produits chimiques',
        'Fast-Food' => 'Fast-Foods',
        'Finance' => 'Professionnels de la Finance',
        'Formation professionnelle' => 'Centres de Formation professionnelle',
        'Fret' => 'Transporteurs de Fret',
        'Froid - Climatisation' => 'Professionnels du Froid et de la Climatisation',
        'Génie civil' => 'Entreprises de Génie civil',
        'Génie Électrique' => 'Entreprises de Génie Électrique',
        'génie thermique' => 'Entreprises de Génie thermique',
        'Géolocalisation' => 'Sociétés de Géolocalisation',
        'Hydraulique - Irrigation' => 'Entreprises d\'Hydraulique et d\'Irrigation',
        'Hygiène' => 'Entreprises d\'Hygiène',
        'Hydrocarbures - Pétrole' => 'Professionnels des Hydrocarbures et du Pétrole',
        'Hévéa' => 'Professionnels de l\'Hévéa',
        'Imagerie Médicale' => 'Centres d\'Imagerie Médicale',
        'Immatricultation' => 'Services d\'Immatriculation',
        'Imports - Exports De Boissons Alcoolises' => 'Imports et Exports de Boissons Alcoolisées',
        'Immobilier de luxe' => 'Agences d\'Immobilier de luxe',
        'Intermédiation Monétaire' => 'Sociétés d\'Intermédiation Monétaire',
        'Intérim - Travail temporaire' => 'Agences d\'Intérim et de Travail temporaire',
        'Jet Ski' => 'Loueurs de Jet Ski',
        'Lavage Automobile' => 'Stations de Lavage Automobile',
        'Location avion' => 'Sociétés de Location d\'avions',
        'Location de Voitures et Camions' => 'Loueurs de Voitures et de Camions',
        'Location de matériels de réception' => 'Loueurs de matériels de réception',
        'Logistique' => 'Entreprises de Logistique',
        'Maintenance' => 'Entreprises de Maintenance',
        'Management' => 'Cabinets de Management',
        'Manutention - Entreposage' => 'Entreprises de Manutention et d\'Entreposage',
        'Marbrerie' => 'Marbriers',
        'Marketing' => 'Agences de Marketing',
        'Matériel Electrique' => 'Fournisseurs de Matériel Électrique',
        'Matériel Médical' => 'Fournisseurs de Matériel Médical',
        'Matériel topographique' => 'Fournisseurs de Matériel topographique',
        'Menuiserie aluminium' => 'Menuiseries aluminium',
        'Menuiserie bois' => 'Menuiseries bois',
        'Menuiserie industrielle' => 'Menuiseries industrielles',
        'Menuiserie métallique' => 'Menuiseries métalliques',
        'Micro-finances' => 'Institutions de Micro-finance',
        'Miroiterie - Vitrerie' => 'Miroiteries et Vitreries',
        'Monétique' => 'Sociétés de Monétique',
        'Musique' => 'Professionnels de la Musique',
        'Médecine Générale' => 'Médecins Généralistes',
        'Neurologie' => 'Neurologues',
        'Néphrologue' => 'Néphrologues',
        'Ophtamologie' => 'Ophtalmologues',
        'Oxygène' => 'Fournisseurs d\'Oxygène',
        'Pisciculture' => 'Pisciculteurs',
        'Piscine (entretien - construction)' => 'Piscinistes (entretien et construction)',
        'Plomberie' => 'Plombiers',
        'Pneumologue' => 'Pneumologues',
        'Post-productions Audiovisuels' => 'Studios de Post-production Audiovisuelle',
        'Presse écrites' => 'Journaux de Presse écrite',
        'Production Parfuns' => 'Producteurs de Parfums',
        'Production Peintres' => 'Fabricants de Peinture',
        'Production d\'Eaux' => 'Producteurs d\'Eau',
        'Production et Distribution d\'Eau' => 'Sociétés de Production et de Distribution d\'Eau',
        'Production et Distribution d\'Electricite' => 'Sociétés de Production et de Distribution d\'Électricité',
        'Promoteur immobilier' => 'Promoteurs immobiliers',
        'Prêt-à-porter' => 'Boutiques de Prêt-à-porter',
        'Pêche Industrielle' => 'Entreprises de Pêche Industrielle',
        'Ravitaillement aérien' => 'Sociétés de Ravitaillement aérien',
        'Rhumatologie' => 'Rhumatologues',
        'Shipping' => 'Sociétés de Shipping',
        'Sky' => 'Clubs de Ski',
        'Sky Nautique' => 'Clubs de Ski Nautique',
        'Spa et Massage' => 'Spas et Salons de Massage',
        'Sport Nautique' => 'Clubs de Sport Nautique',
        'Sécurité Informatique' => 'Entreprises de Sécurité Informatique',
        'Sécurité aérienne' => 'Entreprises de Sécurité aérienne',
        'Sécurité incendie' => 'Entreprises de Sécurité incendie',
        'Sécurité maritime' => 'Entreprises de Sécurité maritime',
        'Sécurité électronique' => 'Entreprises de Sécurité électronique',
        'Sécurité-Gardiennage' => 'Sociétés de Sécurité et de Gardiennage',
        'Tabac et Cigare' => 'Vendeurs de Tabac et de Cigares',
        'Taxi' => 'Taxis',
        'Tourisme' => 'Professionnels du Tourisme',
        'Traiteurs - Commerçants D\'Hevea' => 'Traiteurs et Commerçants d\'Hévéa',
        'Transit maritime' => 'Transitaires maritimes',
        'Transport routier' => 'Transporteurs routiers',
        'Téléphonie' => 'Professionnels de la Téléphonie',
        'Tôlerie' => 'Tôliers',
        'Urbanisme' => 'Cabinets d\'Urbanisme',
        'Vente Produits chimiques' => 'Vendeurs de Produits chimiques',
        'Vente de voitures' => 'Vendeurs de voitures',
        'Vitrage Automobile' => 'Spécialistes du Vitrage Automobile',
        'uad - SSV' => 'Quads et SSV',
    ];

    /** Mots qui arrêtent la mise au pluriel : ce qui suit est un complément (« Commissaire de Justice »). */
    private const LIENS = '/^(de|des|du|d[\'’].*|l[\'’].*|en|à|au|aux|pour|sur|sous|par|avec|la|le|les|\/)$/iu';

    /** @var array<string, string>|null */
    private static ?array $index = null;

    public static function de(?string $designation): string
    {
        $nom = trim((string) preg_replace('/\s+/u', ' ', (string) $designation));
        if ($nom === '') {
            return '';
        }

        self::$index ??= collect(self::FORMES)->mapWithKeys(fn ($v, $k) => [self::cle($k) => $v])->all();
        if (isset(self::$index[self::cle($nom)])) {
            return self::$index[self::cle($nom)];
        }

        // « A - B - C » → « A, B et C » (sauf entre parenthèses).
        $parties = str_contains($nom, '(') ? [$nom] : preg_split('/\s+-\s*|\s*-\s+/u', $nom);
        // Seule la première partie se met au pluriel (« Garages - Mécanique générale » → « Garages et Mécanique générale »).
        $parties = array_values(array_filter(array_map(fn ($p, $i) => $i === 0 ? self::regle(trim($p)) : trim($p), $parties, array_keys($parties)), fn ($p) => $p !== ''));
        $derniere = array_pop($parties);

        return $parties ? implode(', ', $parties).' et '.$derniere : (string) $derniere;
    }

    private static function cle(string $nom): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $nom)));
    }

    /** Met au pluriel le nom de tête et ses adjectifs ; un nom déjà au pluriel reste tel quel. */
    private static function regle(string $nom): string
    {
        $mots = explode(' ', $nom);
        if ($mots === [] || self::dejaPluriel($mots[0])) {
            return $nom;
        }

        $tete = true;
        foreach ($mots as $i => $mot) {
            if (preg_match(self::LIENS, $mot)) {
                $tete = false;
            } elseif ($tete && mb_strtolower($mot) !== 'et') {
                // Mot composé (« Fast-Food ») : seul le premier mot du nom se met au pluriel.
                if (! str_contains($mot, '-') || $i === 0) {
                    $mots[$i] = self::mot($mot);
                }
            }
        }

        return implode(' ', $mots);
    }

    private static function dejaPluriel(string $mot): bool
    {
        return (bool) preg_match('/[sxz]$/iu', rtrim($mot, ',;:.'));
    }

    private static function mot(string $mot): string
    {
        if (self::dejaPluriel($mot) || preg_match('/^\p{Lu}{2,}$/u', $mot) || preg_match('/^[(\d]/u', $mot)) {
            return $mot; // déjà au pluriel, sigle (BTP) ou parenthèse
        }

        $bas = mb_strtolower($mot);
        if (preg_match('/(eau|au|eu)$/u', $bas) && ! in_array($bas, ['pneu', 'bleu', 'landau'], true)) {
            return $mot.'x';
        }
        if (str_ends_with($bas, 'al') && ! in_array($bas, ['bal', 'carnaval', 'festival', 'récital', 'naval', 'chacal'], true)) {
            return mb_substr($mot, 0, -2).'aux';
        }

        return $mot.'s';
    }
}
