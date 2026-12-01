<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CategorieAnnuaire;
use App\Models\Publicite;
use App\Support\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin › Publicités du site :
 * - fenêtres (pop-up) par menu, et par catégorie dans l'annuaire ;
 * - visuels de la colonne de droite de l'annuaire (page des thématiques ou catégorie) ;
 * - logos « Nos partenaires » : accueil du site et/ou bas des pages Pratik Immobilier.
 */
class PubliciteController extends Controller
{
    /** Largeur maximale de l'image enregistrée, par format. */
    private const LARGEURS = ['fenetre' => 1400, 'colonne' => 900, 'partenaire' => 600];

    public function index(Request $request): View
    {
        $format = array_key_exists($request->query('format'), Publicite::FORMATS) ? $request->query('format') : 'fenetre';

        $tri = match ($format) {
            'colonne' => 'categorie_id IS NOT NULL, categorie_id',
            'fenetre' => "FIELD(page, 'tout', 'accueil', 'annuaire', 'pharmacies', 'immobilier', 'news', 'papiers', 'vols'), categorie_id IS NOT NULL",
            default => null,
        };

        $pubs = Publicite::where('format', $format)
            ->with('categorie:ID,DESIGNATION')
            ->when($tri, fn ($q) => $q->orderByRaw($tri))
            ->orderBy('ordre')
            ->orderByDesc('id')
            ->get();

        return view('admin.publicites.index', [
            'format' => $format,
            'pubs' => $pubs,
            'groupes' => $pubs->groupBy(fn (Publicite $p) => $p->emplacement),
            'categories' => CategorieAnnuaire::orderBy('DESIGNATION')->get(['ID', 'DESIGNATION']),
            'compteurs' => Publicite::selectRaw('format, COUNT(*) as total')->groupBy('format')->pluck('total', 'format'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->valider($request, true);
        $data['image'] = Media::store($request->file('image'), 'pubs', 'PUB', self::LARGEURS[$data['format']]);

        Publicite::create($data);

        return redirect()->route('admin.publicites.index', ['format' => $data['format']])->with('success', 'Publicité ajoutée.');
    }

    public function update(Request $request, Publicite $publicite): RedirectResponse
    {
        $data = $this->valider($request, false, $publicite);

        if ($request->hasFile('image')) {
            $data['image'] = Media::store($request->file('image'), 'pubs', 'PUB', self::LARGEURS[$data['format']]);
        }

        $publicite->update($data); // l'ancienne image est supprimée par le modèle

        return redirect()->route('admin.publicites.index', ['format' => $publicite->format])->with('success', 'Publicité enregistrée.');
    }

    /** Interrupteur de la liste : active ou désactive la publicité en un clic. */
    public function basculer(Publicite $publicite): RedirectResponse
    {
        $publicite->update(['actif' => ! $publicite->actif]);

        return redirect()->route('admin.publicites.index', ['format' => $publicite->format])
            ->with('success', $publicite->actif ? 'Publicité activée.' : 'Publicité désactivée : elle ne s\'affiche plus.');
    }

    public function destroy(Publicite $publicite): RedirectResponse
    {
        $format = $publicite->format;
        $publicite->delete(); // l'image est supprimée du disque par le modèle

        return redirect()->route('admin.publicites.index', ['format' => $format])->with('success', 'Publicité supprimée.');
    }

    private function valider(Request $request, bool $creation, ?Publicite $pub = null): array
    {
        // Un partenaire est nommé : c'est le texte lu à la place du logo (lecteurs d'écran, survol).
        $partenaire = ($pub?->format ?? $request->input('format')) === 'partenaire';

        $data = $request->validate([
            'format' => [$creation ? 'required' : 'nullable', Rule::in(array_keys(Publicite::FORMATS))],
            'page' => ['nullable', Rule::in(array_keys(Publicite::PAGES + Publicite::PAGES_PARTENAIRES))],
            'categorie_id' => ['nullable', 'integer', 'exists:categorie_annuaires,ID'],
            'titre' => [$partenaire ? 'required' : 'nullable', 'string', 'max:150'],
            'image' => [$creation ? 'required' : 'nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:6144'],
            'lien' => ['nullable', 'url:http,https', 'max:500'],
            'ordre' => ['nullable', 'integer', 'min:0', 'max:999'],
            'actif' => ['nullable', 'boolean'],
            'debut' => ['nullable', 'date'],
            'fin' => ['nullable', 'date', 'after_or_equal:debut'],
        ], [
            'lien.url' => 'Le lien doit être une adresse web complète, par exemple https://www.exemple.ci.',
        ], [
            'categorie_id' => 'catégorie',
            'titre' => $partenaire ? 'nom du partenaire' : 'nom de l\'annonceur',
            'fin' => 'date de fin',
        ]);

        $format = $pub?->format ?? $data['format'];

        // Les visuels de colonne sont toujours dans l'annuaire ; les partenaires vont sur l'accueil
        // du site et/ou l'immobilier ;
        // une catégorie n'a de sens que dans l'annuaire.
        $page = match ($format) {
            'colonne' => 'annuaire',
            'partenaire' => array_key_exists($data['page'] ?? '', Publicite::PAGES_PARTENAIRES) ? $data['page'] : ($pub?->page ?? 'immobilier'),
            default => $data['page'] ?? $pub?->page ?? 'tout',
        };
        $categorie = $page === 'annuaire' ? ($data['categorie_id'] ?? null) : null;

        return [
            'format' => $format,
            'page' => $page,
            'categorie_id' => $categorie,
            'titre' => $data['titre'] ?? null,
            'lien' => $data['lien'] ?? null,
            'ordre' => (int) ($data['ordre'] ?? 0),
            'actif' => $request->boolean('actif'),
            'debut' => $data['debut'] ?? null,
            'fin' => $data['fin'] ?? null,
        ];
    }
}
