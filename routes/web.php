<?php

declare(strict_types=1);

use App\Controllers\AuditLogController;
use App\Controllers\AuthController;
use App\Controllers\BranchController;
use App\Controllers\DashboardController;
use App\Controllers\EmployeeController;
use App\Controllers\LocaleController;
use App\Controllers\RoleController;
use App\Controllers\SettingsController;
use App\Controllers\UserController;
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

    $r->get('/roles', [RoleController::class, 'index'])->can('roles.manage')->name('roles.index');
    $r->post('/roles/store', [RoleController::class, 'store'])->middleware('csrf')->can('roles.manage')->name('roles.store');
    $r->get('/roles/{id:\d+}/permissions', [RoleController::class, 'editPermissions'])->can('permissions.manage')->name('roles.permissions');
    $r->post('/roles/{id:\d+}/permissions/update', [RoleController::class, 'updatePermissions'])->middleware('csrf')->can('permissions.manage')->name('roles.permissions.update');

    $r->get('/users', [UserController::class, 'index'])->can('users.manage')->name('users.index');
    $r->get('/users/create', [UserController::class, 'create'])->can('users.manage')->name('users.create');
    $r->post('/users/store', [UserController::class, 'store'])->middleware('csrf')->can('users.manage')->name('users.store');
    $r->get('/users/{id:\d+}/edit', [UserController::class, 'edit'])->can('users.manage')->name('users.edit');
    $r->post('/users/{id:\d+}/update', [UserController::class, 'update'])->middleware('csrf')->can('users.manage')->name('users.update');
    $r->post('/users/{id:\d+}/reset-password', [UserController::class, 'resetPassword'])->middleware('csrf')->can('users.manage')->name('users.reset_password');
    $r->get('/users/{id:\d+}/permissions', [UserController::class, 'editPermissions'])->can('permissions.manage')->name('users.permissions');
    $r->post('/users/{id:\d+}/permissions/update', [UserController::class, 'updatePermissions'])->middleware('csrf')->can('permissions.manage')->name('users.permissions.update');

    $r->get('/employees', [EmployeeController::class, 'index'])->can('employees.view')->name('employees.index');
    $r->get('/employees/create', [EmployeeController::class, 'create'])->can('employees.manage')->name('employees.create');
    $r->post('/employees/store', [EmployeeController::class, 'store'])->middleware('csrf')->can('employees.manage')->name('employees.store');
    $r->get('/employees/{id:\d+}/edit', [EmployeeController::class, 'edit'])->can('employees.manage')->name('employees.edit');
    $r->post('/employees/{id:\d+}/update', [EmployeeController::class, 'update'])->middleware('csrf')->can('employees.manage')->name('employees.update');

    $r->get('/audit-logs', [AuditLogController::class, 'index'])->can('audit.view')->name('audit_logs.index');
});
