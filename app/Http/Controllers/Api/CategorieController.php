<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategorieResource;
use App\Models\Categorie;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class CategorieController extends Controller
{
    #[OA\Get(
        path: "/api/categories",
        summary: "Lister les catégories",
        tags: ["Catégories"],
        security: [["bearerAuth" => []]],
        responses: [new OA\Response(response: 200, description: "Liste des catégories")]
    )]
    public function index()
    {
        $categories = Categorie::all();
        return CategorieResource::collection($categories);
    }

    #[OA\Post(
        path: "/api/categories",
        summary: "Créer une catégorie",
        tags: ["Catégories"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["nom"],
                properties: [
                    new OA\Property(property: "nom", type: "string", example: "Électronique"),
                    new OA\Property(property: "description", type: "string", example: "Produits électroniques"),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: "Catégorie créée"),
            new OA\Response(response: 403, description: "Non autorisé"),
        ]
    )]
    public function store(Request $request)
    {
        $this->authorize('create', Categorie::class);

        $valide = $request->validate([
            'nom' => ['required', 'string', 'max:255', 'unique:categories,nom'],
            'description' => ['nullable', 'string'],
        ]);

        $categorie = Categorie::create($valide);

        return new CategorieResource($categorie);
    }

    #[OA\Get(
        path: "/api/categories/{id}",
        summary: "Détail d'une catégorie",
        tags: ["Catégories"],
        security: [["bearerAuth" => []]],
        parameters: [new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"))],
        responses: [
            new OA\Response(response: 200, description: "Détail de la catégorie"),
            new OA\Response(response: 404, description: "Introuvable"),
        ]
    )]
    public function show(Categorie $categorie)
    {
        return new CategorieResource($categorie);
    }

    #[OA\Put(
        path: "/api/categories/{id}",
        summary: "Modifier une catégorie",
        tags: ["Catégories"],
        security: [["bearerAuth" => []]],
        parameters: [new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"))],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["nom"],
                properties: [
                    new OA\Property(property: "nom", type: "string", example: "Électronique"),
                    new OA\Property(property: "description", type: "string", example: "Produits électroniques"),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Catégorie modifiée"),
            new OA\Response(response: 403, description: "Non autorisé"),
        ]
    )]
    public function update(Request $request, Categorie $categorie)
    {
        $this->authorize('update', $categorie);

        $valide = $request->validate([
            'nom' => ['required', 'string', 'max:255', 'unique:categories,nom,' . $categorie->id],
            'description' => ['nullable', 'string'],
        ]);

        $categorie->update($valide);

        return new CategorieResource($categorie);
    }

    #[OA\Delete(
        path: "/api/categories/{id}",
        summary: "Supprimer une catégorie",
        tags: ["Catégories"],
        security: [["bearerAuth" => []]],
        parameters: [new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"))],
        responses: [
            new OA\Response(response: 200, description: "Catégorie supprimée"),
            new OA\Response(response: 403, description: "Non autorisé"),
        ]
    )]
    public function destroy(Categorie $categorie)
    {
        $this->authorize('delete', $categorie);

        $categorie->delete();

        return response()->json(['message' => 'Catégorie supprimée.']);
    }
}