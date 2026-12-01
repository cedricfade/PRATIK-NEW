<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Publicités du site gérées dans le backoffice (nouvelle table) :
 * - « fenetre » : fenêtre (pop-up) qui s'ouvre sur un menu du site et se ferme d'un clic ;
 * - « colonne » : visuels de la colonne de droite de l'annuaire (page des thématiques ou d'une catégorie).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('publicites')) {
            return;
        }

        Schema::create('publicites', function (Blueprint $table) {
            $table->id();
            $table->string('format', 20);
            $table->string('page', 30);
            $table->unsignedInteger('categorie_id')->nullable();
            $table->string('titre', 150)->nullable();
            $table->string('image');
            $table->string('lien', 500)->nullable();
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->boolean('actif')->default(true);
            $table->date('debut')->nullable();
            $table->date('fin')->nullable();
            $table->unsignedInteger('clics')->default(0);
            $table->timestamps();

            $table->index(['format', 'page', 'actif']);
            $table->index('categorie_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publicites');
    }
};
