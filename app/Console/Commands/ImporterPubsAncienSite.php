<?php

namespace App\Console\Commands;

use App\Models\Publicite;
use App\Support\Media;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Reprend les visuels de la colonne de droite de l'ancien site (écrits en dur dans ses pages,
 * dossier assets/pub-sidebar) dans Admin › Publicités, dans le même ordre et avec les mêmes liens.
 * Ils deviennent les visuels de la page des thématiques, repris par toutes les catégories.
 * Sans effet sur un visuel déjà importé.
 *
 *   php artisan pratik:importer-pubs-ancien-site /chemin/ancien-site/assets/pub-sidebar
 */
#[Signature('pratik:importer-pubs-ancien-site {dossier : Dossier pub-sidebar de l\'ancien site}')]
#[Description('Importe les visuels publicitaires de la colonne de droite de l\'ancien site')]
class ImporterPubsAncienSite extends Command
{
    /** Ordre, nom et lien relevés sur les pages sous-catégorie de l'ancien site. */
    private const VISUELS = [
        ['SDFAC_384x486.jpg', 'Expertise Comptable (SDFAC)', null],
        ['ebutrans.jpeg', 'Ebutrans', null],
        ['lekidbusiness.jpeg', 'Lekid Business', 'https://lekid-business.ci/wp/'],
        ['koffi-abou-mireille.jpeg', 'Koffi Abou Mireille', null],
        ['Altiors_Partners_384x486-01.jpg', 'Altior Partners', 'https://altiorpartners.com/'],
        ['CVR_384x486.jpg', 'Clinique vétérinaire de la Riviera', 'http://www.sedafci.com/'],
        ['ETUDE-DE-MAITRE-KOUASSI-LOUKOU_Galerie_600X800-01.jpg', 'Étude de Maître Kouassi Loukou', null],
        ['Pratik_LDF_ordinateur-cp.jpg', 'Librairie de France', 'https://www.librairiedefrance.net'],
        ['EFABCI_Gold_Pave.jpg', 'EFAB CI', 'https://efab-ci.com/'],
        ['Etude_Me_Sako_384x486_Pave.jpg', 'Étude de Maître Sako', null],
    ];

    public function handle(): int
    {
        $dossier = rtrim((string) $this->argument('dossier'), '/');

        if (! File::isDirectory($dossier)) {
            $this->error("Dossier introuvable : {$dossier}");

            return self::FAILURE;
        }

        $destination = Media::path('pubs');
        File::ensureDirectoryExists($destination);

        $importes = 0;
        foreach (self::VISUELS as $position => [$fichier, $titre, $lien]) {
            if (Publicite::where('format', 'colonne')->where('titre', $titre)->exists()) {
                $this->line("· {$titre} : déjà présent");

                continue;
            }

            $source = $dossier.'/'.$fichier;
            if (! File::isFile($source)) {
                $this->warn("· {$titre} : fichier {$fichier} absent, ignoré");

                continue;
            }

            $nom = 'PUBCOL-'.Str::slug(pathinfo($fichier, PATHINFO_FILENAME)).'.'.strtolower(pathinfo($fichier, PATHINFO_EXTENSION));
            File::copy($source, $destination.'/'.$nom);

            Publicite::create([
                'format' => 'colonne',
                'page' => 'annuaire',
                'categorie_id' => null,
                'titre' => $titre,
                'image' => $nom,
                'lien' => $lien,
                'ordre' => ($position + 1) * 10,
                'actif' => true,
            ]);

            $importes++;
            $this->info("· {$titre} : importé");
        }

        $this->newLine();
        $this->info("{$importes} visuel(s) importé(s). Ils sont modifiables dans Admin › Publicités du site.");

        return self::SUCCESS;
    }
}
