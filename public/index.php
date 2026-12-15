<?php
// public/index.php

require __DIR__ . '/../vendor/autoload.php';

use App\config\database;
use App\Controllers\CooperativeController;
use App\Models\CooperativeModel;

$app = Flight::app();
$db = Database::getConnection();
$model = new CooperativeModel($db);
$controller = new CooperativeController($app, $model);

$app->set('flight.views.path', __DIR__ . '/../app/views');
$app->route('GET /', [$controller, 'index']);
$app->route('GET|POST /tournees', [$controller, 'tournees']);
$app->route('GET /benefices', [$controller, 'benefices']);
$app->route('GET|POST /pannes', [$controller, 'pannes']);
$app->route('GET|POST /salaires', [$controller, 'salaires']);

$app->start();