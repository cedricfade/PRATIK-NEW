<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nom au pluriel de la catégorie / sous-catégorie, tel qu'il apparaît dans « Annuaire des {nom} »
 * (« Commissaire de Justice » → « Commissaires de Justice »). Vide = forme automatique.
 * Migration additive : ne touche à aucune donnée existante.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['categorie_annuaires', 'sous_categorie'] as $table) {
            if (! Schema::hasColumn($table, 'NOM_PLURIEL')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->string('NOM_PLURIEL', 200)->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['categorie_annuaires', 'sous_categorie'] as $table) {
            if (Schema::hasColumn($table, 'NOM_PLURIEL')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropColumn('NOM_PLURIEL');
                });
            }
        }
    }
};
