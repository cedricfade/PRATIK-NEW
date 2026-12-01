<?php

namespace Tests\Unit;

use App\Support\PlurielAnnuaire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PlurielAnnuaireTest extends TestCase
{
    public static function noms(): array
    {
        return [
            // Formes relues des noms actuels de l'annuaire
            ['Commissaire de Justice', 'Commissaires de Justice'],
            ['Santé', 'Professionnels de la Santé'],
            ['Plomberie', 'Plombiers'],
            ['  agence   immobilière ', 'Agences Immobilières'],
            // Déjà au pluriel : inchangé
            ['Cabinets d\'Avocat', 'Cabinets d\'Avocat'],
            ['Architectes', 'Architectes'],
            // « A - B » → « A et B »
            ['Journaux - Presses - Magazines', 'Journaux, Presses et Magazines'],
            ['Bars -Night Clubs', 'Bars et Night Clubs'],
            ['Garages - Mécanique générale', 'Garages et Mécanique générale'],
            // Règle pour les noms ajoutés plus tard
            ['Bureau de Change', 'Bureaux de Change'],
            ['Agent Commercial', 'Agents Commerciaux'],
            ['Cabinet Médical et Dentaire', 'Cabinets Médicaux et Dentaires'],
            ['Laboratoire BTP', 'Laboratoires BTP'],
            ['Chantier Naval', 'Chantiers Navals'],
            ['', ''],
        ];
    }

    #[DataProvider('noms')]
    public function test_pluriel(string $nom, string $attendu): void
    {
        $this->assertSame($attendu, PlurielAnnuaire::de($nom));
    }
}
