<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Textes des pages de l'annuaire réglables catégorie par catégorie (colonnes ajoutées,
 * vides par défaut : le gabarit « Annuaire des {nom} de Côte d'Ivoire » s'applique).
 * Les colonnes existantes (DESCRIPTION, DESCRIPTIF, METAS…) ne sont pas touchées.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categorie_annuaires', function (Blueprint $table) {
            if (! Schema::hasColumn('categorie_annuaires', 'TITRE_PAGE')) {
                $table->string('TITRE_PAGE', 200)->nullable();
            }
            if (! Schema::hasColumn('categorie_annuaires', 'DESCRIPTIF')) {
                $table->text('DESCRIPTIF')->nullable();
            }
        });

        Schema::table('sous_categorie', function (Blueprint $table) {
            if (! Schema::hasColumn('sous_categorie', 'TITRE_PAGE')) {
                $table->string('TITRE_PAGE', 200)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('categorie_annuaires', function (Blueprint $table) {
            $table->dropColumn(['TITRE_PAGE', 'DESCRIPTIF']);
        });

        Schema::table('sous_categorie', function (Blueprint $table) {
            $table->dropColumn('TITRE_PAGE');
        });
    }
};
