<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\BranchController;
use App\Controllers\DashboardController;
use App\Controllers\LocaleController;
use App\Controllers\SettingsController;
use Core\Request;
use Core\Response;
use Core\Router;

/** @var Router $router */

$router->post('/locale', [LocaleController::class, 'switch'])->middleware('csrf')->name('locale.switch');

$router->get('/', static function (Request $request): Response {
    $target = auth()->check() ? '/dashboard' : '/login';
    return Response::redirect(app_url($target));
})->name('home');

$router->group(['middleware' => ['guest']], static function (Router $r): void {
    $r->get('/login', [AuthController::class, 'showLogin'])->name('login');
    $r->post('/login', [AuthController::class, 'login'])->middleware('csrf')->name('login.attempt');
});

$router->group(['middleware' => ['auth']], static function (Router $r): void {
    $r->post('/logout', [AuthController::class, 'logout'])->middleware('csrf')->name('logout');
    $r->get('/password/change', [AuthController::class, 'showChangePassword'])->name('password.change');
    $r->post('/password/change', [AuthController::class, 'changePassword'])->middleware('csrf')->name('password.update');
    $r->get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    $r->get('/branches', [BranchController::class, 'index'])->can('branches.manage')->name('branches.index');
    $r->post('/branches/store', [BranchController::class, 'store'])->middleware('csrf')->can('branches.manage')->name('branches.store');
    $r->post('/branches/{id:\d+}/update', [BranchController::class, 'update'])->middleware('csrf')->can('branches.manage')->name('branches.update');
    $r->post('/branches/{id:\d+}/toggle', [BranchController::class, 'toggle'])->middleware('csrf')->can('branches.manage')->name('branches.toggle');

    $r->get('/settings', [SettingsController::class, 'index'])->can('settings.manage')->name('settings.index');
    $r->post('/settings', [SettingsController::class, 'update'])->middleware('csrf')->can('settings.manage')->name('settings.update');
});
