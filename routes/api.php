<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategorieController;
use App\Http\Controllers\Api\ProduitController;
use App\Http\Controllers\Api\AcheteurController;
use Illuminate\Support\Facades\Route;

// --- Authentification ---
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

// --- Produits : lecture publique (comme en web) ---
Route::get('/produits', [ProduitController::class, 'index']);
Route::get('/produits/{produit}', [ProduitController::class, 'show']);

// --- Produits : écriture protégée ---
Route::middleware(['auth:sanctum', 'role:gestionnaire,admin'])->group(function () {
    Route::post('/produits', [ProduitController::class, 'store']);
    Route::put('/produits/{produit}', [ProduitController::class, 'update']);
    Route::patch('/produits/{produit}', [ProduitController::class, 'update']);
    Route::delete('/produits/{produit}', [ProduitController::class, 'destroy']);
});

// --- Catégories : lecture (employé, gestionnaire, admin) ---
Route::middleware(['auth:sanctum', 'role:employe,gestionnaire,admin'])->group(function () {
    Route::get('/categories', [CategorieController::class, 'index']);
    Route::get('/categories/{categorie}', [CategorieController::class, 'show']);
});

// --- Catégories : écriture (gestionnaire, admin) ---
Route::middleware(['auth:sanctum', 'role:gestionnaire,admin'])->group(function () {
    Route::post('/categories', [CategorieController::class, 'store']);
    Route::put('/categories/{categorie}', [CategorieController::class, 'update']);
    Route::patch('/categories/{categorie}', [CategorieController::class, 'update']);
    Route::delete('/categories/{categorie}', [CategorieController::class, 'destroy']);
});

// --- Acheteurs : lecture + achat (employé, gestionnaire, admin) ---
Route::middleware(['auth:sanctum', 'role:employe,gestionnaire,admin'])->group(function () {
    Route::get('/acheteurs', [AcheteurController::class, 'index']);
    Route::get('/acheteurs/{acheteur}', [AcheteurController::class, 'show']);
    Route::post('/acheteurs/{acheteur}/acheter', [AcheteurController::class, 'acheter']);
});

// --- Acheteurs : écriture (gestionnaire, admin) ---
Route::middleware(['auth:sanctum', 'role:gestionnaire,admin'])->group(function () {
    Route::post('/acheteurs', [AcheteurController::class, 'store']);
    Route::put('/acheteurs/{acheteur}', [AcheteurController::class, 'update']);
    Route::patch('/acheteurs/{acheteur}', [AcheteurController::class, 'update']);
    Route::delete('/acheteurs/{acheteur}', [AcheteurController::class, 'destroy']);
});