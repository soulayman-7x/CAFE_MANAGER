<?php

declare(strict_types=1);

use App\Controllers\AuditLogController;
use App\Controllers\AuthController;
use App\Controllers\BranchController;
use App\Controllers\DashboardController;
use App\Controllers\EmployeeController;
use App\Controllers\InventoryController;
use App\Controllers\LocaleController;
use App\Controllers\KitchenController;
use App\Controllers\MenuController;
use App\Controllers\OrderController;
use App\Controllers\POSController;
use App\Controllers\PurchaseController;
use App\Controllers\ReservationController;
use App\Controllers\RoleController;
use App\Controllers\SettingsController;
use App\Controllers\SupplierController;
use App\Controllers\TableController;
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

    $r->get('/menu', [MenuController::class, 'index'])->can('menu.view')->name('menu.index');
    $r->get('/menu/categories', [MenuController::class, 'categories'])->can('menu.view')->name('menu.categories');
    $r->post('/menu/categories/store', [MenuController::class, 'storeCategory'])->middleware('csrf')->can('menu.manage')->name('menu.categories.store');
    $r->post('/menu/categories/{id:\d+}/update', [MenuController::class, 'updateCategory'])->middleware('csrf')->can('menu.manage')->name('menu.categories.update');
    $r->post('/menu/categories/{id:\d+}/toggle', [MenuController::class, 'toggleCategory'])->middleware('csrf')->can('menu.manage')->name('menu.categories.toggle');

    $r->get('/menu/products/create', [MenuController::class, 'createProduct'])->can('menu.manage')->name('menu.products.create');
    $r->post('/menu/products/store', [MenuController::class, 'storeProduct'])->middleware('csrf')->can('menu.manage')->name('menu.products.store');
    $r->get('/menu/products/{id:\d+}/edit', [MenuController::class, 'editProduct'])->can('menu.manage')->name('menu.products.edit');
    $r->post('/menu/products/{id:\d+}/update', [MenuController::class, 'updateProduct'])->middleware('csrf')->can('menu.manage')->name('menu.products.update');
    $r->post('/menu/products/{id:\d+}/toggle', [MenuController::class, 'toggleProduct'])->middleware('csrf')->can('menu.manage')->name('menu.products.toggle');

    $r->get('/menu/addons', [MenuController::class, 'addons'])->can('menu.view')->name('menu.addons');
    $r->post('/menu/addons/groups/store', [MenuController::class, 'storeAddonGroup'])->middleware('csrf')->can('menu.manage')->name('menu.addons.groups.store');
    $r->post('/menu/addons/items/store', [MenuController::class, 'storeAddon'])->middleware('csrf')->can('menu.manage')->name('menu.addons.items.store');
    $r->post('/menu/addons/groups/{id:\d+}/assign', [MenuController::class, 'assignAddonGroupItems'])->middleware('csrf')->can('menu.manage')->name('menu.addons.groups.assign');

    $r->get('/tables', [TableController::class, 'index'])->can('tables.view')->name('tables.index');
    $r->post('/tables/areas/store', [TableController::class, 'storeArea'])->middleware('csrf')->can('tables.manage')->name('tables.areas.store');
    $r->post('/tables/store', [TableController::class, 'storeTable'])->middleware('csrf')->can('tables.manage')->name('tables.store');
    $r->post('/tables/{id:\d+}/transition', [TableController::class, 'transition'])->middleware('csrf')->can('tables.view')->name('tables.transition');

    $r->get('/reservations', [ReservationController::class, 'index'])->can('reservations.view')->name('reservations.index');
    $r->post('/reservations/store', [ReservationController::class, 'store'])->middleware('csrf')->can('reservations.manage')->name('reservations.store');
    $r->post('/reservations/{id:\d+}/confirm', [ReservationController::class, 'confirm'])->middleware('csrf')->can('reservations.manage')->name('reservations.confirm');
    $r->post('/reservations/{id:\d+}/checkin', [ReservationController::class, 'checkIn'])->middleware('csrf')->can('reservations.manage')->name('reservations.checkin');
    $r->post('/reservations/{id:\d+}/cancel', [ReservationController::class, 'cancel'])->middleware('csrf')->can('reservations.manage')->name('reservations.cancel');
    $r->post('/reservations/{id:\d+}/noshow', [ReservationController::class, 'noShow'])->middleware('csrf')->can('reservations.manage')->name('reservations.noshow');

    $r->get('/pos', [POSController::class, 'index'])->can('pos.access')->name('pos.index');
    $r->get('/kitchen/{station:bar|cold_drinks|kitchen|desserts}', [KitchenController::class, 'index'])->can('kitchen.view')->name('kitchen.index');
    $r->get('/orders', [OrderController::class, 'index'])->can('pos.access')->name('orders.index');
    $r->get('/orders/{id:\d+}', [OrderController::class, 'show'])->can('pos.access')->name('orders.show');
    $r->get('/orders/{id:\d+}/receipt', [OrderController::class, 'receipt'])->can('pos.access')->name('orders.receipt');
    $r->post('/orders/{id:\d+}/complete', [OrderController::class, 'complete'])->middleware('csrf')->can('orders.edit')->name('orders.complete');
    $r->post('/orders/{id:\d+}/cancel', [OrderController::class, 'cancel'])->middleware('csrf')->can('orders.cancel')->name('orders.cancel');
    $r->post('/orders/{id:\d+}/refund', [OrderController::class, 'refund'])->middleware('csrf')->can('payments.refund')->name('orders.refund');

    $r->get('/inventory', [InventoryController::class, 'index'])->can('inventory.view')->name('inventory.index');
    $r->get('/inventory/items/create', [InventoryController::class, 'createItem'])->can('inventory.adjust')->name('inventory.items.create');
    $r->post('/inventory/items/store', [InventoryController::class, 'storeItem'])->middleware('csrf')->can('inventory.adjust')->name('inventory.items.store');
    $r->get('/inventory/items/{id:\d+}/edit', [InventoryController::class, 'editItem'])->can('inventory.adjust')->name('inventory.items.edit');
    $r->post('/inventory/items/{id:\d+}/update', [InventoryController::class, 'updateItem'])->middleware('csrf')->can('inventory.adjust')->name('inventory.items.update');
    $r->get('/inventory/movements', [InventoryController::class, 'movements'])->can('inventory.view')->name('inventory.movements');
    $r->post('/inventory/receive', [InventoryController::class, 'receive'])->middleware('csrf')->can('inventory.adjust')->name('inventory.receive');
    $r->post('/inventory/adjust', [InventoryController::class, 'adjust'])->middleware('csrf')->can('inventory.adjust')->name('inventory.adjust');
    $r->post('/inventory/waste', [InventoryController::class, 'waste'])->middleware('csrf')->can('inventory.waste')->name('inventory.waste');
    $r->post('/inventory/transfer', [InventoryController::class, 'transfer'])->middleware('csrf')->can('inventory.adjust')->name('inventory.transfer');
    $r->post('/inventory/movements/{id:\d+}/reverse', [InventoryController::class, 'reverseMovement'])->middleware('csrf')->can('inventory.adjust')->name('inventory.movements.reverse');

    $r->get('/recipes', [InventoryController::class, 'recipes'])->can('recipes.manage')->name('recipes.index');
    $r->get('/recipes/create', [InventoryController::class, 'createRecipe'])->can('recipes.manage')->name('recipes.create');
    $r->post('/recipes/store', [InventoryController::class, 'storeRecipe'])->middleware('csrf')->can('recipes.manage')->name('recipes.store');
    $r->get('/recipes/{id:\d+}/edit', [InventoryController::class, 'editRecipe'])->can('recipes.manage')->name('recipes.edit');
    $r->post('/recipes/{id:\d+}/update', [InventoryController::class, 'updateRecipe'])->middleware('csrf')->can('recipes.manage')->name('recipes.update');
    $r->post('/recipes/direct-link', [InventoryController::class, 'linkDirectProduct'])->middleware('csrf')->can('recipes.manage')->name('recipes.direct_link');

    $r->get('/stocktakes', [InventoryController::class, 'stocktakes'])->can('inventory.stocktake')->name('stocktakes.index');
    $r->post('/stocktakes/start', [InventoryController::class, 'startStocktake'])->middleware('csrf')->can('inventory.stocktake')->name('stocktakes.start');
    $r->get('/stocktakes/{id:\d+}', [InventoryController::class, 'showStocktake'])->can('inventory.stocktake')->name('stocktakes.show');
    $r->post('/stocktakes/{id:\d+}/count', [InventoryController::class, 'saveStocktakeCounts'])->middleware('csrf')->can('inventory.stocktake')->name('stocktakes.count');
    $r->post('/stocktakes/{id:\d+}/approve', [InventoryController::class, 'approveStocktake'])->middleware('csrf')->can('inventory.stocktake')->name('stocktakes.approve');

    $r->get('/suppliers', [SupplierController::class, 'index'])->can('purchasing.view')->name('suppliers.index');
    $r->get('/suppliers/create', [SupplierController::class, 'create'])->can('suppliers.manage')->name('suppliers.create');
    $r->post('/suppliers/store', [SupplierController::class, 'store'])->middleware('csrf')->can('suppliers.manage')->name('suppliers.store');
    $r->get('/suppliers/{id:\d+}/edit', [SupplierController::class, 'edit'])->can('suppliers.manage')->name('suppliers.edit');
    $r->post('/suppliers/{id:\d+}/update', [SupplierController::class, 'update'])->middleware('csrf')->can('suppliers.manage')->name('suppliers.update');
    $r->get('/suppliers/prices', [SupplierController::class, 'prices'])->can('purchasing.view')->name('suppliers.prices');

    $r->get('/purchases', [PurchaseController::class, 'index'])->can('purchasing.view')->name('purchases.index');
    $r->get('/purchases/create', [PurchaseController::class, 'create'])->can('purchasing.create')->name('purchases.create');
    $r->post('/purchases/store', [PurchaseController::class, 'store'])->middleware('csrf')->can('purchasing.create')->name('purchases.store');
    $r->get('/purchases/{id:\d+}', [PurchaseController::class, 'show'])->can('purchasing.view')->name('purchases.show');
    $r->post('/purchases/{id:\d+}/send', [PurchaseController::class, 'send'])->middleware('csrf')->can('purchasing.create')->name('purchases.send');
    $r->post('/purchases/{id:\d+}/close', [PurchaseController::class, 'close'])->middleware('csrf')->can('purchasing.create')->name('purchases.close');
    $r->post('/purchases/{id:\d+}/cancel', [PurchaseController::class, 'cancel'])->middleware('csrf')->can('purchasing.create')->name('purchases.cancel');
    $r->post('/purchases/{id:\d+}/receive', [PurchaseController::class, 'receive'])->middleware('csrf')->can('purchasing.receive')->name('purchases.receive');
    $r->post('/purchases/{id:\d+}/return', [PurchaseController::class, 'storeReturn'])->middleware('csrf')->can('purchasing.receive')->name('purchases.return');

    $r->get('/purchases/invoices', [PurchaseController::class, 'invoices'])->can('purchasing.view')->name('purchases.invoices.index');
    $r->post('/purchases/invoices/store', [PurchaseController::class, 'storeInvoice'])->middleware('csrf')->can('purchasing.create')->name('purchases.invoices.store');
    $r->get('/purchases/invoices/{id:\d+}', [PurchaseController::class, 'showInvoice'])->can('purchasing.view')->name('purchases.invoices.show');
    $r->post('/purchases/invoices/{id:\d+}/pay', [PurchaseController::class, 'payInvoice'])->middleware('csrf')->can('purchasing.pay')->name('purchases.invoices.pay');
});
