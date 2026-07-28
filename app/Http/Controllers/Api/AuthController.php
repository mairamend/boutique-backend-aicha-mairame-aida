<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

#[OA\Info(title: "API Gestion de Boutique", version: "1.0.0", description: "API REST pour la gestion de catégories, produits et acheteurs. CCP 2026.")]
#[OA\SecurityScheme(securityScheme: "bearerAuth", type: "http", scheme: "bearer", bearerFormat: "JWT")]
class AuthController extends Controller
{
    #[OA\Post(
        path: "/api/login",
        summary: "Connexion et obtention d'un token",
        tags: ["Authentification"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["email", "password"],
                properties: [
                    new OA\Property(property: "email", type: "string", example: "admin@boutique.com"),
                    new OA\Property(property: "password", type: "string", example: "password123"),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Connexion réussie, token renvoyé"),
            new OA\Response(response: 401, description: "Identifiants incorrects"),
        ]
    )]
    public function login(Request $request)
    {
        $identifiants = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($identifiants)) {
            return response()->json(['message' => 'Identifiants incorrects.'], 401);
        }

        $utilisateur = Utilisateur::where('email', $identifiants['email'])->firstOrFail();
        $token = $utilisateur->createToken('token-api')->plainTextToken;

        return response()->json([
            'utilisateur' => $utilisateur,
            'token' => $token,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Déconnecté.']);
    }
}