<?php

declare(strict_types=1);

use App\Controllers\POSController;
use App\Controllers\KitchenController;
use Core\Request;
use Core\Response;
use Core\Router;

/** @var Router $router */

$router->get('/api/health', static function (Request $request): Response {
    return Response::json(true, ['status' => 'ok', 'timezone' => 'UTC']);
})->name('api.health');

$router->group(['prefix' => '/api/pos', 'middleware' => ['auth']], static function (Router $r): void {
    $r->post('/orders', [POSController::class, 'createOrder'])->middleware('csrf')->can('orders.create')->name('api.pos.orders.create');
    $r->get('/orders/{id:\d+}', [POSController::class, 'showOrderJson'])->can('pos.access')->name('api.pos.orders.show');
    $r->post('/orders/{id:\d+}/items', [POSController::class, 'addItem'])->middleware('csrf')->can('orders.create')->name('api.pos.orders.items.add');
    $r->put('/orders/{id:\d+}/items/{itemId:\d+}', [POSController::class, 'updateItem'])->middleware('csrf')->can('orders.edit')->name('api.pos.orders.items.update');
    $r->delete('/orders/{id:\d+}/items/{itemId:\d+}', [POSController::class, 'removeItem'])->middleware('csrf')->can('orders.edit')->name('api.pos.orders.items.remove');
    $r->put('/orders/{id:\d+}/notes', [POSController::class, 'setNotes'])->middleware('csrf')->can('orders.edit')->name('api.pos.orders.notes.update');
    $r->post('/orders/{id:\d+}/discount', [POSController::class, 'applyDiscount'])->middleware('csrf')->can('discounts.apply')->name('api.pos.orders.discount');
    $r->post('/orders/{id:\d+}/hold', [POSController::class, 'holdOrder'])->middleware('csrf')->can('orders.edit')->name('api.pos.orders.hold');
    $r->post('/orders/{id:\d+}/resume', [POSController::class, 'resumeOrder'])->middleware('csrf')->can('orders.edit')->name('api.pos.orders.resume');
    $r->post('/orders/{id:\d+}/move-table', [POSController::class, 'moveTable'])->middleware('csrf')->can('orders.move_table')->name('api.pos.orders.move_table');
    $r->post('/orders/{id:\d+}/merge', [POSController::class, 'mergeOrders'])->middleware('csrf')->can('orders.merge')->name('api.pos.orders.merge');
    $r->post('/orders/{id:\d+}/confirm', [POSController::class, 'confirmOrder'])->middleware('csrf')->can('orders.create')->name('api.pos.orders.confirm');
    $r->post('/orders/{id:\d+}/pay', [POSController::class, 'payOrder'])->middleware('csrf')->can('payments.create')->name('api.pos.orders.pay');
    $r->post('/orders/{id:\d+}/split', [POSController::class, 'splitOrder'])->middleware('csrf')->can('orders.split')->name('api.pos.orders.split');
    $r->post('/orders/{id:\d+}/cancel', [POSController::class, 'cancelOrder'])->middleware('csrf')->can('orders.cancel')->name('api.pos.orders.cancel');
});

$router->group(['prefix' => '/api/kitchen', 'middleware' => ['auth']], static function (Router $r): void {
    $r->get('/{station:bar|cold_drinks|kitchen|desserts}', [KitchenController::class, 'poll'])->can('kitchen.view')->name('api.kitchen.poll');
    $r->post('/items/{itemId:\d+}/transition', [KitchenController::class, 'transition'])->middleware('csrf')->can('kitchen.update')->name('api.kitchen.items.transition');
    $r->post('/items/{itemId:\d+}/cancel', [KitchenController::class, 'cancel'])->middleware('csrf')->can('kitchen.cancel')->name('api.kitchen.items.cancel');
    $r->post('/items/{itemId:\d+}/reopen', [KitchenController::class, 'reopen'])->middleware('csrf')->can('kitchen.reopen')->name('api.kitchen.items.reopen');
});
