<?php

declare(strict_types=1);

namespace Tests\Unit;

use Core\Exceptions\HttpException;
use Core\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    public function testResolvesStaticAndParameterizedRoutes(): void
    {
        $router = new Router();
        $router->get('/orders', ['OrderController', 'index'])->name('orders.index');
        $router->get('/orders/{id:\d+}', ['OrderController', 'show'])
            ->name('orders.show')
            ->can('orders.view');

        $resolved = $router->resolve('GET', '/orders/42');
        $this->assertSame(['OrderController', 'show'], $resolved['route']->handler());
        $this->assertSame(['id' => '42'], $resolved['params']);
        $this->assertSame('orders.view', $resolved['route']->permission());
        $this->assertSame('/cafe/orders/42', $router->url('orders.show', ['id' => 42], '/cafe'));
    }

    public function testGroupPrefixMiddlewareAndNamePrefix(): void
    {
        $router = new Router();
        $router->group(['prefix' => '/pos', 'middleware' => ['auth', 'csrf'], 'name' => 'pos.'], static function (Router $r): void {
            $r->post('/orders', ['POSController', 'store'])->name('store')->can('orders.create');
        });

        $resolved = $router->resolve('POST', '/pos/orders');
        $this->assertSame(['auth', 'csrf'], $resolved['route']->middlewares());
        $this->assertSame('pos.store', $resolved['route']->getName());
        $this->assertSame('orders.create', $resolved['route']->permission());
        $this->assertSame('/pos/orders', $router->url('pos.store'));
    }

    public function testThrows404WhenRouteNotFound(): void
    {
        $router = new Router();
        $router->get('/dashboard', static fn (): string => 'ok');

        $this->expectException(HttpException::class);
        $this->expectExceptionCode(404);
        $router->resolve('GET', '/missing');
    }

    public function testThrows405WithAllowHeaderWhenMethodMismatched(): void
    {
        $router = new Router();
        $router->post('/login', static fn (): string => 'ok');

        try {
            $router->resolve('GET', '/login');
            $this->fail('Expected 405 HttpException.');
        } catch (HttpException $e) {
            $this->assertSame(405, $e->statusCode);
            $this->assertSame('POST', $e->headers['Allow'] ?? '');
        }
    }
}
