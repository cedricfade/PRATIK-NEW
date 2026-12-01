<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\Formulaires;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Formulaires adressés à l'équipe Pratik depuis l'application, mêmes champs et même enregistrement
 * que sur le site (App\Support\Formulaires) :
 *  - POST /souscription → « Inscrire mon entreprise » (page /se-faire-connaitre)
 *  - POST /contact      → « Nous contacter » (page /contact)
 * Pas de champ piège ni d'horodatage chiffré côté application (comme les autres formulaires
 * de l'API) : la limite « formulaires » (5 envois par minute et par adresse IP) protège du spam.
 */
class FormulaireController extends Controller
{
    public function souscription(Request $request): JsonResponse
    {
        Formulaires::enregistrerSouscription(Formulaires::validerSouscription($request), depuisApplication: true);

        return response()->json(['message' => Formulaires::CONFIRMATION_SOUSCRIPTION], 201);
    }

    public function contact(Request $request): JsonResponse
    {
        Formulaires::enregistrerContact(Formulaires::validerContact($request), depuisApplication: true);

        return response()->json(['message' => Formulaires::CONFIRMATION_CONTACT], 201);
    }
}
