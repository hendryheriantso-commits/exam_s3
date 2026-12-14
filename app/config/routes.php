<?php
use App\Controllers\AuthController;
use App\Controllers\EtudiantController;
use App\Middlewares\AuthMiddleware;

// Publiques
Flight::route('GET /login',   [AuthController::class, 'showLogin']);
Flight::route('POST /login',  [AuthController::class, 'login']);
Flight::route('GET /logout',  [AuthController::class, 'logout']);


// Protégées (connexion requise)
Flight::group('', function () {
    Flight::route('GET /',                      [EtudiantController::class, 'index']);
    Flight::route('GET /etudiant/@id:[0-9]+',   [EtudiantController::class, 'show']);
    Flight::route('POST /etudiant/@id:[0-9]+/delete',[EtudiantController::class,'delete']);
    Flight::route('GET /etudiant/ajouter', [EtudiantController::class, 'creer_etudiant']);
    Flight::route('POST /etudiant/ajouter', [EtudiantController::class, 'store']);
}, [new AuthMiddleware()]);
