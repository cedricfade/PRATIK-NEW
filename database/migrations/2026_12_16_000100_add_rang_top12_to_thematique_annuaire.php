<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rang d'une entreprise dans le TOP 12 d'une rubrique (1 = première place).
 * Vide : l'entreprise (VIP) tourne au hasard après les places attribuées.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('thematique_annuaire', 'RANG_TOP12')) {
            Schema::table('thematique_annuaire', function (Blueprint $table) {
                $table->unsignedTinyInteger('RANG_TOP12')->nullable()->after('SOUS_CATEGORIE_ID');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('thematique_annuaire', 'RANG_TOP12')) {
            Schema::table('thematique_annuaire', function (Blueprint $table) {
                $table->dropColumn('RANG_TOP12');
            });
        }
    }
};
