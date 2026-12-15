<?php

declare(strict_types=1);

use Core\Request;
use Core\Response;
use Core\Router;

/** @var Router $router */

$router->get('/', static function (Request $request): Response {
    $base = $request->basePath();
    $target = auth()->check() ? '/dashboard' : '/login';
    return Response::redirect(($base !== '' ? $base : '') . $target);
})->name('home');
