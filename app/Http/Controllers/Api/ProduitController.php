<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProduitResource;
use App\Models\Produit;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class ProduitController extends Controller
{
    #[OA\Get(
        path: "/api/produits",
        summary: "Lister les produits",
        tags: ["Produits"],
        responses: [new OA\Response(response: 200, description: "Liste des produits")]
    )]
    public function index()
    {
        $produits = Produit::with('categorie')->get();
        return ProduitResource::collection($produits);
    }

    #[OA\Post(
        path: "/api/produits",
        summary: "Créer un produit",
        tags: ["Produits"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["nom", "categorie_id", "prix"],
                properties: [
                    new OA\Property(property: "nom", type: "string", example: "Ordinateur portable"),
                    new OA\Property(property: "categorie_id", type: "integer", example: 1),
                    new OA\Property(property: "prix", type: "number", format: "float", example: 250000),
                    new OA\Property(property: "stock", type: "integer", example: 10),
                    new OA\Property(property: "description", type: "string", example: "Description du produit"),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: "Produit créé"),
            new OA\Response(response: 403, description: "Non autorisé"),
        ]
    )]
    public function store(Request $request)
    {
        $this->authorize('create', Produit::class);

        $valide = $request->validate([
            'nom' => ['required', 'string', 'max:255'],
            'categorie_id' => ['required', 'exists:categories,id'],
            'prix' => ['required', 'numeric', 'min:0'],
            'stock' => ['integer', 'min:0'],
            'description' => ['nullable', 'string'],
        ]);

        $produit = Produit::create($valide);

        return new ProduitResource($produit->load('categorie'));
    }

    #[OA\Get(
        path: "/api/produits/{id}",
        summary: "Détail d'un produit",
        tags: ["Produits"],
        parameters: [new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"))],
        responses: [
            new OA\Response(response: 200, description: "Détail du produit"),
            new OA\Response(response: 404, description: "Introuvable"),
        ]
    )]
    public function show(Produit $produit)
    {
        return new ProduitResource($produit->load('categorie'));
    }

    #[OA\Put(
        path: "/api/produits/{id}",
        summary: "Modifier un produit",
        tags: ["Produits"],
        security: [["bearerAuth" => []]],
        parameters: [new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"))],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["nom", "categorie_id", "prix"],
                properties: [
                    new OA\Property(property: "nom", type: "string", example: "Ordinateur portable"),
                    new OA\Property(property: "categorie_id", type: "integer", example: 1),
                    new OA\Property(property: "prix", type: "number", format: "float", example: 250000),
                    new OA\Property(property: "stock", type: "integer", example: 10),
                    new OA\Property(property: "description", type: "string", example: "Description du produit"),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Produit modifié"),
            new OA\Response(response: 403, description: "Non autorisé"),
        ]
    )]
    public function update(Request $request, Produit $produit)
    {
        $this->authorize('update', $produit);

        $valide = $request->validate([
            'nom' => ['required', 'string', 'max:255'],
            'categorie_id' => ['required', 'exists:categories,id'],
            'prix' => ['required', 'numeric', 'min:0'],
            'stock' => ['integer', 'min:0'],
            'description' => ['nullable', 'string'],
        ]);

        $produit->update($valide);

        return new ProduitResource($produit->load('categorie'));
    }

    #[OA\Delete(
        path: "/api/produits/{id}",
        summary: "Supprimer un produit",
        tags: ["Produits"],
        security: [["bearerAuth" => []]],
        parameters: [new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"))],
        responses: [
            new OA\Response(response: 200, description: "Produit supprimé"),
            new OA\Response(response: 403, description: "Non autorisé"),
            new OA\Response(response: 409, description: "Produit lié à des achats"),
        ]
    )]
    public function destroy(Produit $produit)
    {
        $this->authorize('delete', $produit);

        try {
            $produit->delete();
        } catch (\Illuminate\Database\QueryException $e) {
            return response()->json(['message' => 'Impossible de supprimer : ce produit est lié à des achats.'], 409);
        }

        return response()->json(['message' => 'Produit supprimé.']);
    }
}