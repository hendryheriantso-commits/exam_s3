<?php
use App\Controllers\AuthController;
use App\Controllers\CooperativeController;
use App\Controllers\EtudiantController;
use App\Middlewares\AuthMiddleware;

// Publiques
Flight::route('GET /', [CooperativeController::class, 'index']);