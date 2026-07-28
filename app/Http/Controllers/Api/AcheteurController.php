<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AcheteurResource;
use App\Models\Acheteur;
use App\Models\Produit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;

class AcheteurController extends Controller
{
    #[OA\Get(
        path: "/api/acheteurs",
        summary: "Lister les acheteurs",
        tags: ["Acheteurs"],
        security: [["bearerAuth" => []]],
        responses: [new OA\Response(response: 200, description: "Liste des acheteurs")]
    )]
    public function index()
    {
        $acheteurs = Acheteur::all();
        return AcheteurResource::collection($acheteurs);
    }

    #[OA\Post(
        path: "/api/acheteurs",
        summary: "Créer un acheteur",
        tags: ["Acheteurs"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["nom", "email"],
                properties: [
                    new OA\Property(property: "nom", type: "string", example: "Fatima Sall"),
                    new OA\Property(property: "email", type: "string", example: "fatima@mail.com"),
                    new OA\Property(property: "telephone", type: "string", example: "771234567"),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: "Acheteur créé"),
            new OA\Response(response: 403, description: "Non autorisé"),
        ]
    )]
    public function store(Request $request)
    {
        $this->authorize('create', Acheteur::class);

        $valide = $request->validate([
            'nom' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:acheteurs,email'],
            'telephone' => ['nullable', 'string', 'max:255'],
        ]);

        $acheteur = Acheteur::create($valide);

        return new AcheteurResource($acheteur);
    }

    #[OA\Get(
        path: "/api/acheteurs/{id}",
        summary: "Détail d'un acheteur",
        tags: ["Acheteurs"],
        security: [["bearerAuth" => []]],
        parameters: [new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"))],
        responses: [
            new OA\Response(response: 200, description: "Détail de l'acheteur, avec historique des achats"),
            new OA\Response(response: 404, description: "Introuvable"),
        ]
    )]
    public function show(Acheteur $acheteur)
    {
        return new AcheteurResource($acheteur->load('achats.produit'));
    }

    #[OA\Put(
        path: "/api/acheteurs/{id}",
        summary: "Modifier un acheteur",
        tags: ["Acheteurs"],
        security: [["bearerAuth" => []]],
        parameters: [new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"))],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["nom", "email"],
                properties: [
                    new OA\Property(property: "nom", type: "string", example: "Fatima Sall"),
                    new OA\Property(property: "email", type: "string", example: "fatima@mail.com"),
                    new OA\Property(property: "telephone", type: "string", example: "771234567"),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Acheteur modifié"),
            new OA\Response(response: 403, description: "Non autorisé"),
        ]
    )]
    public function update(Request $request, Acheteur $acheteur)
    {
        $this->authorize('update', $acheteur);

        $valide = $request->validate([
            'nom' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:acheteurs,email,' . $acheteur->id],
            'telephone' => ['nullable', 'string', 'max:255'],
        ]);

        $acheteur->update($valide);

        return new AcheteurResource($acheteur);
    }

    #[OA\Delete(
        path: "/api/acheteurs/{id}",
        summary: "Supprimer un acheteur",
        tags: ["Acheteurs"],
        security: [["bearerAuth" => []]],
        parameters: [new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"))],
        responses: [
            new OA\Response(response: 200, description: "Acheteur supprimé"),
            new OA\Response(response: 403, description: "Non autorisé"),
        ]
    )]
    public function destroy(Acheteur $acheteur)
    {
        $this->authorize('delete', $acheteur);

        $acheteur->delete();

        return response()->json(['message' => 'Acheteur supprimé.']);
    }

    #[OA\Post(
        path: "/api/acheteurs/{id}/acheter",
        summary: "Enregistrer un achat pour cet acheteur",
        tags: ["Acheteurs"],
        security: [["bearerAuth" => []]],
        parameters: [new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"))],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["produit_id", "quantite", "date_achat"],
                properties: [
                    new OA\Property(property: "produit_id", type: "integer", example: 1),
                    new OA\Property(property: "quantite", type: "integer", example: 2),
                    new OA\Property(property: "date_achat", type: "string", format: "date", example: "2026-07-28"),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Achat enregistré, stock décrémenté"),
            new OA\Response(response: 422, description: "Stock insuffisant"),
        ]
    )]
    public function acheter(Request $request, Acheteur $acheteur)
    {
        $donnees = $request->validate([
            'produit_id' => ['required', 'exists:produits,id'],
            'quantite' => ['required', 'integer', 'min:1'],
            'date_achat' => ['required', 'date', 'before_or_equal:today'],
        ]);

        try {
            DB::transaction(function () use ($donnees, $acheteur) {
                $produit = Produit::where('id', $donnees['produit_id'])->lockForUpdate()->firstOrFail();

                if ($produit->stock < $donnees['quantite']) {
                    throw new \RuntimeException("Stock insuffisant pour \"{$produit->nom}\" (disponible : {$produit->stock}).");
                }

                $acheteur->achats()->create([
                    'produit_id' => $produit->id,
                    'quantite' => $donnees['quantite'],
                    'date_achat' => $donnees['date_achat'],
                ]);

                $produit->decrement('stock', $donnees['quantite']);
            });
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return new AcheteurResource($acheteur->load('achats.produit'));
    }
}