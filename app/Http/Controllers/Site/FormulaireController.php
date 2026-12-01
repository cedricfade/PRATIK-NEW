<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Site\Concerns\ProtegeContreSpam;
use App\Models\Commune;
use App\Support\Formulaires;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/** "Se faire connaître" (inscription d'entreprise) et formulaire de contact → table contacts (voir App\Support\Formulaires). */
class FormulaireController extends Controller
{
    use ProtegeContreSpam;

    public function souscription(): View
    {
        $communes = Cache::remember('communes:liste', 86400, fn () => Commune::where('DESIGNATION', '!=', '')->orderBy('DESIGNATION')->get(['ID', 'DESIGNATION', 'LIEN']));

        return view('site.souscription', compact('communes'));
    }

    public function enregistrerSouscription(Request $request): RedirectResponse
    {
        $data = Formulaires::validerSouscription($request);

        $retour = redirect()->route('souscription')->with('success', Formulaires::CONFIRMATION_SOUSCRIPTION);

        if ($this->estUnRobot($request)) {
            return $retour;
        }

        Formulaires::enregistrerSouscription($data);

        return $retour;
    }

    public function contact(): View
    {
        return view('site.contact');
    }

    public function enregistrerContact(Request $request): RedirectResponse
    {
        $data = Formulaires::validerContact($request);

        $retour = redirect()->route('contact')->with('success', Formulaires::CONFIRMATION_CONTACT);

        if ($this->estUnRobot($request)) {
            return $retour;
        }

        Formulaires::enregistrerContact($data);

        return $retour;
    }
}
