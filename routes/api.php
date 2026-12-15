<?php

declare(strict_types=1);

use Core\Request;
use Core\Response;
use Core\Router;

/** @var Router $router */

$router->get('/api/health', static function (Request $request): Response {
    return Response::json(true, ['status' => 'ok', 'timezone' => 'UTC']);
})->name('api.health');
