<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CategorieAnnuaire;
use App\Models\ParametreSite;
use App\Models\SousCategorie;
use App\Models\ThematiqueAnnuaire;
use App\Support\TextesAnnuaire;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Admin › Apparence › Annuaire : textes de la page des thématiques et gabarits des pages catégorie / sous-catégorie. */
class TextesAnnuaireController extends Controller
{
    public function edit(): View
    {
        $valeurs = [];
        foreach (TextesAnnuaire::CHAMPS as $champ) {
            $valeurs[$champ] = TextesAnnuaire::valeur($champ);
        }

        $exempleSous = SousCategorie::where('LIEN', 'cabinets-avocats')->first() ?? SousCategorie::orderBy('DESIGNATION')->first();

        return view('admin.apparence.annuaire', [
            'valeurs' => $valeurs,
            'defauts' => TextesAnnuaire::DEFAUTS,
            'exempleCategorie' => CategorieAnnuaire::where('LIEN', 'activites-juridiques')->first() ?? CategorieAnnuaire::orderBy('DESIGNATION')->first(),
            'exempleSous' => $exempleSous,
            'exempleTotal' => $exempleSous ? ThematiqueAnnuaire::where('SOUS_CATEGORIE_ID', $exempleSous->ID)->distinct()->count('ENTREPRISE_ID') : 0,
            'personnalisees' => [
                'categories' => CategorieAnnuaire::where(fn ($q) => $q->whereNotNull('TITRE_PAGE')->where('TITRE_PAGE', '!=', '')
                    ->orWhere(fn ($w) => $w->whereNotNull('DESCRIPTIF')->where('DESCRIPTIF', '!=', '')))->count(),
                'sous' => SousCategorie::whereNotNull('TITRE_PAGE')->where('TITRE_PAGE', '!=', '')->count(),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'titre' => ['required', 'string', 'max:200'],
            'texte' => ['nullable', 'string', 'max:3000'],
            'categorie_titre' => ['required', 'string', 'max:200', 'regex:/\{nom\}/'],
            'categorie_texte' => ['nullable', 'string', 'max:2000'],
            'sous_titre' => ['required', 'string', 'max:200', 'regex:/\{nom\}/'],
            'sous_texte' => ['nullable', 'string', 'max:2000'],
        ], [
            'categorie_titre.regex' => 'Le titre doit contenir {nom} : il sera remplacé par le nom de la catégorie.',
            'sous_titre.regex' => 'Le titre doit contenir {nom} : il sera remplacé par le nom de la sous-catégorie.',
        ], [
            'categorie_titre' => 'titre des pages catégorie',
            'sous_titre' => 'titre des pages sous-catégorie',
        ]);

        $valeurs = [];
        foreach (TextesAnnuaire::CHAMPS as $champ) {
            $valeurs['annuaire.'.$champ] = trim((string) ($data[$champ] ?? ''));
        }

        ParametreSite::enregistrer($valeurs);

        return redirect()->route('admin.apparence.annuaire')->with('success', 'Les textes de l\'annuaire ont été mis à jour.');
    }
}
